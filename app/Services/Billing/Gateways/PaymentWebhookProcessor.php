<?php

namespace App\Services\Billing\Gateways;

use App\Models\Billing\OutboxEvent;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\WebhookEvent;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent, transactional webhook processor design (Stage 2B / Phase 3).
 *
 * Security invariants:
 * - Verifies cryptographic signature via the PaymentGatewayInterface.
 * - Deduplicates via UNIQUE(provider, event_id).
 * - Rejects amount_minor and currency mismatches against the internal PaymentOrder.
 * - Rejects out-of-order state regressions (e.g., pending arriving after paid).
 * - Writes non-sensitive event metadata into billing.outbox_events for async processing.
 * - NEVER stores raw PAN/CVV, credentials, or medical data.
 */
class PaymentWebhookProcessor
{
    private const TRANSITION_RANK = [
        PaymentOrder::STATUS_DRAFT => 0,
        PaymentOrder::STATUS_PENDING => 1,
        PaymentOrder::STATUS_FAILED => 2,
        PaymentOrder::STATUS_EXPIRED => 2,
        PaymentOrder::STATUS_CANCELED => 2,
        PaymentOrder::STATUS_PAID => 3,
        PaymentOrder::STATUS_REFUND_PENDING => 4,
        PaymentOrder::STATUS_REFUNDED => 5,
        PaymentOrder::STATUS_CHARGEBACK => 5,
    ];

    public function handle(PaymentGatewayInterface $gateway, array $headers, string $rawBody, array $payload): array
    {
        $verified = $gateway->verifyWebhook($headers, $rawBody, $payload);
        $provider = $gateway->providerCode();
        $payloadHash = hash('sha256', $rawBody);

        if (! $verified['valid']) {
            $eventId = 'rej:' . substr($payloadHash, 0, 48);
            WebhookEvent::query()->firstOrCreate(
                ['provider' => $provider, 'event_id' => $eventId],
                [
                    'merchant_order_id' => $verified['merchant_order_id'],
                    'signature_valid' => false,
                    'processing_status' => 'rejected_signature',
                    'payload_sha256' => $payloadHash,
                    'error_code' => $verified['error_code'],
                    'received_at' => now(),
                ]
            );

            return ['status' => 'rejected_signature', 'error_code' => $verified['error_code']];
        }

        return DB::transaction(function () use ($provider, $verified, $payloadHash): array {
            $existing = WebhookEvent::query()
                ->where('provider', $provider)
                ->where('event_id', $verified['event_id'])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return ['status' => 'ignored_duplicate', 'event_id' => $verified['event_id']];
            }

            $event = WebhookEvent::query()->create([
                'provider' => $provider,
                'event_id' => $verified['event_id'],
                'merchant_order_id' => $verified['merchant_order_id'],
                'signature_valid' => true,
                'processing_status' => 'verified',
                'payload_sha256' => $payloadHash,
                'received_at' => now(),
            ]);

            $order = PaymentOrder::query()
                ->where('merchant_order_id', $verified['merchant_order_id'])
                ->where('provider', $provider)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                $event->processing_status = 'rejected_mismatch';
                $event->error_code = 'order_not_found';
                $event->processed_at = now();
                $event->save();

                return ['status' => 'rejected_mismatch', 'error_code' => 'order_not_found'];
            }

            if ((int) $order->amount_minor !== (int) $verified['amount_minor'] || strtoupper($order->currency) !== strtoupper((string) $verified['currency'])) {
                $event->processing_status = 'rejected_mismatch';
                $event->error_code = 'amount_or_currency_mismatch';
                $event->processed_at = now();
                $event->save();

                return ['status' => 'rejected_mismatch', 'error_code' => 'amount_or_currency_mismatch'];
            }

            $currentRank = self::TRANSITION_RANK[$order->status] ?? 0;
            $nextRank = self::TRANSITION_RANK[$verified['status']] ?? 0;

            if ($nextRank < $currentRank) {
                $event->processing_status = 'ignored_duplicate';
                $event->error_code = 'out_of_order_event';
                $event->processed_at = now();
                $event->save();

                return ['status' => 'ignored_duplicate', 'error_code' => 'out_of_order_event'];
            }

            $previousStatus = $order->status;
            $order->status = $verified['status'];
            if (! empty($verified['provider_transaction_id']) && empty($order->provider_transaction_id)) {
                $order->provider_transaction_id = $verified['provider_transaction_id'];
            }
            if ($order->status === PaymentOrder::STATUS_PAID && $order->settled_at === null) {
                $order->settled_at = now();
            }
            $order->save();

            OutboxEvent::query()->create([
                'event_type' => 'billing.payment_order.' . $order->status,
                'aggregate_type' => 'payment_order',
                'aggregate_id' => $order->public_id,
                'payload' => [
                    'provider' => $provider,
                    'merchant_order_id' => $order->merchant_order_id,
                    'previous_status' => $previousStatus,
                    'status' => $order->status,
                    'amount_minor' => $order->amount_minor,
                    'currency' => $order->currency,
                ],
                'status' => 'pending',
            ]);

            $event->processing_status = 'processed';
            $event->processed_at = now();
            $event->save();

            return ['status' => 'processed', 'order_status' => $order->status, 'event_id' => $verified['event_id']];
        });
    }
}
