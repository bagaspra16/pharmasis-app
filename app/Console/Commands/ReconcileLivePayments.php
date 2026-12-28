<?php

namespace App\Console\Commands;

use App\Models\Billing\PaymentOrder;
use App\Services\Billing\Gateways\MidtransSnapLiveAdapter;
use App\Services\Billing\LivePaymentService;
use Illuminate\Console\Command;

/** Bounded reconciliation of pending or deferred paid orders, no new transactions. */
final class ReconcileLivePayments extends Command
{
    protected $signature='pharmasis:reconcile-live-payments {--limit=50}';
    protected $description='Verify existing live Midtrans orders and reconcile missing credits without creating payments.';

    public function handle(MidtransSnapLiveAdapter $gateway, LivePaymentService $payments): int
    {
        if (!$gateway->isLiveConfigured()) return self::SUCCESS;
        $limit=max(1,min(100,(int)$this->option('limit')));
        $orders=LivePaymentService::orders()->where(fn($q)=>$q
            ->whereIn('status',[PaymentOrder::STATUS_DRAFT,PaymentOrder::STATUS_PENDING])
            ->orWhere(fn($q)=>$q->where('status',PaymentOrder::STATUS_PAID)->whereNull('activated_at')
                ->where(fn($q)=>$q->whereNull('review_reason')->orWhere('review_reason','reservation_pending'))))
            ->where(fn($q)=>$q->whereNull('last_status_checked_at')->orWhere('last_status_checked_at','<',now()->subMinutes(2)))
            ->orderByRaw('last_status_checked_at NULLS FIRST')->orderBy('id')->limit($limit)->get();
        $failed=0; $checked=0;
        foreach ($orders as $order) {
            try { $payments->refresh($order); $checked++; }
            catch(\Throwable) { $failed++; LivePaymentService::orders()->whereKey($order->id)->update(['last_status_checked_at'=>now()]); } // no raw provider data in logs
        }
        $this->info("Verified orders: {$checked}; unresolved checks: {$failed}.");
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
