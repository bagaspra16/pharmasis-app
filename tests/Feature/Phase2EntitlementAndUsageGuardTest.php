<?php

namespace Tests\Feature;

use App\Models\Billing\CreditAccount;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\Billing\UsageEvent;
use App\Models\ClinicianProfile;
use App\Models\User;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\InsufficientCreditsException;
use App\Services\Billing\PlanCatalogService;
use App\Services\Billing\UsageGuardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class Phase2EntitlementAndUsageGuardTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['pharmasis_billing.shadow_mode_enabled' => true]);
        app(PlanCatalogService::class)->syncFromConfig();
    }

    public function test_premium_plan_cannot_bypass_rbac_or_expired_clinician_verification(): void
    {
        $premium = Plan::query()->where('code', 'premium')->firstOrFail();

        $patient = User::factory()->create();
        Subscription::query()->create([
            'user_id' => $patient->id,
            'plan_id' => $premium->id,
            'status' => Subscription::STATUS_ACTIVE,
            'is_synthetic' => true,
            'current_period_start' => now(),
            'current_period_end' => now()->addDays(30),
            'source' => 'system',
        ]);

        $entitlements = app(EntitlementService::class);
        $this->assertFalse($entitlements->evaluate($patient, 'medicheck_analyze_clinical')['allowed']);
        $this->assertFalse($entitlements->evaluate($patient, 'mediops_assistant')['allowed']);
        $this->actingAs($patient)->get(route('clinician.workspace'))->assertForbidden();
        $this->actingAs($patient)->get(route('admin.dashboard'))->assertForbidden();

        // Expired clinician with active Premium still fails closed.
        $expiredClinician = User::factory()->clinicianRole()->create();
        $profile = new ClinicianProfile([
            'user_id' => $expiredClinician->id,
            'legal_name' => 'Synthetic Expired',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_is_lifetime' => true,
            'sip_expires_at' => now()->subDay()->toDateString(),
            'is_synthetic' => true,
        ]);
        $profile->verification_status = ClinicianProfile::STATUS_VERIFIED;
        $profile->save();
        Subscription::query()->create([
            'user_id' => $expiredClinician->id,
            'plan_id' => $premium->id,
            'status' => Subscription::STATUS_ACTIVE,
            'is_synthetic' => true,
            'current_period_start' => now(),
            'current_period_end' => now()->addDays(30),
            'source' => 'system',
        ]);

        $this->assertFalse($entitlements->evaluate($expiredClinician, 'medicheck_analyze_clinical')['allowed']);
        $this->actingAs($expiredClinician)->get(route('clinician.workspace'))->assertForbidden();
    }

    public function test_shadow_mode_records_telemetry_without_deducting_credits(): void
    {
        config([
            'pharmasis_billing.enforcement_enabled' => false,
            'pharmasis_billing.shadow_mode_enabled' => true,
        ]);

        $user = User::factory()->create();
        $ledger = app(CreditLedgerService::class);
        $initial = $ledger->bootstrapAccount($user, isSynthetic: true)->available_units;

        $result = app(UsageGuardService::class)->execute(
            $user,
            'ai_humanize_drug',
            fn () => ['usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50, 'total_tokens' => 150]],
            'shadow-op-1',
            'groq',
            'openai/gpt-oss-120b',
            isSynthetic: true
        );

        $this->assertSame(150, $result['usage']['total_tokens']);
        $this->assertSame($initial, CreditAccount::query()->where('user_id', $user->id)->value('available_units'));

        $event = UsageEvent::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('shadow_recorded', $event->outcome);
        $this->assertSame('shadow', $event->enforcement_mode);
        $this->assertSame(100, $event->input_tokens);
        $this->assertSame(50, $event->output_tokens);
        $this->assertNull($event->estimated_cost_minor);
    }

    public function test_enforced_mode_consumes_on_success_releases_on_failure_and_never_gates_emergency(): void
    {
        config([
            'pharmasis_billing.enforcement_enabled' => true,
            'pharmasis_billing.shadow_mode_enabled' => true,
        ]);

        $user = User::factory()->create();
        $admin = User::factory()->superAdmin()->create();
        $ledger = app(CreditLedgerService::class);
        $guard = app(UsageGuardService::class);
        $initial = $ledger->bootstrapAccount($user, isSynthetic: true)->available_units;

        // Registered Free counts one optional user-visible action, even if Premium would weight it differently.
        $guard->execute($user, 'ai_humanize_drug', fn () => 'ok', 'enf-ok', 'groq', 'openai/gpt-oss-120b', isSynthetic: true);
        $this->assertSame($initial - 1, CreditAccount::query()->where('user_id', $user->id)->value('available_units'));

        // Failure releases reserved units back.
        try {
            $guard->execute($user, 'ai_humanize_drug', fn () => throw new RuntimeException('boom'), 'enf-fail', 'groq', 'openai/gpt-oss-120b', isSynthetic: true);
            $this->fail('Expected exception to bubble.');
        } catch (RuntimeException) {
            // expected
        }
        $this->assertSame($initial - 1, CreditAccount::query()->where('user_id', $user->id)->value('available_units'));

        // Drain user to 0 credits.
        $account = CreditAccount::query()->where('user_id', $user->id)->firstOrFail();
        if ($account->available_units > 0) {
            $r = $ledger->reserve($user, 'ai_simplify', 'drain-zero', $account->available_units);
            $ledger->consume($r);
        }

        // Chargeable AI operation denied when exhausted.
        try {
            $guard->execute($user, 'ai_simplify', fn () => 'should-not-run', 'enf-denied', 'groq', 'openai/gpt-oss-120b', isSynthetic: true);
            $this->fail('Expected quota denial.');
        } catch (InsufficientCreditsException) {
            // expected
        }

        // Essential emergency triage NEVER blocked even at 0 credits.
        $emergencyResult = $guard->execute($user, 'emergency_triage', fn () => 'call_emergency', 'enf-emerg', 'local', null, isSynthetic: true);
        $this->assertSame('call_emergency', $emergencyResult);

        foreach (['medicheck_route','medicheck_screen','medicheck_conclude'] as $requiredFeature) {
            $this->assertSame('base-safe', $guard->execute($user, $requiredFeature, fn () => 'base-safe', isSynthetic:true));
        }
        $this->assertSame(0, CreditAccount::query()->where('user_id',$user->id)->value('available_units'));
        foreach(['mediops_assistant','medicheck_analyze_clinical'] as $forbiddenFeature){
            try{$guard->execute($user,$forbiddenFeature,fn()=>throw new RuntimeException('callback must not run'));$this->fail('Role denial expected');}
            catch(\Illuminate\Auth\Access\AuthorizationException){$this->assertTrue(true);}
        }
        // Use the explicit synthetic triage-review flag, never enabled for production by this test.
        config(['triage.enabled'=>true,'triage.allow_unreviewed'=>true]);
        Http::fake();
        // Emergency wording on /medicheck/route bypasses quota without calling Groq.
        $this->actingAs($user)
            ->postJson('/medicheck/route', [
                'input' => 'I have crushing chest pain radiating to my arm',
                'lang'=>'en',
                'plan' => 'premium',
                'role' => 'super_admin',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.classification', 'emergency_alert');
        Http::assertNothingSent();

        // Active Super Admin bypasses product quota ONLY.
        $adminResult = $guard->execute($admin, 'ai_simplify', fn () => 'admin-ok', 'adm-1', 'groq', 'openai/gpt-oss-120b', isSynthetic: true);
        $this->assertSame('admin-ok', $adminResult);
        $this->assertTrue(UsageEvent::query()->where('user_id', $admin->id)->where('outcome', 'bypassed_admin')->exists());
    }
}
