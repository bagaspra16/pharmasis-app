<?php

namespace Tests\Feature;

use App\Models\Billing\PaymentOrder;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Services\Billing\Gateways\MidtransSnapSandboxAdapter;
use App\Services\Billing\PlanCatalogService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase2SandboxCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'pharmasis_billing.payment.mode'=>'sandbox',
            'pharmasis_billing.payment.midtrans.enabled'=>true,
            'pharmasis_billing.payment.midtrans.is_production'=>false,
            'pharmasis_billing.payment.midtrans.server_key'=>'SB-synthetic-only',
            'pharmasis_billing.payment.midtrans.client_key'=>'synthetic-client',
            'pharmasis_billing.payment.midtrans.signature_secret_key'=>'synthetic-signature',
        ]);
        app(PlanCatalogService::class)->syncFromConfig();
    }

    public function test_sandbox_checkout_is_owner_scoped_and_cannot_grant_real_subscription(): void
    {
        $patient=User::factory()->create();
        $other=User::factory()->create();
        $this->get(route('account.billing.sandbox'))->assertRedirect(route('login'));
        $this->actingAs($patient)->get(route('account.billing.sandbox',['plan'=>'plus_max']))->assertOk()->assertSee('29.000')->assertSee('value="qris"',false)->assertSee('value="bank"',false)->assertSee('value="card"',false);
        $this->post(route('account.billing.sandbox.create'),['package'=>'bogus','method'=>'qris'])->assertSessionHasErrors('package');
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions'=>Http::response(['token'=>'test-token','redirect_url'=>'https://app.sandbox.midtrans.com/snap/v3/redirection/test-token'],201)]);
        $this->post(route('account.billing.sandbox.create'),['package'=>'plus_max','method'=>'qris','amount_minor'=>1,'user_id'=>$other->id])->assertRedirect('https://app.sandbox.midtrans.com/snap/v3/redirection/test-token');
        $order=PaymentOrder::where('user_id',$patient->id)->where('is_synthetic',true)->latest('id')->firstOrFail();
        $this->assertSame(29000,$order->amount_minor);
        $this->assertTrue($order->is_sandbox);
        Http::assertSent(fn($r)=>$r['transaction_details']['gross_amount']===29000 && $r['enabled_payments']===['other_qris'] && !isset($r['customer_details']));
        $this->actingAs($other)->post(route('account.billing.sandbox.status',['order'=>$order->public_id]))->assertNotFound();
        Http::fake(['https://api.sandbox.midtrans.com/v2/*/status'=>Http::response(['status_code'=>'200','order_id'=>$order->merchant_order_id,'transaction_id'=>'synthetic-tx','gross_amount'=>'29000.00','currency'=>'IDR','transaction_status'=>'settlement'],200)]);
        $this->actingAs($patient)->post(route('account.billing.sandbox.status',['order'=>$order->public_id]))->assertRedirect(route('account.billing.sandbox'));
        $this->assertSame(PaymentOrder::STATUS_PAID,$order->fresh()->status);
        $this->assertSame(0,Subscription::where('user_id',$patient->id)->count());
        $this->assertFalse((bool)config('pharmasis_billing.purchases_enabled'));
    }

    public function test_production_or_wrong_key_fails_closed(): void
    {
        $patient=User::factory()->create();
        config(['pharmasis_billing.payment.midtrans.is_production'=>true]);
        $this->assertFalse(app(MidtransSnapSandboxAdapter::class)->isSandboxConfigured());
        $this->actingAs($patient)->get(route('account.billing.sandbox'))->assertNotFound();
        $this->post(route('account.billing.sandbox.create'),['package'=>'plus','method'=>'card'])->assertNotFound();
        Http::assertNothingSent();
    }
    public function test_demo_only_payment_carries_unused_free_credits_once_after_authoritative_status(): void
    {
        $demo=User::factory()->create(['email'=>'sandbox-demo-fixture@pharmasis.test']);
        config(['pharmasis_billing.sandbox_demo_account_email'=>$demo->email,'pharmasis_billing.payment.midtrans.client_key'=>'SB-Mid-client-fixture']);
        $ledger=app(\App\Services\Billing\CreditLedgerService::class);
        $this->assertSame(5,$ledger->bootstrapAccount($demo,true)->available_units);
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions'=>Http::response(['token'=>'fixture-snap-token','redirect_url'=>'https://app.sandbox.midtrans.com/snap/v3/redirection/test-token'],201)]);
        $this->actingAs($demo)->postJson(route('account.billing.sandbox.create'),['method'=>'bank','package'=>'plus'])->assertOk()->assertJsonPath('snap_token','fixture-snap-token');
        $order=PaymentOrder::where('user_id',$demo->id)->where('is_synthetic',true)->latest('id')->firstOrFail();
        $this->assertSame(5,$ledger->ensureCurrentPeriod($demo)->available_units);
        Http::fake(['https://api.sandbox.midtrans.com/v2/*/status'=>Http::response(['status_code'=>'200','order_id'=>$order->merchant_order_id,'transaction_id'=>'synthetic-demo-payment','gross_amount'=>'19000.00','currency'=>'IDR','transaction_status'=>'settlement'],200)]);
        $route=route('account.billing.sandbox.status',['order'=>$order->public_id]);
        $this->postJson($route)->assertOk()->assertJsonPath('activated',true);
        $this->postJson($route)->assertOk()->assertJsonPath('activated',true);
        $this->assertSame(25,$ledger->ensureCurrentPeriod($demo)->available_units);
        $this->assertSame('sandbox_plus',app(\App\Services\Billing\EntitlementService::class)->resolveEffectivePlan($demo)->code);
        $this->assertSame(1,Subscription::where('user_id',$demo->id)->where('external_reference',$order->merchant_order_id)->count());
        $this->assertTrue($ledger->reconcileAccount($demo)['balanced']);
        $this->assertFalse((bool)config('pharmasis_billing.purchases_enabled'));
        $this->getJson(route('account.billing.data'))->assertOk()->assertJsonPath('credits.available',25)->assertJsonPath('credits.free_carryover',5)->assertJsonPath('credits.period_capacity',25)->assertJsonPath('plan.code','sandbox_plus');
        // Active plans must never expose another subscription action, including via direct URL.
        $plus=route('account.billing.sandbox',['plan'=>'plus']);
        $max=route('account.billing.sandbox',['plan'=>'plus_max']);
        $home=$this->get('/?lang=id')->assertOk()->getContent();
        $pricing=substr($home,strpos($home,'id="section-pricing"'),strpos($home,'id="section-cta"')-strpos($home,'id="section-pricing"'));
        $this->assertStringNotContainsString('href="'.$plus.'"',$pricing);
        $this->assertStringContainsString('href="'.$max.'"',$pricing);
        $this->assertStringContainsString('data-pricing-active',$pricing);
        $this->get(route('account.billing'))->assertOk()->assertDontSee('href="'.$plus.'"',false)->assertSee('href="'.$max.'"',false);
        $this->get($plus)->assertRedirect(route('account.billing'));
        $before=PaymentOrder::where('user_id',$demo->id)->count();
        $this->postJson(route('account.billing.sandbox.create'),['method'=>'card','package'=>'plus'])->assertStatus(409);
        $this->assertSame($before,PaymentOrder::where('user_id',$demo->id)->count());
        $this->get($max)->assertOk();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions'=>Http::response(['token'=>'fixture-upgrade','redirect_url'=>'https://app.sandbox.midtrans.com/snap/v3/redirection/test-token'],201)]);
        $this->postJson(route('account.billing.sandbox.create'),['method'=>'bank','package'=>'plus_max'])->assertOk();
        $upgrade=PaymentOrder::where('user_id',$demo->id)->latest('id')->firstOrFail();
        Http::fake(['https://api.sandbox.midtrans.com/v2/'.$upgrade->merchant_order_id.'/status'=>Http::response(['status_code'=>'200','order_id'=>$upgrade->merchant_order_id,'transaction_id'=>'synthetic-max-payment','gross_amount'=>'29000.00','currency'=>'IDR','transaction_status'=>'settlement'],200)]);
        // Activate fixture without another external request; provider status verified through adapter.
        $this->postJson(route('account.billing.sandbox.status',['order'=>$upgrade->public_id]))->assertOk()->assertJsonPath('activated',true);
        $this->getJson(route('account.billing.data'))->assertOk()->assertJsonPath('plan.code','sandbox_plus_max');
        $home=$this->get('/?lang=id')->assertOk()->getContent();
        $pricing=substr($home,strpos($home,'id="section-pricing"'),strpos($home,'id="section-cta"')-strpos($home,'id="section-pricing"'));
        $this->assertStringNotContainsString('href="'.$plus.'"',$pricing);
        $this->assertStringNotContainsString('href="'.$max.'"',$pricing);
        $this->get(route('account.billing'))->assertOk()->assertDontSee('href="'.$plus.'"',false)->assertDontSee('href="'.$max.'"',false);
        // Expire the synthetic request throttle window before verifying both direct POSTs.
        $this->travel(61)->seconds();
        foreach(['plus','plus_max'] as $package){
            $this->get(route('account.billing.sandbox',['plan'=>$package]))->assertRedirect(route('account.billing'));
            $this->postJson(route('account.billing.sandbox.create'),['method'=>'card','package'=>$package])->assertStatus(409);
        }
        $this->assertSame($before+1,PaymentOrder::where('user_id',$demo->id)->count());
        $this->assertTrue($ledger->reconcileAccount($demo)['balanced']);

    }
}
