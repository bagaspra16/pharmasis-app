<?php

namespace App\Services\Billing\Gateways;

use App\Models\Billing\PaymentOrder;
use Carbon\CarbonInterface;

/**
 * Provider-independent payment gateway contract (Stage 2B / Phase 3 design).
 *
 * Primary target: Midtrans Snap hosted checkout (IDR: QRIS, VA, e-wallet, cards
 * subject to merchant onboarding & acquirer approval).
 * Future adapters: Xendit (subscriptions), PayPal (international).
 *
 * Implementations must NEVER receive medical content, prompts, PAN, or CVV.
 */
interface PaymentGatewayInterface
{
    public function providerCode(): string;

    public function isLiveConfigured(): bool;

    /**
     * Prepare a hosted checkout session for an internal PaymentOrder.
     * Must return non-sensitive checkout metadata only (never server keys).
     *
     * @return array{mode: string, provider: string, merchant_order_id: string, redirect_url: ?string, snap_token: ?string, expires_at: ?string}
     */
    public function createCheckout(PaymentOrder $order, array $context = []): array;

    /**
     * Verify webhook authenticity and normalize status metadata.
     *
     * @return array{valid: bool, event_id: ?string, merchant_order_id: ?string, provider_transaction_id: ?string, status: ?string, amount_minor: ?int, currency: ?string, error_code: ?string}
     */
    public function verifyWebhook(array $headers, string $rawBody, array $payload): array;

    /**
     * Query authoritative transaction status directly from the provider.
     *
     * @return array{mode: string, provider: string, merchant_order_id: string, status: string, amount_minor: ?int, currency: ?string}
     */
    public function queryStatus(PaymentOrder $order): array;

    /**
     * Request a refund for a settled order (requires dual-control governance before enabling).
     *
     * @return array{mode: string, accepted: bool, status: string, provider_refund_id: ?string}
     */
    public function requestRefund(PaymentOrder $order, int $amountMinor, string $reason): array;

    /**
     * Reconcile settled transactions in a closed time window.
     *
     * @return array{mode: string, provider: string, from: string, to: string, matched: int, discrepancies: array<int, array<string, mixed>>}
     */
    public function reconcile(CarbonInterface $from, CarbonInterface $to): array;
}
