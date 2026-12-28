<?php

namespace App\Services\Billing\Gateways;

use App\Models\Billing\PaymentOrder;
use Carbon\CarbonInterface;
use DomainException;

/**
 * OFFLINE STUB / DESIGN ADAPTER for Midtrans Snap (Stage 2B / Phase 3).
 *
 * - Performs ZERO outbound HTTP requests and NEVER triggers real transactions.
 * - Fails closed when unconfigured or when live mode is disabled.
 * - Implements Midtrans HTTPS notification SHA-512 signature check:
 *   SHA512(order_id + status_code + gross_amount + server_key)
 *   per https://docs.midtrans.com/docs/https-notification-webhooks
 *
 * Planning fee reference ONLY (confirm contract/category/tax before launch; do NOT quote to users):
 * - QRIS: 0.7% | VA: Rp4,000 | Card: 2.9% + Rp2,000 (source: https://midtrans.com/id/biaya)
 */
class MidtransSnapStubAdapter implements PaymentGatewayInterface
{
    public const PROVIDER_CODE = 'midtrans_snap';

    public function __construct(
        private ?string $serverKeyOverride = null,
        private ?bool $stubEnabledOverride = null,
    ) {}

    public function providerCode(): string
    {
        return self::PROVIDER_CODE;
    }

    public function isLiveConfigured(): bool
    {
        // Live transactions are intentionally disabled in Stage 2A.
        return false;
    }

    public function createCheckout(PaymentOrder $order, array $context = []): array
    {
        if (! $this->isStubEnabled()) {
            throw new DomainException('Midtrans Snap checkout is disabled in Stage 2A.');
        }

        if ($order->currency !== 'IDR' || $order->amount_minor <= 0) {
            throw new DomainException('Midtrans Snap requires a positive integer IDR amount_minor.');
        }

        return [
            'mode' => 'stub',
            'provider' => self::PROVIDER_CODE,
            'merchant_order_id' => $order->merchant_order_id,
            'redirect_url' => null,
            'snap_token' => 'STUB-SNAP-' . substr(hash('sha256', $order->merchant_order_id), 0, 24),
            'expires_at' => $order->expires_at?->toIso8601String(),
        ];
    }

    public function verifyWebhook(array $headers, string $rawBody, array $payload): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return $this->invalidResult('gateway_unconfigured');
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return $this->invalidResult('missing_signature_fields');
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (! hash_equals($expected, $signature)) {
            return $this->invalidResult('invalid_signature', $orderId);
        }

        // Convert Midtrans gross_amount string (e.g. "50000" or "50000.00") to integer minor units safely.
        $amountMinor = $this->parseWholeIdrAmount($grossAmount);
        if ($amountMinor === null) {
            return $this->invalidResult('invalid_amount_format', $orderId);
        }

        $normalizedStatus = $this->mapStatus($transactionStatus, $fraudStatus);
        $txId = isset($payload['transaction_id']) ? substr((string) $payload['transaction_id'], 0, 128) : null;
        $eventId = substr(hash('sha256', ($txId ?? $orderId) . '|' . $transactionStatus . '|' . $statusCode . '|' . $grossAmount), 0, 64);

        return [
            'valid' => true,
            'event_id' => $eventId,
            'merchant_order_id' => $orderId,
            'provider_transaction_id' => $txId,
            'status' => $normalizedStatus,
            'amount_minor' => $amountMinor,
            'currency' => strtoupper((string) ($payload['currency'] ?? 'IDR')),
            'error_code' => null,
        ];
    }

    public function queryStatus(PaymentOrder $order): array
    {
        return [
            'mode' => 'stub',
            'provider' => self::PROVIDER_CODE,
            'merchant_order_id' => $order->merchant_order_id,
            'status' => $order->status,
            'amount_minor' => $order->amount_minor,
            'currency' => $order->currency,
        ];
    }

    public function requestRefund(PaymentOrder $order, int $amountMinor, string $reason): array
    {
        // Refunds require dual-control approval and live merchant onboarding.
        return [
            'mode' => 'stub',
            'accepted' => false,
            'status' => 'disabled_dual_control_required',
            'provider_refund_id' => null,
        ];
    }

    public function reconcile(CarbonInterface $from, CarbonInterface $to): array
    {
        return [
            'mode' => 'stub',
            'provider' => self::PROVIDER_CODE,
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'matched' => 0,
            'discrepancies' => [],
        ];
    }

    private function isStubEnabled(): bool
    {
        if ($this->stubEnabledOverride !== null) {
            return $this->stubEnabledOverride;
        }

        return (string) config('pharmasis_billing.payment.mode', 'stub') === 'stub'
            && (bool) config('pharmasis_billing.payment.midtrans.enabled', false);
    }

    private function serverKey(): string
    {
        if ($this->serverKeyOverride !== null) {
            return $this->serverKeyOverride;
        }

        return (string) config('pharmasis_billing.payment.midtrans.server_key', '');
    }

    private function parseWholeIdrAmount(string $grossAmount): ?int
    {
        $trimmed = trim($grossAmount);
        if (! preg_match('/^(\d+)(?:\.00?)?$/', $trimmed, $m)) {
            return null;
        }

        return (int) $m[1];
    }

    private function mapStatus(string $txStatus, string $fraudStatus): string
    {
        return match ($txStatus) {
            'capture' => $fraudStatus === 'accept' ? PaymentOrder::STATUS_PAID : PaymentOrder::STATUS_PENDING,
            'settlement' => PaymentOrder::STATUS_PAID,
            'pending' => PaymentOrder::STATUS_PENDING,
            'deny', 'failure' => PaymentOrder::STATUS_FAILED,
            'expire' => PaymentOrder::STATUS_EXPIRED,
            'cancel' => PaymentOrder::STATUS_CANCELED,
            'refund', 'partial_refund' => PaymentOrder::STATUS_REFUNDED,
            'chargeback', 'partial_chargeback' => PaymentOrder::STATUS_CHARGEBACK,
            default => PaymentOrder::STATUS_PENDING,
        };
    }

    private function invalidResult(string $errorCode, ?string $orderId = null): array
    {
        return [
            'valid' => false,
            'event_id' => null,
            'merchant_order_id' => $orderId,
            'provider_transaction_id' => null,
            'status' => null,
            'amount_minor' => null,
            'currency' => null,
            'error_code' => $errorCode,
        ];
    }
}
