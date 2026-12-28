<?php

namespace App\Services\Billing;

use App\Models\Billing\Plan;
use App\Models\Billing\PlanEntitlement;
use App\Models\Billing\Subscription;
use App\Models\User;

/**
 * Authoritative server-side entitlement resolver.
 *
 * Non-negotiable invariants:
 * - Identity role (patient, verified clinician, super admin) is independent of plan.
 * - Premium NEVER bypasses RBAC, clinician verification/expiry, consent, or rate limits.
 * - Essential drug references, safety warnings, and emergency triage are NEVER paywalled.
 * - Active Super Admin bypasses product quota ONLY (never technical limits or audit).
 */
class EntitlementService
{
    public function __construct(private PlanCatalogService $catalog) {}

    /** A higher tier only; Super Admin can still access the isolated payment diagnostic. */
    public static function canSelectSandboxPackage(?string $current, string $package): bool
    {
        $ranks = ['free'=>0, 'plus'=>1, 'sandbox_plus'=>1, 'plus_max'=>2, 'sandbox_plus_max'=>2];
        return isset($ranks[$package]) && ($current === 'admin_internal' ||
            (isset($ranks[$current ?? 'free']) && $ranks[$package] > $ranks[$current ?? 'free']));
    }

    public function resolveEffectivePlan(?User $user): ?Plan
    {
        if ($user === null || ! $user->isActive()) {
            return null;
        }

        if ($user->isSuperAdmin()) {
            return $this->catalog->getAdminInternalPlan();
        }

        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('status', Subscription::CURRENT_STATUSES)
            ->with('plan')
            ->latest('id')
            ->first();

        if ($subscription !== null && $subscription->plan !== null) {
            if(str_starts_with($subscription->plan->code,'sandbox_')){
                return $subscription->is_synthetic && app(CreditLedgerService::class)->demoSandboxAllowed($user) && $subscription->isPaidActive()
                    ? $subscription->plan : $this->catalog->getDefaultPlan();
            }
            // Paid plan MUST never stay active after expiry or without active status.
            if ($subscription->plan->code !== 'free') {
                if ($subscription->isPaidActive()) {
                    return $subscription->plan;
                }

                // Expired/pending/paused paid subscriptions fall back to Free safely.
                return $this->catalog->getDefaultPlan();
            }

            return $subscription->plan;
        }

        return $this->catalog->getDefaultPlan();
    }

    public function evaluate(?User $user, string $featureKey): array
    {
        $def = $this->catalog->featureDefinition($featureKey);
        if ($def === null) {
            return [
                'allowed' => false,
                'reason' => 'unknown_feature',
                'essential_free' => false,
                'chargeable' => false,
                'credit_cost' => 0,
                'bypassed_admin' => false,
                'plan_code' => null,
            ];
        }

        // Essential safety, emergency, and core drug reference are never paywalled.
        if (! empty($def['essential_unpaywalled'])) {
            return [
                'allowed' => true,
                'reason' => 'essential_free',
                'essential_free' => true,
                'chargeable' => false,
                'credit_cost' => 0,
                'bypassed_admin' => false,
                'plan_code' => $user ? ($user->isSuperAdmin() ? 'admin_internal' : null) : 'guest',
            ];
        }

        // RBAC checks always run BEFORE any plan or credit consideration.
        if (! empty($def['requires_super_admin']) && ! ($user?->isSuperAdmin() ?? false)) {
            return [
                'allowed' => false,
                'reason' => 'role_denied_super_admin',
                'essential_free' => false,
                'chargeable' => false,
                'credit_cost' => 0,
                'bypassed_admin' => false,
                'plan_code' => $user ? ($this->resolveEffectivePlan($user)?->code ?? 'free') : 'guest',
            ];
        }

        if (! empty($def['requires_clinical_role']) && ! ($user?->canViewClinicianReports() ?? false)) {
            return [
                'allowed' => false,
                'reason' => 'role_denied_clinical',
                'essential_free' => false,
                'chargeable' => false,
                'credit_cost' => 0,
                'bypassed_admin' => false,
                'plan_code' => $user ? ($this->resolveEffectivePlan($user)?->code ?? 'free') : 'guest',
            ];
        }

        // Active Super Admin bypasses product quota ONLY; technical rate limits remain outside.
        if ($user !== null && $user->isSuperAdmin()) {
            return [
                'allowed' => true,
                'reason' => 'admin_quota_bypass',
                'essential_free' => false,
                'chargeable' => false,
                'credit_cost' => 0,
                'bypassed_admin' => true,
                'plan_code' => 'admin_internal',
            ];
        }

        // Suspended accounts fail closed for non-essential account-bound features.
        if ($user !== null && ! $user->isActive()) {
            return [
                'allowed' => false,
                'reason' => 'account_suspended',
                'essential_free' => false,
                'chargeable' => false,
                'credit_cost' => 0,
                'bypassed_admin' => false,
                'plan_code' => null,
            ];
        }

        $plan = $user ? $this->resolveEffectivePlan($user) : $this->catalog->getDefaultPlan();
        $entitlement = PlanEntitlement::query()
            ->where('plan_id', $plan->id)
            ->where('feature_key', $featureKey)
            ->first();

        if ($entitlement !== null && ! $entitlement->is_enabled) {
            return [
                'allowed' => false,
                'reason' => 'plan_not_entitled',
                'essential_free' => false,
                'chargeable' => (bool) ($def['chargeable'] ?? false),
                'credit_cost' => (int) $entitlement->credit_cost,
                'bypassed_admin' => false,
                'plan_code' => $plan->code,
            ];
        }

        $creditCost = $entitlement !== null
            ? (int) $entitlement->credit_cost
            : max(0, (int) ($def['credit_cost'] ?? 0));

        if (($user === null || $plan->code === 'free') && !empty($def['chargeable']) && $creditCost>0) $creditCost=1;

        return [
            'allowed' => true,
            'reason' => 'entitled',
            'essential_free' => false,
            'chargeable' => (bool) ($def['chargeable'] ?? false) && $creditCost > 0,
            'credit_cost' => $creditCost,
            'bypassed_admin' => false,
            'plan_code' => $plan->code,
        ];
    }
}
