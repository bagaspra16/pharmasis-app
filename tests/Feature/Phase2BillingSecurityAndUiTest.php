<?php

namespace Tests\Feature;

use App\Models\Billing\UsageEvent;
use App\Models\ClinicianProfile;
use App\Models\User;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\PlanCatalogService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Phase2BillingSecurityAndUiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PlanCatalogService::class)->syncFromConfig();
    }

    public function test_production_views_and_metrics_exclude_local_test_content(): void
    {
        $patient=User::factory()->create(['preferred_locale'=>'id']);
        $admin=User::factory()->superAdmin()->create(['preferred_locale'=>'id']);
        foreach ([true,false] as $synthetic) {
            UsageEvent::query()->create(['user_id'=>$patient->id,'feature_key'=>'medicheck_conclude','units'=>0,'outcome'=>'shadow_recorded','enforcement_mode'=>'shadow','is_synthetic'=>$synthetic]);
        }
        $this->app->instance('env','production');
        config(['app.env'=>'production','pharmasis_billing.enforcement_enabled'=>false,'pharmasis_billing.purchases_enabled'=>false,'pharmasis_billing.guest_trial_enabled'=>false]);
        try {
            $this->actingAs($patient)->get('/?lang=id')->assertOk()->assertDontSee('data-home-credit-count',false);
            $this->get(route('account.billing'))->assertOk()->assertSee(__('billing.service_pending_title'))->assertDontSee('data-pb-ring style=',false)->assertSee('Rp19.000')->assertSee('Rp29.000')->assertSee(__('billing.package_rate'))->assertDontSee(__('billing.planned_rate'))->assertDontSee(route('account.billing.live',['plan'=>'plus']))->assertDontSee(__('billing.pilot_notice_title'));
            $this->assertCount(1,$this->getJson(route('account.billing.data'))->assertOk()->json('usage'));
            $this->actingAs($admin)->get(route('admin.billing.index'))->assertOk()->assertSee(__('billing.payment_unavailable'))->assertDontSee(__('billing.admin_payment_stub_body'))->assertDontSee(route('account.billing.sandbox'))
                ->assertSee('data-ab-num="accounts"',false)
                ->assertSee('data-billing-sales-control',false)
                ->assertSee('data-billing-period',false)
                ->assertSee('data-billing-event-total>1</div>',false)
                ->assertSee('data-chart-key="plus"',false)
                ->assertSee('data-chart-key="plus_max"',false)
                ->assertSee('data-billing-daily',false)
                ->assertSee('style="--height:0%"',false);
        } finally {
            $this->app->instance('env','testing');
            config(['app.env'=>'testing']);
        }
    }

    public function test_role_access_matrix_and_owner_isolation(): void
    {
        $this->get(route('account.billing'))->assertRedirect(route('login'));
        $this->getJson(route('account.billing.data'))->assertUnauthorized();
        $this->get(route('admin.billing.index'))->assertRedirect(route('login'));
        $this->getJson(route('admin.billing.data'))->assertUnauthorized();

        $patientA = User::factory()->create(['name' => 'Patient Alpha', 'email' => 'alpha@example.test']);
        $patientB = User::factory()->create(['name' => 'Patient Beta', 'email' => 'beta@example.test']);
        $admin = User::factory()->superAdmin()->create();

        app(CreditLedgerService::class)->bootstrapAccount($patientA, isSynthetic: true);
        app(CreditLedgerService::class)->bootstrapAccount($patientB, isSynthetic: true);

        UsageEvent::query()->create([
            'user_id' => $patientA->id,
            'feature_key' => 'medicheck_conclude',
            'provider' => 'groq',
            'model_id' => 'openai/gpt-oss-120b',
            'units' => 2,
            'outcome' => 'shadow_recorded',
            'enforcement_mode' => 'shadow',
            'is_synthetic' => true,
        ]);

        // Patient A sees own billing view, NO fake purchase/refund buttons, forbidden on admin billing.
        $resA = $this->actingAs($patientA)->get(route('account.billing'))->assertOk();
        $resA->assertSee(__('billing.pilot_notice_title'));
        $resA->assertDontSee('name="plan_id"', false);
        $resA->assertDontSee('Checkout', false);
        $resA->assertDontSee('Refund now', false);
        $this->actingAs($patientA)->get(route('admin.billing.index'))->assertForbidden();
        $this->actingAs($patientA)->getJson(route('admin.billing.data'))->assertForbidden();

        // Patient B cannot see Patient A's usage event.
        $dataB = $this->actingAs($patientB)->getJson(route('account.billing.data', ['user_id' => $patientA->id]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->json();
        $this->assertCount(0, $dataB['usage']);
        $this->assertCount(7, $dataB['usage_daily']);
        $this->assertSame(0, array_sum(array_column($dataB['usage_daily'], 'count')));
        $dataA = $this->actingAs($patientA)->getJson(route('account.billing.data'))->assertOk()->json();
        $this->assertSame(1, array_sum(array_column($dataA['usage_daily'], 'count')));


        // Verified clinician sees own billing page inside personal shell.
        $clinician = User::factory()->clinicianRole()->create();
        $profile = new ClinicianProfile([
            'user_id' => $clinician->id,
            'legal_name' => 'Synthetic Doctor',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_is_lifetime' => true,
            'sip_expires_at' => now()->addYear()->toDateString(),
            'is_synthetic' => true,
        ]);
        $profile->verification_status = ClinicianProfile::STATUS_VERIFIED;
        $profile->save();

        $this->actingAs($clinician)->get(route('account.billing'))->assertOk()->assertSee('personal-shell is-clinician', false);
        $this->actingAs($clinician)->get(route('admin.billing.index'))->assertForbidden();

        // Suspended account is blocked from billing endpoints.
        $suspended = User::factory()->create();
        $suspended->account_status = User::STATUS_SUSPENDED;
        $suspended->suspended_at = now();
        $suspended->save();
        $this->actingAs($suspended)->get(route('account.billing'))->assertRedirect(route('login'));

        // Super Admin billing snapshot contains ONLY aggregates (no emails/names/prompts).
        $adminJson = $this->actingAs($admin)->getJson(route('admin.billing.data'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->getContent();

        $this->assertStringNotContainsString('alpha@example.test', $adminJson);
        $this->assertStringNotContainsString('Patient Alpha', $adminJson);
        $this->actingAs($admin)->get(route('admin.billing.index'))->assertOk()->assertSee('MIDTRANS_SNAP')->assertSee(__('billing.plan_internal_note'));
        $this->get(route('account.billing'))->assertRedirect(route('admin.billing.index'));
        $this->getJson(route('account.billing.data'))->assertRedirect(route('admin.billing.data'));
        $this->assertFalse(app(\App\Services\Billing\EntitlementService::class)->evaluate($admin,'ai_simplify')['chargeable']);
    }

    public function test_admin_can_save_idempotent_inactive_draft_only_with_current_password(): void
    {
        $patient=\App\Models\User::factory()->create();
        $admin=\App\Models\User::factory()->superAdmin()->create(['password'=>\Illuminate\Support\Facades\Hash::make('SyntheticTestOnly!123')]);
        app(\App\Services\Billing\PlanCatalogService::class)->syncFromConfig();
        $active=\App\Models\Billing\Plan::query()->where('code','premium')->where('is_active',true)->firstOrFail();
        $features=[];foreach(config('pharmasis_billing.features') as $key=>$def)if(!empty($def['chargeable'])&&empty($def['essential_unpaywalled'])&&empty($def['requires_super_admin']))$features[$key]=['enabled'=>'1','cost'=>'2'];
        $payload=['plan_code'=>'premium','allowance'=>40,'currency'=>'IDR','price_minor'=>29000,'features'=>$features,'current_password'=>'SyntheticTestOnly!123','is_active'=>true,'is_purchasable'=>true];
        $this->actingAs($patient)->post(route('admin.billing.drafts'),$payload)->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.billing.drafts'),array_replace($payload,['current_password'=>'wrong']))->assertUnprocessable();
        $this->post(route('admin.billing.drafts'),$payload)->assertRedirect(route('admin.billing.index'));
        $draft=\App\Models\Billing\Plan::query()->where('code','premium')->where('is_active',false)->latest('id')->firstOrFail();
        $this->assertFalse($draft->is_purchasable);$this->assertTrue($draft->is_preview);$this->assertSame(40,$draft->monthly_credit_allowance);
        $this->assertSame(29000,$draft->price_minor);$this->assertSame($active->id,app(\App\Services\Billing\PlanCatalogService::class)->findLatestByCode('premium')->id);
        foreach(['emergency_triage','medicheck_route','medicheck_screen','medicheck_conclude'] as $key){$ent=$draft->entitlements()->where('feature_key',$key)->firstOrFail();$this->assertTrue($ent->is_enabled);$this->assertSame(0,$ent->credit_cost);}
        $this->post(route('admin.billing.drafts'),$payload)->assertRedirect(route('admin.billing.index'));
        $this->assertSame(1,\App\Models\Billing\Plan::query()->where('code','premium')->where('is_active',false)->count());
        $this->assertDatabaseHas('ops.audit_events',['event_type'=>'billing.plan_draft_created','entity_id'=>(string)$draft->id]);
        $this->actingAs($patient)->getJson(route('account.billing.data'))->assertOk()->assertJsonPath('plan.code','free')->assertJsonPath('purchases_enabled',false)->assertJsonPath('preview_plans.1.code','premium')->assertJsonPath('preview_plans.1.version',1)->assertJsonPath('preview_plans.1.price_minor',null)->assertJsonMissingPath('drafts');
    }

    public function test_all_11_locales_have_exact_billing_key_parity_and_rtl_renders(): void
    {
        $locales = config('pharmasis_identity.locales', ['en']);
        $this->assertCount(11, $locales);

        $enKeys = array_keys(require base_path('lang/en/billing.php'));
        sort($enKeys);

        foreach ($locales as $locale) {
            $path = base_path("lang/{$locale}/billing.php");
            $this->assertFileExists($path, "Missing billing dictionary for locale '{$locale}'.");
            $dict = require $path;
            $keys = array_keys($dict);
            sort($keys);
            $this->assertSame($enKeys, $keys, "Locale '{$locale}' billing keys differ from 'en'.");
            foreach ($dict as $k => $val) {
                $this->assertIsString($val, "Locale '{$locale}' key '{$k}' must be string.");
                $this->assertNotSame('', trim($val), "Locale '{$locale}' key '{$k}' must not be empty.");
            }
        }

        // Arabic RTL rendering on both personal & admin billing views.
        $patient = User::factory()->create(['preferred_locale' => 'ar']);
        $admin = User::factory()->superAdmin()->create(['preferred_locale' => 'ar']);

        $this->actingAs($patient)->get(route('account.billing', ['lang' => 'ar']))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الخطة ورصيد الاستخدام');

        $this->actingAs($admin)->get(route('admin.billing.index', ['lang' => 'ar']))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('ملخص الفوترة والاستخدام');
    }
}
