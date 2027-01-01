<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Billing\CreditLedgerEntry;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\UsageGuardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MedicalInputFeedbackTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.groq.key' => 'synthetic-key',
            'triage.enabled' => false,
            'evidence.enabled' => false,
            'quality.enabled' => false,
            'pharmasis_billing.enforcement_enabled' => true,
            'pharmasis_billing.guest_trial_enabled' => true,
            'pharmasis_billing.guest_trial_allowance' => 3,
        ]);
        Http::preventStrayRequests();
    }

    private function reply(array $payload): array
    {
        return ['choices' => [['message' => ['content' => json_encode($payload)]]]];
    }

    private function classification(bool $clinical, bool $education, string $status = 'medical'): array
    {
        return [
            'classification' => $clinical ? 'medi_check' : ($education ? 'medi_facts' : $status),
            'requires_clinical_assessment' => $clinical,
            'requests_general_information' => $education,
            'input_status' => $status,
            'is_emergency' => false,
        ];
    }

    public function test_guest_greeting_and_off_topic_do_not_consume_then_valid_facts_consume_once(): void
    {
        $token = Str::random(48);
        $this->withSession(['pharmasis_guest_trial' => $token]);

        Http::fakeSequence()
            ->push($this->reply($this->classification(false, false, 'out_of_scope')))
            ->push($this->reply($this->classification(false, true)))
            ->push($this->reply(['core_explanation' => 'Synthetic educational answer about blood.', 'key_points' => []]))
            ->push($this->reply(['patient_mode' => ['explanation' => 'Synthetic context']]))
            ->push($this->reply($this->classification(false, true)));

        $this->postJson('/medicheck/route', ['input' => 'Halo', 'lang' => 'id'])
            ->assertStatus(422)->assertJsonPath('code','input_clarification_required')
            ->assertJsonPath('error',trans('input_feedback.clarification_message', [], 'id'));
        Http::assertNothingSent();
        $this->getJson('/billing/trial-status')->assertJsonPath('remaining',3);

        $this->postJson('/medicheck/route', ['input' => 'Build a JavaScript game', 'lang'=>'en'])
            ->assertStatus(422)->assertJsonPath('code','input_out_of_scope')
            ->assertJsonMissingPath('data');
        Http::assertSentCount(1);
        $this->getJson('/billing/trial-status')->assertJsonPath('remaining',3);

        $input=['input'=>'Why is human blood red?','lang'=>'en','submission_id'=>'synthetic-blood-facts'];
        $this->postJson('/medicheck/route',$input)->assertOk()->assertJsonPath('data.classification','medi_facts');
        Http::assertSentCount(4);
        $this->getJson('/billing/trial-status')->assertJsonPath('remaining',2);
        // An explicitly cached educational answer is not charged.
        Cache::put('medicore_facts_v7_patient_'.md5('Why is human blood red?_en'), [
            'classification'=>'medi_facts','resolved_lang'=>'en','medical_facts_payload'=>['core_explanation'=>'Synthetic cached answer'],
        ], now()->addMinute());
        $input['submission_id']='synthetic-blood-cached';
        $this->postJson('/medicheck/route',$input)->assertOk();
        Http::assertSentCount(5);
        $this->getJson('/billing/trial-status')->assertJsonPath('remaining',2);
        $row=DB::table('billing.guest_trials')->where('trial_hash',hash('sha256',$token))->first();
        $this->assertSame(1,(int)$row->consumed);
        $this->assertSame(0,(int)$row->reserved);
    }

    public function test_account_clarification_after_classification_and_generation_not_billed_but_valid_medicine_is(): void
    {
        $user=User::factory()->create();
        $this->actingAs($user);
        $ledger=app(CreditLedgerService::class);
        $this->assertSame(5,(int)$ledger->bootstrapAccount($user,true)->available_units);
        Http::fakeSequence()
            ->push($this->reply($this->classification(false,false,'needs_clarification')))
            ->push($this->reply($this->classification(false,true)))
            ->push($this->reply(['input_status'=>'needs_clarification']))
            ->push($this->reply($this->classification(false,true)))
            ->push($this->reply(['core_explanation'=>'Synthetic medicine reference.', 'key_points'=>[]]))
            ->push($this->reply(['patient_mode'=>['explanation'=>'Synthetic context']]));
        $this->postJson('/medicheck/route',['input'=>'Apa yang itu?', 'lang'=>'id'])
            ->assertStatus(422)->assertJsonPath('code','input_clarification_required');
        Http::assertSentCount(1);
        $this->postJson('/medicheck/route',['input'=>'Jelaskan sesuatu tentang kesehatan', 'lang'=>'id'])
            ->assertStatus(422)->assertJsonPath('code','input_clarification_required');
        Http::assertSentCount(3);
        $this->assertSame(5,(int)$ledger->ensureCurrentPeriod($user)->available_units);
        $this->assertSame(0,CreditLedgerEntry::query()->where('user_id',$user->id)->where('entry_type','consume')->count());
        $this->postJson('/medicheck/route',['input'=>'Paracetamol', 'lang'=>'en'])
            ->assertOk()->assertJsonPath('data.classification','medi_facts');
        Http::assertSentCount(6);
        $this->assertSame(4,(int)$ledger->ensureCurrentPeriod($user)->available_units);
    }

    public function test_short_symptom_and_emergency_remain_available(): void
    {
        Http::fakeSequence()->push($this->reply($this->classification(true,false)));
        $this->postJson('/medicheck/route',['input'=>'Pusing','lang'=>'id'])
            ->assertOk()->assertJsonPath('data.classification','medi_check');
        Http::assertSentCount(1);
        config(['triage.enabled'=>true,'triage.allow_unreviewed'=>true]);
        $this->postJson('/medicheck/route',['input'=>'I have crushing chest pain radiating to my arm','lang'=>'en'])
            ->assertOk()->assertJsonPath('data.classification','emergency_alert');
        Http::assertSentCount(1);
    }

    public function test_reserved_credit_is_released_for_feedback_blank_or_cached_results_for_guest_and_account(): void
    {
        $user=User::factory()->create();
        $ledger=app(CreditLedgerService::class);
        $ledger->bootstrapAccount($user,true);
        request()->cookies->set('pharmasis_guest_trial',$token=Str::random(48));
        $guard=app(UsageGuardService::class);
        foreach ([['input_status'=>'out_of_scope'], ['code'=>'input_clarification_required'], ['cache_hit'=>true], '  ', ['success'=>false]] as $i=>$result) {
            $guard->execute(null,'ai_simplify',fn()=>$result,'guest-invalid-'.$i);
            $guard->execute($user,'ai_simplify',fn()=>$result,'account-invalid-'.$i);
        }
        $row=DB::table('billing.guest_trials')->where('trial_hash',hash('sha256',$token))->first();
        $this->assertSame(0,(int)$row->consumed);
        $this->assertSame(0,(int)$row->reserved);
        $this->assertSame(5,(int)$ledger->ensureCurrentPeriod($user)->available_units);
        $this->assertSame(0,CreditLedgerEntry::query()->where('user_id',$user->id)->where('entry_type','consume')->count());
        $guard->execute(null,'ai_simplify',fn()=>['success'=>true,'simplified'=>'Synthetic result'],'guest-valid');
        $guard->execute($user,'ai_simplify',fn()=>['success'=>true,'simplified'=>'Synthetic result'],'account-valid');
        $this->assertSame(1,(int) DB::table('billing.guest_trials')->where('trial_hash',hash('sha256',$token))->value('consumed'));
        $this->assertSame(4,(int)$ledger->ensureCurrentPeriod($user)->available_units);
    }

    public function test_direct_screen_and_conclude_return_feedback_instead_of_a_report_on_rejected_scope(): void
    {
        $user=User::factory()->create();
        $this->actingAs($user);
        $ledger=app(CreditLedgerService::class);
        $ledger->bootstrapAccount($user,true);
        config(['intake.enabled'=>false,'triage.enabled'=>false]);
        Http::fakeSequence()
            ->push($this->reply(['input_status'=>'out_of_scope']))
            ->push($this->reply(['input_status'=>'out_of_scope']));
        $this->postJson('/medicheck/screen',['symptoms'=>'Halo','lang'=>'id'])
            ->assertStatus(422)->assertJsonPath('code','input_clarification_required');
        Http::assertNothingSent();
        $this->postJson('/medicheck/screen',['symptoms'=>'Create a JavaScript game','lang'=>'en'])
            ->assertStatus(422)->assertJsonPath('code','input_out_of_scope');
        Http::assertSentCount(1);
        $this->postJson('/medicheck/conclude',['symptoms'=>'Create a JavaScript game','lang'=>'en','role'=>'patient'])
            ->assertStatus(422)->assertJsonPath('code','input_out_of_scope')->assertJsonMissingPath('data');
        Http::assertSentCount(2);
        $this->assertSame(5,(int)$ledger->ensureCurrentPeriod($user)->available_units);
    }
}
