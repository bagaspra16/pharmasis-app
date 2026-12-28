<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase1AdminAssistantTest extends TestCase
{
    use DatabaseTransactions;

    public function test_assistant_access_is_role_locked_and_rejects_private_or_unknown_context(): void
    {
        Http::fake();
        $this->postJson(route('admin.assistant.ask'), ['message'=>'Review verification queue','context'=>'admin_operations'])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson(route('admin.assistant.ask'), ['message'=>'Review verification queue','context'=>'admin_operations'])->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->postJson(route('admin.assistant.ask'), ['message'=>'Review verification queue','context'=>'clinical_patient'])->assertUnprocessable();
        $this->postJson(route('admin.assistant.ask'), ['message'=>'Review verification for test@example.test','context'=>'admin_operations'])->assertUnprocessable()->assertJsonPath('code','private_input');
        $this->postJson(route('admin.assistant.ask'), ['message'=>'Unrelated fiction','context'=>'admin_operations'])->assertUnprocessable()->assertJsonPath('code','out_of_scope');
        Http::assertNothingSent();
    }

    public function test_assistant_transmits_only_normalized_aggregate_context_and_returns_provider_usage(): void
    {
        config(['services.groq.key'=>'synthetic-key','services.groq.key_2'=>'','services.groq.key_3'=>'','services.groq.key_4'=>'','services.groq.key_5'=>'']);
        $admin=User::factory()->superAdmin()->create(['name'=>'Synthetic Person Private','email'=>'private-admin@example.test']);
        Http::fake(['api.groq.com/*'=>Http::response(['choices'=>[['message'=>['content'=>'Review the pending verification queue.']]],'usage'=>['prompt_tokens'=>50,'completion_tokens'=>12,'total_tokens'=>62]])]);
        $this->actingAs($admin)->postJson(route('admin.assistant.ask'),['context'=>'admin_operations','message'=>'Review verification for Synthetic Person Private'])
            ->assertOk()->assertJsonPath('answer','Review the pending verification queue.')->assertJsonPath('usage.total_tokens',62);
        Http::assertSent(function ($request) {
            $payload=json_encode($request->data());
            return str_contains($payload,'verification') && str_contains($payload,'admin_operations')
                && !str_contains($payload,'Synthetic Person Private') && !str_contains($payload,'private-admin@example.test')
                && !str_contains($payload,'provider_subject') && !str_contains($payload,'actor_user_id');
        });
        $event=AuditEvent::where('event_type','ops.admin_assistant_used')->where('actor_user_id',$admin->id)->latest('created_at')->first();
        $this->assertTrue($event->metadata['quota_exempt']);
        $this->assertSame(62,$event->metadata['usage']['total_tokens']);
        $this->assertStringNotContainsString('Synthetic Person Private',json_encode($event->metadata));
    }
    public function test_indonesian_workflow_guide_never_reaches_provider(): void
    {
        Http::fake();
        $admin=User::factory()->superAdmin()->create();
        $response=$this->actingAs($admin)->postJson(route('admin.assistant.ask'),['context'=>'admin_operations','message'=>'Bagaimana cara melakukan verifikasi?']);
        $response->assertOk()->assertJsonPath('language','id');
        $this->assertStringContainsString('<strong>Verifikasi klinisi</strong>',$response->json('answer_html'));
        Http::assertNothingSent();
    }

    public function test_indonesian_aggregate_answer_has_safe_markdown_and_locale(): void
    {
        config(['services.groq.key'=>'synthetic-key','services.groq.key_2'=>'','services.groq.key_3'=>'','services.groq.key_4'=>'','services.groq.key_5'=>'']);
        $admin=User::factory()->superAdmin()->create();
        Http::fake(['api.groq.com/*'=>Http::response(['choices'=>[['message'=>['content'=>"## Ringkasan\n- **Verifikasi** kredensial.\n<script>alert(1)</script>"]]],'usage'=>['total_tokens'=>62]])]);
        $response=$this->actingAs($admin)->postJson(route('admin.assistant.ask'),['context'=>'admin_operations','message'=>'Ringkas verifikasi klinisi']);
        $response->assertOk()->assertJsonPath('language','id');
        $html=$response->json('answer_html');
        $this->assertStringContainsString('<strong>Verifikasi</strong>',$html);
        $this->assertStringContainsString('<li>',$html);
        $this->assertStringNotContainsString('<script>',$html);
        Http::assertSent(fn($request)=>str_contains($request->data()['messages'][0]['content'],'Bahasa Indonesia')&&!str_contains(json_encode($request->data()),'Ringkas verifikasi klinisi')&&!str_contains(json_encode($request->data()),'Penautan Google'));
    }
    public function test_voice_is_admin_only_requires_consent_and_returns_review_only(): void
    {
        config(['services.groq.key'=>'synthetic-key','services.groq.key_2'=>'','services.groq.key_3'=>'','services.groq.key_4'=>'','services.groq.key_5'=>'']);
        Http::fake(['api.groq.com/*'=>Http::response(['text'=>'Ringkas antrean verifikasi.'])]);
        $wav='RIFF'.pack('V',1636).'WAVEfmt '.pack('VvvVVvv',16,1,1,8000,16000,2,16).'data'.pack('V',1600).str_repeat(chr(0),1600);
        $makeFile=fn()=>\Illuminate\Http\UploadedFile::fake()->createWithContent('synthetic.wav',$wav);
        $route=route('admin.assistant.transcribe');
        $this->withHeader('Accept','application/json')->post($route,['audio'=>$makeFile(),'context'=>'admin_operations','consent'=>'1'])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->post($route,['audio'=>$makeFile(),'context'=>'admin_operations','consent'=>'1'])->assertForbidden();
        $admin=User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post($route,['audio'=>$makeFile(),'context'=>'admin_operations'])->assertUnprocessable();
        Http::assertNothingSent();
        $this->post($route,['audio'=>$makeFile(),'context'=>'admin_operations','consent'=>'1'])->assertOk()->assertJsonPath('text','Ringkas antrean verifikasi.')->assertJsonPath('review_required',true);
        Http::assertSentCount(1);
        Http::assertSent(fn($request)=>str_contains($request->url(),'/audio/transcriptions'));
        $event=AuditEvent::where('event_type','ops.admin_assistant_transcribed')->where('actor_user_id',$admin->id)->latest('created_at')->first();
        $this->assertNotNull($event);
        $this->assertStringNotContainsString('Ringkas antrean',json_encode($event->metadata));
    }
    public function test_history_is_encrypted_owner_scoped_and_reopens_without_provider_requests(): void
    {
        Http::fake();
        $first=User::factory()->superAdmin()->create();
        $second=User::factory()->superAdmin()->create();
        $patient=User::factory()->create();
        $this->getJson(route('admin.assistant.history'))->assertUnauthorized();
        $this->actingAs($patient)->getJson(route('admin.assistant.history'))->assertForbidden();
        $question='Bagaimana cara melakukan verifikasi?';
        $response=$this->actingAs($first)->postJson(route('admin.assistant.ask'),['context'=>'admin_operations','message'=>$question])->assertOk();
        $id=$response->json('id');
        $stored=\Illuminate\Support\Facades\DB::table('ops.ai_conversation_turns')->where('id',$id)->first();
        $this->assertSame($first->id,$stored->owner_user_id);
        $this->assertNotSame($question,$stored->question);
        $this->assertStringNotContainsString('Verifikasi klinisi',$stored->answer);
        $this->getJson(route('admin.assistant.history'))->assertOk()->assertJsonPath('turns.0.question',$question)->assertJsonPath('turns.0.id',$id);
        $this->actingAs($second)->getJson(route('admin.assistant.history'))->assertOk()->assertJsonCount(0,'turns');
        $this->actingAs($second)->postJson(route('admin.assistant.history.clear'),['confirm'=>true])->assertOk();
        $this->actingAs($first)->getJson(route('admin.assistant.history'))->assertJsonCount(1,'turns');
        $this->postJson(route('admin.assistant.history.clear'),[])->assertUnprocessable();
        $this->postJson(route('admin.assistant.history.clear'),['confirm'=>true])->assertOk();
        $this->getJson(route('admin.assistant.history'))->assertJsonCount(0,'turns');
        Http::assertNothingSent();
    }
}
