<?php

namespace Tests\Feature;

use App\Models\Billing\OutboxEvent;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\Plan;
use App\Models\Billing\WebhookEvent;
use App\Models\User;
use App\Services\Billing\Gateways\MidtransSnapStubAdapter;
use App\Services\Billing\Gateways\PaymentWebhookProcessor;
use App\Services\Billing\PlanCatalogService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase2PaymentAdapterStubTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        app(PlanCatalogService::class)->syncFromConfig();
    }

    public function test_stub_fails_closed_when_disabled_and_never_calls_network(): void
    {
        $user = User::factory()->create();
        $plan = Plan::query()->where('code', 'premium')->firstOrFail();

        $order = PaymentOrder::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'provider' => 'midtrans_snap',
            'merchant_order_id' => 'PHARM-TEST-001',
            'amount_minor' => 50000,
            'currency' => 'IDR',
            'status' => PaymentOrder::STATUS_PENDING,
            'is_sandbox' => true,
            'is_synthetic' => true,
            'idempotency_key' => 'idem-order-001',
        ]);

        $disabled = new MidtransSnapStubAdapter('synthetic-server-key', false);
        $this->assertFalse($disabled->isLiveConfigured());

        try {
            $disabled->createCheckout($order);
            $this->fail('Disabled stub must throw DomainException.');
        } catch (DomainException) {
            // expected
        }

        $refund = $disabled->requestRefund($order, 50000, 'test');
        $this->assertFalse($refund['accepted']);
        $this->assertSame('disabled_dual_control_required', $refund['status']);

        Http::assertNothingSent();
    }

    public function test_webhook_processor_verifies_signature_amounts_duplicates_and_out_of_order(): void
    {
        $secret = 'synthetic-midtrans-server-key-not-real';
        $adapter = new MidtransSnapStubAdapter($secret, true);
        $processor = new PaymentWebhookProcessor();

        $user = User::factory()->create();
        $plan = Plan::query()->where('code', 'premium')->firstOrFail();

        $order = PaymentOrder::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'provider' => 'midtrans_snap',
            'merchant_order_id' => 'PHARM-SYNTH-100',
            'amount_minor' => 50000,
            'currency' => 'IDR',
            'status' => PaymentOrder::STATUS_PENDING,
            'is_sandbox' => true,
            'is_synthetic' => true,
            'idempotency_key' => 'idem-order-100',
        ]);

        // 1. Forged signature rejected.
        $forged = [
            'order_id' => 'PHARM-SYNTH-100',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'bad-signature',
        ];
        $this->assertSame('rejected_signature', $processor->handle($adapter, [], json_encode($forged), $forged)['status']);

        // 2. Amount mismatch rejected even with valid signature.
        $mismatchSig = hash('sha512', 'PHARM-SYNTH-100' . '200' . '49000.00' . $secret);
        $mismatch = [
            'order_id' => 'PHARM-SYNTH-100',
            'status_code' => '200',
            'gross_amount' => '49000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-mismatch',
            'signature_key' => $mismatchSig,
        ];
        $this->assertSame('rejected_mismatch', $processor->handle($adapter, [], json_encode($mismatch), $mismatch)['status']);

        // 3. Valid settlement processed & writes outbox event.
        $okSig = hash('sha512', 'PHARM-SYNTH-100' . '200' . '50000.00' . $secret);
        $ok = [
            'order_id' => 'PHARM-SYNTH-100',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'tx-valid-100',
            'signature_key' => $okSig,
        ];
        $this->assertSame('processed', $processor->handle($adapter, [], json_encode($ok), $ok)['status']);
        $this->assertSame(PaymentOrder::STATUS_PAID, $order->refresh()->status);
        $this->assertNotNull($order->settled_at);
        $this->assertTrue(OutboxEvent::query()->where('aggregate_id', $order->public_id)->where('event_type', 'billing.payment_order.paid')->exists());

        // 4. Duplicate event ignored idempotently.
        $this->assertSame('ignored_duplicate', $processor->handle($adapter, [], json_encode($ok), $ok)['status']);

        // 5. Out-of-order regression (pending arriving after paid) ignored.
        $lateSig = hash('sha512', 'PHARM-SYNTH-100' . '201' . '50000.00' . $secret);
        $late = [
            'order_id' => 'PHARM-SYNTH-100',
            'status_code' => '201',
            'gross_amount' => '50000.00',
            'transaction_status' => 'pending',
            'transaction_id' => 'tx-valid-100',
            'signature_key' => $lateSig,
        ];
        $lateRes = $processor->handle($adapter, [], json_encode($late), $late);
        $this->assertSame('ignored_duplicate', $lateRes['status']);
        $this->assertSame('out_of_order_event', $lateRes['error_code']);
        $this->assertSame(PaymentOrder::STATUS_PAID, $order->refresh()->status);

        $this->assertGreaterThanOrEqual(4, WebhookEvent::query()->where('merchant_order_id', 'PHARM-SYNTH-100')->count());
        Http::assertNothingSent();
    }
}
