<?php

namespace App\Services\Billing;

use App\Models\Billing\Plan;
use App\Models\Billing\PlanEntitlement;
use Illuminate\Support\Facades\DB;

/**
 * Server-only versioned plan catalog synchronized from config/pharmasis_billing.php.
 * Never accepts client-provided plan prices, allowances, or purchase flags.
 */
class PlanCatalogService
{
    public function syncFromConfig(): void
    {
        $plans = config('pharmasis_billing.plans', []);
        $features = config('pharmasis_billing.features', []);
        $live = app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class);
        // Real packages have their own immutable v1 prices; Sandbox and legacy
        // preview tiers cannot become an entitlement in a production purchase.
        if ($live->isLiveConfigured()) {
            foreach (config('pharmasis_billing.live_packages', []) as $code=>$package) {
                $plans[] = ['code'=>$code,'version'=>1,'name_key'=>'billing.plan_'.$code,
                    'currency'=>$package['currency'],'billing_interval'=>'monthly','price_minor'=>$package['amount_minor'],
                    'monthly_credit_allowance'=>$package['credits'],'is_preview'=>false,'is_purchasable'=>$live->canStartCheckout(),
                    'is_internal'=>false,'is_active'=>true,'fair_use_rpm'=>40,'metadata'=>['live_catalog'=>true]];
            }
        }

        DB::transaction(function () use ($plans, $features): void {
            foreach ($plans as $planDef) {
                $plan = Plan::query()->updateOrCreate(
                    [
                        'code' => (string) $planDef['code'],
                        'version' => (int) ($planDef['version'] ?? 1),
                    ],
                    [
                        'name_key' => (string) $planDef['name_key'],
                        'currency' => strtoupper((string) ($planDef['currency'] ?? 'IDR')),
                        'billing_interval' => (string) ($planDef['billing_interval'] ?? 'monthly'),
                        'price_minor' => $planDef['price_minor'] ?? null,
                        'is_preview' => (bool) ($planDef['is_preview'] ?? true),
                        // Paid plans stay non-purchasable until purchases_enabled is approved.
                        'is_purchasable' => (app()->environment('production') ? app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout() : (bool) config('pharmasis_billing.purchases_enabled', false))
                            && (bool) ($planDef['is_purchasable'] ?? false)
                            && ! (bool) ($planDef['is_internal'] ?? false),
                        'is_internal' => (bool) ($planDef['is_internal'] ?? false),
                        'is_active' => (bool) ($planDef['is_active'] ?? true),
                        'monthly_credit_allowance' => max(0, (int) ($planDef['monthly_credit_allowance'] ?? 0)),
                        'fair_use_rpm' => isset($planDef['fair_use_rpm']) ? max(1, (int) $planDef['fair_use_rpm']) : null,
                        'metadata' => $planDef['metadata'] ?? null,
                    ]
                );

                foreach ($features as $featureKey => $featureDef) {
                    $essential = (bool) ($featureDef['essential_unpaywalled'] ?? false);
                    $entitlementCode = in_array($plan->code,['plus','plus_max'],true) ? 'premium' : $plan->code;
                    $enabledByPlan = $essential || (bool) ($featureDef['plans'][$entitlementCode] ?? false);

                    PlanEntitlement::query()->updateOrCreate(
                        [
                            'plan_id' => $plan->id,
                            'feature_key' => (string) $featureKey,
                        ],
                        [
                            'is_enabled' => $enabledByPlan,
                            'credit_cost' => $essential ? 0 : max(0, (int) ($featureDef['credit_cost'] ?? 0)),
                            'is_essential_free' => $essential,
                            'period_limit' => isset($featureDef['period_limit']) ? max(0, (int) $featureDef['period_limit']) : null,
                        ]
                    );
                }
            }
        });
    }

    public function getDefaultPlan(): Plan
    {
        $code = (string) config('pharmasis_billing.default_plan_code', 'free');
        $plan = $this->findLatestByCode($code);
        if ($plan !== null) {
            return $plan;
        }

        $this->syncFromConfig();

        return $this->findLatestByCode($code)
            ?? throw new \RuntimeException("Default billing plan '{$code}' is not available.");
    }

    public function getAdminInternalPlan(): Plan
    {
        $plan = $this->findLatestByCode('admin_internal');
        if ($plan !== null) {
            return $plan;
        }

        $this->syncFromConfig();

        return $this->findLatestByCode('admin_internal')
            ?? throw new \RuntimeException('Internal admin billing plan is not available.');
    }

    public function getPreviewPlans(): array
    {
        $this->ensureSynced();

        return Plan::query()
            ->where('is_internal', false)
            ->where('is_active', true)
            ->when(app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->isLiveConfigured(),fn($q)=>$q->where('code','!=','premium'),fn($q)=>$q->whereNotIn('code',['plus','plus_max']))
            ->with('entitlements')
            ->orderBy('monthly_credit_allowance')
            ->get()
            ->all();
    }

    public function findLatestByCode(string $code): ?Plan
    {
        return Plan::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->first();
    }

    public function featureDefinition(string $featureKey): ?array
    {
        $def = config("pharmasis_billing.features.{$featureKey}");

        return is_array($def) ? $def : null;
    }

    public function allowlistedFeatureKeys(): array
    {
        return array_keys(config('pharmasis_billing.features', []));
    }

    public function ensureSynced(): void
    {
        $live=app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class);
        $missingLive=$live->isLiveConfigured() && Plan::query()->whereIn('code',['plus','plus_max'])->where('version',1)
            ->where('is_active',true)->where('is_purchasable',$live->canStartCheckout())->count()!==2;
        if ($missingLive || ! Plan::query()->where('code', (string) config('pharmasis_billing.default_plan_code', 'free'))->exists()) {
            $this->syncFromConfig();
        }
    }
}
