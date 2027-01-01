<?php

namespace App\Services\Billing;

use App\Models\Billing\CreditAccount;
use App\Models\Billing\CreditLedgerEntry;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\Billing\UsageEvent;
use App\Models\Billing\WebhookEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Read-only billing projections for own-account and Super Admin aggregate dashboards.
 * Strictly zero health content, zero prompts, zero fabricated revenue or pricing.
 */
class BillingOverviewService
{
    public function __construct(
        private PlanCatalogService $catalog,
        private CreditLedgerService $ledger,
        private EntitlementService $entitlements,
    ) {}

    public function userSummary(User $user): array
    {
        $account = $this->ledger->ensureCurrentPeriod($user);
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('status', Subscription::CURRENT_STATUSES)
            ->with('plan')
            ->latest('id')
            ->first();

        $plan = $this->entitlements->resolveEffectivePlan($user) ?? $this->catalog->getDefaultPlan();
        $allowance = (int) $plan->monthly_credit_allowance;
        $carryover=0;
        if($subscription && !$subscription->is_synthetic && in_array($plan->code,['plus','plus_max'],true) && $subscription->external_reference){
            $carryover=(int)(CreditLedgerEntry::query()->where('user_id',$user->id)->where('subscription_id',$subscription->id)->where('operation_key','live-payment:'.$subscription->external_reference)->where('entry_type',CreditLedgerEntry::TYPE_GRANT)->first()?->metadata['free_carryover_units']??0);
        } elseif($subscription && $subscription->is_synthetic && str_starts_with($plan->code,'sandbox_') && $subscription->external_reference){
            $carryover=CreditLedgerEntry::query()->where('user_id',$user->id)->where('subscription_id',$subscription->id)
                ->where('operation_key','sandbox-payment:'.$subscription->external_reference)
                ->get()->sum(fn($entry)=>(int)($entry->metadata['free_carryover_units']??0));
        }
        $carryover=max(0,min(5,(int)$carryover));
        $previewPlans = collect($this->catalog->getPreviewPlans())->map(fn (Plan $p) => [
            'code' => $p->code,
            'version' => $p->version,
            'name_key' => $p->name_key,
            'monthly_credit_allowance' => $p->monthly_credit_allowance,
            'is_preview' => $p->is_preview,
            'is_purchasable' => $p->is_purchasable,
            'currency' => $p->currency,
            'price_minor' => $p->price_minor,
            'current' => $p->code === $plan->code,
        ])->values()->all();

        // Production preview is a presentation of the authoritative live catalog, never a Sandbox entitlement.
        if (app()->environment('production') && !app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout()) {
            $previewPlans = array_values(array_filter($previewPlans,fn($item)=>$item['code']==='free'));
            foreach (config('pharmasis_billing.live_packages',[]) as $code=>$package) {
                $previewPlans[]=['code'=>$code,'version'=>1,'name_key'=>'billing.plan_'.$code,
                    'monthly_credit_allowance'=>$package['credits'],'is_preview'=>true,'is_purchasable'=>false,
                    'currency'=>$package['currency'],'price_minor'=>$package['amount_minor'],'current'=>$plan->code===$code];
            }
        }

        $recentLedger = CreditLedgerEntry::query()
            ->where('user_id', $user->id)
            ->select(['public_id', 'entry_type', 'status', 'feature_key', 'units', 'available_delta', 'reserved_delta', 'balance_after_available', 'created_at'])
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn (CreditLedgerEntry $e) => [
                'id' => $e->public_id,
                'entry_type' => $e->entry_type,
                'status' => $e->status,
                'feature_key' => $e->feature_key,
                'units' => $e->units,
                'available_delta' => $e->available_delta,
                'reserved_delta' => $e->reserved_delta,
                'balance_after' => $e->balance_after_available,
                'at' => $e->created_at?->toIso8601String(),
            ])->values()->all();

        $recentUsage = $this->usageQuery()
            ->where('user_id', $user->id)
            ->select(['public_id', 'feature_key', 'units', 'outcome', 'enforcement_mode', 'input_tokens', 'output_tokens', 'total_tokens', 'occurred_at'])
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn (UsageEvent $u) => [
                'id' => $u->public_id,
                'feature_key' => $u->feature_key,
                'units' => $u->units,
                'outcome' => $u->outcome,
                'mode' => $u->enforcement_mode,
                'total_tokens' => $u->total_tokens,
                'at' => $u->occurred_at?->toIso8601String(),
            ])->values()->all();

        return [
            'mode' => app(UsageGuardService::class)->modeForUser($user),
            'purchases_enabled' => app()->environment('production') ? app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout() : (bool) config('pharmasis_billing.purchases_enabled', false),
            'plan' => [
                'code' => $plan->code,
                'version' => $plan->version,
                'name_key' => $plan->name_key,
                'is_preview' => $plan->is_preview,
                'is_internal' => $plan->is_internal,
                'is_purchasable' => $plan->is_purchasable,
                'monthly_credit_allowance' => $allowance,
                'status' => $subscription?->status ?? Subscription::STATUS_FREE,
            ],
            'credits' => [
                'available' => (int) $account->available_units,
                'reserved' => (int) $account->reserved_units,
                'lifetime_granted' => (int) $account->lifetime_granted_units,
                'lifetime_consumed' => (int) $account->lifetime_consumed_units,
                'allowance' => $allowance,
                'free_carryover' => $carryover,
                'period_capacity' => $allowance + $carryover,
                'period_start' => $account->period_start?->toIso8601String(),
                'period_end' => $account->period_end?->toIso8601String(),
            ],
            'feature_access'=>collect(config('pharmasis_billing.features',[]))->filter(fn($def)=>empty($def['requires_super_admin'])||$user->isSuperAdmin())->map(function($def,$key)use($user){$decision=$this->entitlements->evaluate($user,$key);return ['key'=>$key,'label_key'=>$def['label_key'],'allowed'=>$decision['allowed'],'essential_free'=>$decision['essential_free'],'chargeable'=>$decision['chargeable'],'credit_cost'=>$decision['credit_cost'],'reason'=>$decision['reason']];})->values()->all(),
            'preview_plans' => $previewPlans,
            'ledger' => $recentLedger,
            'usage' => $recentUsage,
            'usage_daily' => $this->dailyUsage($user->id),
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Strictly aggregate operational billing metrics for active Super Admins.
     * Never returns individual user IDs, emails, prompts, health data, or fabricated amounts.
     */
    public function adminAggregates(): array
    {
        $this->catalog->ensureSynced();

        $planRows = DB::table('billing.subscriptions as s')
            ->join('billing.plans as p', 'p.id', '=', 's.plan_id')
            ->when(app()->environment('production'),fn($q)=>$q->where('s.is_synthetic',false)->where('p.code','not like','sandbox_%'))
            ->selectRaw('p.code, s.status, COUNT(*) AS total')
            ->groupBy('p.code', 's.status')
            ->get();

        $subscriptionsByStatus = [];
        $subscriptionsByPlan = [];
        foreach ($planRows as $row) {
            $subscriptionsByStatus[$row->status] = ($subscriptionsByStatus[$row->status] ?? 0) + (int) $row->total;
            $subscriptionsByPlan[$row->code] = ($subscriptionsByPlan[$row->code] ?? 0) + (int) $row->total;
        }

        $creditTotals = CreditAccount::query()
            ->selectRaw('COUNT(*) AS accounts, COALESCE(SUM(available_units), 0) AS available, COALESCE(SUM(reserved_units), 0) AS reserved, COALESCE(SUM(lifetime_granted_units), 0) AS granted, COALESCE(SUM(lifetime_consumed_units), 0) AS consumed')
            ->first();

        $ledgerByType = CreditLedgerEntry::query()
            ->selectRaw('entry_type, COUNT(*) AS entries, COALESCE(SUM(units), 0) AS total_units')
            ->groupBy('entry_type')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->entry_type => ['entries' => (int) $r->entries, 'units' => (int) $r->total_units]])
            ->all();

        // Admin reports use Indonesia's WIB calendar days (UTC storage), including the current day.
        $reportingToday = now('Asia/Jakarta')->startOfDay();
        $usageStart = $reportingToday->copy()->subDays(6);
        $usageEnd = $reportingToday->copy()->addDay();
        $usageWindow = fn () => $this->usageQuery()
            ->where('occurred_at', '>=', $usageStart->copy()->utc())
            ->where('occurred_at', '<', $usageEnd->copy()->utc());
        $usageByFeature = $usageWindow()
            ->selectRaw("feature_key, COUNT(*) AS events, COALESCE(SUM(units), 0) AS units, SUM(total_tokens) AS tokens,
                COUNT(*) FILTER (WHERE total_tokens IS NOT NULL) AS token_measured_events,
                COUNT(*) FILTER (WHERE outcome = 'completed') AS completed_events,
                COUNT(*) FILTER (WHERE outcome IN ('released','failed')) AS released_failed_events,
                COUNT(*) FILTER (WHERE outcome IN ('allowed','shadow_recorded','bypassed_admin')) AS noncharged_events")
            ->groupBy('feature_key')
            ->orderByDesc('events')
            ->get()
            ->map(fn ($r) => [
                'feature_key' => $r->feature_key,
                'events' => (int) $r->events,
                'units' => (int) $r->units,
                'tokens' => $r->tokens===null?null:(int)$r->tokens,
                'token_measured_events' => (int)$r->token_measured_events,
                'completed_events' => (int)$r->completed_events,
                'released_failed_events' => (int)$r->released_failed_events,
                'noncharged_events' => (int)$r->noncharged_events,
            ])->values()->all();

        $usageByOutcome = $usageWindow()
            ->selectRaw('outcome, COUNT(*) AS total')
            ->groupBy('outcome')
            ->pluck('total', 'outcome')
            ->map(fn ($v) => (int) $v)
            ->all();

        $costAgg = $usageWindow()
            ->whereNotNull('estimated_cost_minor')
            ->selectRaw('cost_currency, COUNT(*) AS priced_events, COALESCE(SUM(estimated_cost_minor), 0) AS total_minor')
            ->groupBy('cost_currency')
            ->get()
            ->map(fn ($r) => [
                'currency' => $r->cost_currency,
                'events' => (int) $r->priced_events,
                'total_minor' => (int) $r->total_minor,
            ])->values()->all();

        $ordersByStatus = PaymentOrder::query()
            ->where('is_sandbox',false)->where('is_synthetic',false)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($v) => (int) $v)
            ->all();

        $webhooksByStatus = WebhookEvent::query()
            ->selectRaw('processing_status, COUNT(*) AS total')
            ->groupBy('processing_status')
            ->pluck('total', 'processing_status')
            ->map(fn ($v) => (int) $v)
            ->all();

        $ledgerTotals=DB::table('billing.credit_ledger_entries')->selectRaw('credit_account_id, SUM(available_delta) AS available, SUM(reserved_delta) AS reserved')->groupBy('credit_account_id');
        $discrepancies=DB::table('billing.credit_accounts as a')->leftJoinSub($ledgerTotals,'l',fn($join)=>$join->on('a.id','=','l.credit_account_id'))->whereRaw('a.available_units <> COALESCE(l.available,0) OR a.reserved_units <> COALESCE(l.reserved,0)')->count();
        $drafts=Plan::query()->when(app()->environment('production'),fn($q)=>$q->where('code','not like','sandbox_%'))->where('is_active',false)->where('is_internal',false)->orderByDesc('id')->limit(10)->get(['code','version','currency','price_minor','monthly_credit_allowance','created_at'])->map(fn($p)=>['code'=>$p->code,'version'=>$p->version,'currency'=>$p->currency,'price_minor'=>$p->price_minor,'allowance'=>$p->monthly_credit_allowance,'created_at'=>$p->created_at?->toIso8601String()])->all();
        $planMatrix=Plan::query()->where('is_active',true)->where('is_internal',false)->with('entitlements')->orderBy('code')->get()->map(fn($p)=>['code'=>$p->code,'version'=>$p->version,'allowance'=>$p->monthly_credit_allowance,'features'=>$p->entitlements->map(fn($e)=>['key'=>$e->feature_key,'enabled'=>$e->is_enabled,'cost'=>$e->credit_cost,'essential'=>$e->is_essential_free])->all()])->all();

        return [
            'mode' => \App\Services\Billing\SalesControlService::meteringEnabled()
                ? 'enforced'
                : ((bool) config('pharmasis_billing.shadow_mode_enabled', true) ? 'shadow' : 'off'),
            'purchases_enabled' => app()->environment('production') ? app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout() : (bool) config('pharmasis_billing.purchases_enabled', false),
            'payment_mode' => (string) config('pharmasis_billing.payment.mode', 'stub'),
            'payment_provider' => (string) config('pharmasis_billing.payment.default_provider', 'midtrans_snap'),
            'subscriptions' => [
                'total' => array_sum($subscriptionsByStatus),
                'by_status' => $subscriptionsByStatus,
                'by_plan' => $subscriptionsByPlan,
            ],
            'credits' => [
                'accounts' => (int) ($creditTotals->accounts ?? 0),
                'available' => (int) ($creditTotals->available ?? 0),
                'reserved' => (int) ($creditTotals->reserved ?? 0),
                'lifetime_granted' => (int) ($creditTotals->granted ?? 0),
                'lifetime_consumed' => (int) ($creditTotals->consumed ?? 0),
            ],
            'ledger_by_type' => $ledgerByType,
            'reconciliation'=>['discrepancies'=>(int)$discrepancies,'checked_at'=>now()->toIso8601String()],
            'drafts'=>$drafts,'plan_matrix'=>$planMatrix,
            'service_health'=>['database'=>'available','enforcement'=>\App\Services\Billing\SalesControlService::meteringEnabled(),'purchases'=> app()->environment('production') ? app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout() : (bool)config('pharmasis_billing.purchases_enabled',false)],
            'guest_usage' => app(GuestUsageAnalytics::class)->summary(),
            'usage_7d' => [
                'period_start' => $usageStart->toDateString(),
                'period_end' => $reportingToday->toDateString(),
                'period_label' => $usageStart->locale(app()->getLocale())->translatedFormat('d M Y').' / '.$reportingToday->locale(app()->getLocale())->translatedFormat('d M Y').' (WIB)',
                'by_feature' => $usageByFeature,
                'by_outcome' => $usageByOutcome,
                'total_events' => array_sum($usageByOutcome),
                'daily' => $this->dailyUsage(null, 'Asia/Jakarta'),
            ],
            'estimated_cost' => $costAgg,
            'payment_orders' => $ordersByStatus,
            'webhook_events' => $webhooksByStatus,
            'updated_at' => now()->toIso8601String(),
        ];
    }
    /** Keep synthetic usage out of all production-facing projections. */
    private function usageQuery()
    {
        return UsageEvent::query()->when(app()->environment('production'),fn($q)=>$q->where('is_synthetic',false));
    }
    /** Seven calendar days, including zero-event days. No content or identity in the projection. */
    private function dailyUsage(?int $userId = null, string $timezone = 'UTC'): array
    {
        $start = now($timezone)->startOfDay()->subDays(6);
        $query = $this->usageQuery()->where('occurred_at', '>=', $start->copy()->utc())
            ->where('occurred_at', '<', $start->copy()->addDays(7)->utc());
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        $counts = $query->selectRaw("DATE((occurred_at AT TIME ZONE 'UTC') AT TIME ZONE ?) AS usage_date, COUNT(*) AS total", [$timezone])
            ->groupByRaw('1')->pluck('total', 'usage_date');
        return collect(range(0, 6))->map(function ($offset) use ($start, $counts) {
            $day = $start->copy()->addDays($offset);
            return ['date' => $day->toDateString(), 'label' => $day->locale(app()->getLocale())->translatedFormat('d M'), 'count' => (int) $counts->get($day->toDateString(), 0)];
        })->all();
    }
}
