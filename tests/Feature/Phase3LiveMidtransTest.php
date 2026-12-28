<?php

namespace Tests\Feature;

use App\Models\Billing\CreditAccount;
use App\Models\Billing\CreditLedgerEntry;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\Gateways\MidtransSnapLiveAdapter;
use App\Services\Billing\LivePaymentService;
use App\Services\Billing\PlanCatalogService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class Phase3LiveMidtransTest extends TestCase
{
    use DatabaseTransactions;
    private const SECRET='synthetic-signature-secret-for-fixture';
    private const HOST='https://app.midtrans.com/snap/v1/transactions';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function live(): void
    {
        $this->app->instance('env','production');
        config(['app.env'=>'production','app.debug'=>false,'app.url'=>'https://pharmasis.test',
            'pharmasis_billing.payment.mode'=>'production','pharmasis_billing.payment.live_enabled'=>true,
            'pharmasis_billing.payment.merchant_approved'=>false,'pharmasis_billing.payment.webhook_configured'=>false,'pharmasis_billing.payment.emergency_stop'=>false,
            'pharmasis_billing.payment.midtrans.enabled'=>true,'pharmasis_billing.payment.midtrans.is_production'=>true,
            'pharmasis_billing.payment.midtrans.server_key'=>'Mid-server-synthetic-ONLY',
            'pharmasis_billing.payment.midtrans.client_key'=>'Mid-client-synthetic-ONLY',
            'pharmasis_billing.payment.midtrans.signature_secret_key'=>self::SECRET,
            'pharmasis_billing.purchases_enabled'=>false,'pharmasis_billing.enforcement_enabled'=>false,
            'pharmasis_billing.guest_trial_enabled'=>false,'botguard.mode'=>'off']);
        $control=app(\App\Services\Billing\SalesControlService::class);
        $fingerprint=(new \ReflectionMethod($control,'fingerprint'))->invoke($control);
        \Illuminate\Support\Facades\DB::table('billing.sales_control')->where('id',1)->update(['enabled'=>true,'provider_verified_at'=>now(),'deployment_fingerprint'=>$fingerprint,'attested_at'=>now(),'attestation_fingerprint'=>$fingerprint,'metering_started_at'=>now()]);
        app(PlanCatalogService::class)->syncFromConfig();
    }

    private function fakeCheckout(): void
    {
        Http::fake([self::HOST=>Http::response(['token'=>'synthetic-token-1','redirect_url'=>'https://app.midtrans.com/snap/v2/vtweb/testtoken'],201)]);
    }

    private function providerStatus(PaymentOrder $o,string $status='settlement',?string $amount=null,?string $currency='IDR',?string $id=null): array
    {
        return ['order_id'=>$id??$o->merchant_order_id,'gross_amount'=>$amount??($o->amount_minor.'.00'),
            'currency'=>$currency,'status_code'=>'200','transaction_status'=>$status,'fraud_status'=>'accept',
            'transaction_id'=>'fake-'.$o->merchant_order_id];
    }

    private function signed(PaymentOrder $o,string $status='settlement'): array
    {
        $data=$this->providerStatus($o,$status);
        $data['signature_key']=hash('sha512',$data['order_id'].$data['status_code'].$data['gross_amount'].self::SECRET);
        return $data;
    }

    public function test_admin_sales_switch_fails_closed_and_requires_provider_verification(): void
    {
        $this->live();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $gateway=app(MidtransSnapLiveAdapter::class);
        $admin=User::factory()->superAdmin()->create();
        $patient=User::factory()->create();
        $route=route('admin.billing.sales');
        $post=fn($actor,$enabled,$pass)=>$this->actingAs($actor)->withSession(['_token'=>'fixture-csrf'])->post($route,['enabled'=>$enabled,'current_password'=>$pass,'_token'=>'fixture-csrf']);
        $post($admin,0,'SyntheticPass!123')->assertRedirect(route('admin.billing.index'));
        $this->assertFalse($gateway->canStartCheckout());
        $post($patient,1,'password')->assertForbidden();
        $post($admin,1,'wrong password')->assertSessionHasErrors('sales');
        config(['pharmasis_billing.payment.emergency_stop'=>true]);
        $post($admin,1,'SyntheticPass!123')->assertSessionHasErrors('sales');
        Http::assertNothingSent();
        config(['pharmasis_billing.payment.emergency_stop'=>false]);
        $nextHttp=401;
        Http::fake(['https://api.midtrans.com/v2/pharmasis-readiness-*/status'=>function() use (&$nextHttp){return Http::response(['status_code'=>(string)$nextHttp],$nextHttp);}]);
        $post($admin,1,'SyntheticPass!123')->assertSessionHasErrors('sales');
        $this->assertFalse($gateway->canStartCheckout());
        $nextHttp=404;
        $admin->forceFill(['mfa_enabled'=>true])->save();
        $post($admin,1,'SyntheticPass!123')->assertSessionHasErrors('sales');
        $admin->forceFill(['mfa_enabled'=>false])->save();
        $post($admin,1,'SyntheticPass!123')->assertRedirect(route('admin.billing.index'));
        $this->assertTrue($gateway->canStartCheckout());
        $this->assertTrue(\App\Models\AuditEvent::query()->where('event_type','billing.sales_control_changed')->exists());
        $post($admin,0,'SyntheticPass!123')->assertRedirect(route('admin.billing.index'));
        $this->assertFalse($gateway->canStartCheckout());
        $this->assertTrue($gateway->isLiveConfigured());
        Http::assertSentCount(2);
    }

    public function test_dashboard_alone_attests_then_enables_without_env_flag_changes(): void
    {
        $this->live();
        \Illuminate\Support\Facades\DB::table('billing.sales_control')->where('id',1)->update(['enabled'=>false,'attested_at'=>null,'metering_started_at'=>null]);
        $admin=User::factory()->superAdmin()->create();
        $gateway=app(MidtransSnapLiveAdapter::class);
        $control=app(\App\Services\Billing\SalesControlService::class);
        $this->assertTrue($gateway->deploymentReady());
        $this->assertFalse($gateway->canStartCheckout());
        $this->assertFalse($control::meteringEnabled());
        $this->actingAs($admin)->get(route('admin.billing.index'))->assertOk()->assertSee(route('admin.billing.sales.attest'));
        $this->actingAs($admin)->withSession(['_token'=>'fixture-csrf'])->post(route('admin.billing.sales'),['enabled'=>1,'current_password'=>'SyntheticPass!123','_token'=>'fixture-csrf'])->assertSessionHasErrors('sales');
        $next=401;
        Http::fake(['https://api.midtrans.com/v2/pharmasis-readiness-*/status'=>function()use(&$next){return Http::response(['status_code'=>(string)$next],$next);}]);
        $attest=fn()=> $this->actingAs($admin)->withSession(['_token'=>'fixture-csrf'])->post(route('admin.billing.sales.attest'),['merchant_approved'=>1,'webhook_verified'=>1,'current_password'=>'SyntheticPass!123','_token'=>'fixture-csrf']);
        $attest()->assertSessionHasErrors('sales');
        $this->assertFalse($control->attested());
        $next=404; $attest()->assertRedirect(route('admin.billing.index'));
        $this->assertTrue($control->attested());
        $this->assertFalse($gateway->canStartCheckout());
        $this->actingAs($admin)->withSession(['_token'=>'fixture-csrf'])->post(route('admin.billing.sales'),['enabled'=>1,'current_password'=>'SyntheticPass!123','_token'=>'fixture-csrf'])->assertRedirect(route('admin.billing.index'));
        $this->assertTrue($gateway->canStartCheckout());
        $this->assertTrue($control::meteringEnabled());
        $this->assertTrue($control::guestEnabled());
        $control->set($admin,false,'SyntheticPass!123');
        $this->assertFalse($gateway->canStartCheckout());
        $this->assertTrue($control::meteringEnabled());
        Http::assertSentCount(3);
    }

    public function test_sales_disable_preserves_existing_settlement_and_paid_entitlements(): void
    {
        $this->live(); $this->fakeCheckout();
        $user=User::factory()->create();
        $payments=app(LivePaymentService::class);
        $order=$payments->prepare($user,'plus');
        $admin=User::factory()->superAdmin()->create();
        app(\App\Services\Billing\SalesControlService::class)->set($admin,false,'SyntheticPass!123');
        $this->assertFalse(app(MidtransSnapLiveAdapter::class)->canStartCheckout());
        Http::fake(['https://api.midtrans.com/v2/'.$order->merchant_order_id.'/status'=>Http::response($this->providerStatus($order),200)]);
        $payments->refresh($order);
        $this->assertSame('plus',app(EntitlementService::class)->resolveEffectivePlan($user)->code);
        $this->assertSame(25,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        $this->assertFalse($payments->canSelect($user,'plus_max'));
        $this->assertTrue(app(EntitlementService::class)->evaluate($user,'emergency_triage')['allowed']);
    }

    public function test_mixed_environment_and_webhook_gate_do_not_create_payment(): void
    {
        $this->assertFalse(app(MidtransSnapLiveAdapter::class)->isLiveConfigured());
        $this->live();
        \Illuminate\Support\Facades\DB::table('billing.sales_control')->where('id',1)->update(['attested_at'=>null]);
        $this->assertTrue(app(MidtransSnapLiveAdapter::class)->isLiveConfigured());
        $this->assertFalse(app(MidtransSnapLiveAdapter::class)->canStartCheckout());
        $user=User::factory()->create();
        $this->actingAs($user)->withSession(['_token'=>'fixture-csrf'])->post(route('account.billing.live.create'),['package'=>'plus','_token'=>'fixture-csrf'])->assertNotFound();
        config(['pharmasis_billing.payment.webhook_configured'=>true,'pharmasis_billing.payment.midtrans.server_key'=>'SB-Mid-server-synthetic']);
        $this->assertFalse(app(MidtransSnapLiveAdapter::class)->isLiveConfigured());
        Http::assertNothingSent();
    }

    public function test_staged_credentials_cannot_start_sales_and_client_amount_is_ignored(): void
    {
        $this->live();
        $user=User::factory()->create();
        config(['pharmasis_billing.payment.merchant_approved'=>false,
            'pharmasis_billing.payment.webhook_configured'=>false,
            'pharmasis_billing.purchases_enabled'=>false,'pharmasis_billing.enforcement_enabled'=>false,
            'pharmasis_billing.guest_trial_enabled'=>false]);
        \Illuminate\Support\Facades\DB::table('billing.sales_control')->where('id',1)->update(['enabled'=>false,'attested_at'=>null,'metering_started_at'=>null]);
        $gateway=app(MidtransSnapLiveAdapter::class);
        $this->assertTrue($gateway->isLiveConfigured());
        $this->assertFalse($gateway->canStartCheckout());
        $this->actingAs($user)->withSession(['_token'=>'fixture-csrf'])->post(route('account.billing.live.create'),['package'=>'plus','amount'=>1,'_token'=>'fixture-csrf'])->assertNotFound();
        Http::assertNothingSent();
        $this->live();
        $this->fakeCheckout();
        $this->actingAs($user)->withSession(['_token'=>'fixture-csrf'])->post(route('account.billing.live.create'),['package'=>'plus','amount'=>1,'currency'=>'USD','_token'=>'fixture-csrf'])->assertRedirect('https://app.midtrans.com/snap/v2/vtweb/testtoken');
        $order=LivePaymentService::orders()->where('user_id',$user->id)->firstOrFail();
        $this->assertSame(19000,$order->amount_minor);
        $this->assertSame('IDR',$order->currency);
        Http::assertSentCount(1);
    }

    public function test_authoritative_plan_checkout_host_idempotency_admin_and_verified_email(): void
    {
        $this->live(); $this->fakeCheckout();
        $user=User::factory()->create();
        $order=app(LivePaymentService::class)->prepare($user,'plus');
        $this->assertSame(19000,$order->amount_minor);
        $this->assertSame('IDR',$order->currency);
        $this->assertFalse($order->is_synthetic); $this->assertFalse($order->is_sandbox);
        $this->assertSame(20,$order->plan->monthly_credit_allowance);
        $this->assertSame($order->id,app(LivePaymentService::class)->prepare($user,'plus')->id);
        Http::assertSentCount(1);
        Http::assertSent(fn($request)=>$request->url()===self::HOST && $request['transaction_details']['gross_amount']===19000
            && $request['transaction_details']['order_id']===$order->merchant_order_id
            && $request['item_details'][0]['price']===19000 && !isset($request['customer_details']));
        $this->actingAs(User::factory()->superAdmin()->create())->withSession(['_token'=>'fixture-csrf'])->post(route('account.billing.live.create'),['package'=>'plus_max','_token'=>'fixture-csrf'])->assertNotFound();
        $unverified=User::factory()->unverified()->create();
        $this->assertFalse(app(LivePaymentService::class)->canSelect($unverified,'plus'));
        $this->assertFalse(app(MidtransSnapLiveAdapter::class)::trustedCheckoutUrl('https://app.sandbox.midtrans.com/snap/v2/evil'));
    }

    public function test_webhook_signed_but_false_settlement_never_grants_and_verified_paid_grants_once(): void
    {
        $this->live(); $this->fakeCheckout();
        $user=User::factory()->create();$ledger=app(CreditLedgerService::class);
        $ledger->bootstrapAccount($user);
        $ledger->consume($ledger->reserve($user,'medifacts_report','fixture-one',1));
        $order=app(LivePaymentService::class)->prepare($user,'plus');
        $statusUrl='https://api.midtrans.com/v2/'.$order->merchant_order_id.'/status';
        $nextStatus=$this->providerStatus($order,'pending');
        Http::fake([$statusUrl=>function()use(&$nextStatus){return Http::response($nextStatus,200);}]);
        // The signature covers order/amount/status_code but not transaction_status.
        $payload=$this->signed($order,'settlement');
        $this->postJson(route('billing.midtrans.webhook'),$payload)->assertOk();
        $this->assertNull($order->fresh()->activated_at);
        $this->assertSame(4,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        $nextStatus=$this->providerStatus($order);
        $this->postJson(route('billing.midtrans.webhook'),$payload)->assertOk();
        $this->postJson(route('billing.midtrans.webhook'),$payload)->assertOk();
        $this->assertNotNull($order->fresh()->activated_at);
        $this->assertSame(24,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        $this->assertSame(1,CreditLedgerEntry::query()->where('user_id',$user->id)->where('operation_key','live-payment:'.$order->merchant_order_id)->where('entry_type','grant')->count());
        $this->assertSame('plus',app(EntitlementService::class)->resolveEffectivePlan($user)->code);
        $this->assertFalse(app(LivePaymentService::class)->canSelect($user,'plus'));
        $this->assertTrue(app(LivePaymentService::class)->canSelect($user,'plus_max'));
        $this->assertTrue(app(EntitlementService::class)->evaluate($user,'emergency_triage')['essential_free']);
    }

    public function test_wrong_order_amount_currency_and_invalid_signature_hold_payment(): void
    {
        $this->live(); $this->fakeCheckout();
        $user=User::factory()->create();$order=app(LivePaymentService::class)->prepare($user,'plus_max');
        $this->assertSame(29000,$order->amount_minor);$this->assertSame(40,$order->plan->monthly_credit_allowance);
        $statusUrl='https://api.midtrans.com/v2/'.$order->merchant_order_id.'/status';
        $signed=$this->signed($order);
        $bad=$signed; $bad['signature_key']=str_repeat('0',128);
        $this->postJson(route('billing.midtrans.webhook'),$bad)->assertForbidden();
        $nextStatus=[];
        Http::fake([$statusUrl=>function()use(&$nextStatus){return Http::response($nextStatus,200);}]);
        foreach([ $this->providerStatus($order,'settlement','29001.00'),$this->providerStatus($order,'settlement',null,'USD'),$this->providerStatus($order,'settlement',null,'IDR','other') ] as $badStatus){
            $nextStatus=$badStatus;
            $this->postJson(route('billing.midtrans.webhook'),$signed)->assertStatus(503);
            $this->assertNull($order->fresh()->activated_at);
            $this->assertSame(5,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        }
        $other=User::factory()->create();
        $this->actingAs($other)->withSession(['_token'=>'fixture-csrf'])->post(route('account.billing.live.status',['order'=>$order->public_id]),['_token'=>'fixture-csrf'])->assertNotFound();
    }

    public function test_live_upgrade_expires_paid_credits_no_repeat_or_downgrade_and_reversal_free_safety(): void
    {
        $this->live(); $this->fakeCheckout();
        $user=User::factory()->create();$payments=app(LivePaymentService::class);
        $plus=$payments->prepare($user,'plus');
        Http::fake(['https://api.midtrans.com/v2/'.$plus->merchant_order_id.'/status'=>Http::response($this->providerStatus($plus),200)]);
        $payments->refresh($plus);
        $this->assertSame(25,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        $this->assertFalse($payments->canSelect($user,'plus'));
        $max=$payments->prepare($user,'plus_max');
        $maxState=$this->providerStatus($max);
        Http::fake(['https://api.midtrans.com/v2/'.$max->merchant_order_id.'/status'=>function()use(&$maxState){return Http::response($maxState,200);}]);
        $payments->refresh($max);
        $this->assertSame(40,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        $this->assertFalse($payments->canSelect($user,'plus'));
        $this->assertFalse($payments->canSelect($user,'plus_max'));
        $this->assertSame('plus_max',app(EntitlementService::class)->resolveEffectivePlan($user)->code);
        $maxState=$this->providerStatus($max,'refund');
        $payments->refresh($max);
        $this->assertSame('provider_reversal_review',$max->fresh()->review_reason);
        $this->assertSame(0,(int)CreditAccount::query()->where('user_id',$user->id)->firstOrFail()->available_units);
        $this->assertTrue(app(EntitlementService::class)->evaluate($user,'emergency_triage')['allowed']);
    }

    public function test_production_public_pricing_contains_no_sandbox_order_action_and_server_prices(): void
    {
        $this->live();
        $user=User::factory()->create();
        $this->actingAs($user)->get(route('account.billing.live',['plan'=>'plus']))->assertOk()->assertSee('19.000')->assertSee(route('account.billing.live.create'));
        $html=$this->actingAs($user)->get('/?lang=id')->assertOk()->getContent();
        $start=strpos($html,'id="section-pricing"');$end=strpos($html,'id="section-cta"');$pricing=substr($html,$start,$end-$start);
        $this->assertStringContainsString('Rp 19.000',$pricing);
        $this->assertStringContainsString('Rp 29.000',$pricing);
        $this->assertStringNotContainsString('Sandbox',$pricing);
        $this->assertStringContainsString('/account/billing/live?plan=plus',$pricing);
        Http::assertNothingSent();
    }
}
