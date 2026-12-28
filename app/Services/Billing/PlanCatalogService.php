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
                        'is_purchasable' => (bool) config('pharmasis_billing.purchases_enabled', false)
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
                    $enabledByPlan = $essential || (bool) ($featureDef['plans'][$plan->code] ?? false);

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
        if (! Plan::query()->where('code', (string) config('pharmasis_billing.default_plan_code', 'free'))->exists()) {
            $this->syncFromConfig();
        }
    }
}
