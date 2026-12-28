<?php

namespace App\Services\Billing;

use App\Models\Billing\CreditAccount;
use App\Models\Billing\CreditLedgerEntry;
use App\Models\Billing\Plan;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\PlanEntitlement;
use App\Services\Billing\Gateways\MidtransSnapSandboxAdapter;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Atomic, append-only PostgreSQL usage credit ledger.
 *
 * Guarantees:
 * - Integer units only (never floating money or credits).
 * - Pessimistic row locking (SELECT ... FOR UPDATE) on billing.credit_accounts.
 * - DB-enforced idempotency via UNIQUE(user_id, feature_key, operation_key, entry_type).
 * - DB-enforced non-negative balances via CHECK constraints.
 * - Strict metadata allowlist: zero prompts, symptoms, credentials, or health text.
 * - Free bootstrap NEVER marks a paid subscription as active.
 */
class CreditLedgerService
{
    private const FORBIDDEN_META_KEYS = [
        'prompt', 'prompts', 'input', 'symptom', 'symptoms', 'message', 'text',
        'response', 'answer', 'clinical_text', 'diagnosis', 'medical', 'allergies',
        'medications', 'conditions', 'password', 'token', 'secret', 'key', 'email',
        'name', 'legal_name', 'str_number', 'sip_number', 'card', 'pan', 'cvv',
        'authorization', 'cookie', 'raw_payload',
    ];

    public function __construct(
        private PlanCatalogService $catalog,
        private AuditLogger $audit,
    ) {}

    /**
     * Idempotently bootstrap a Free subscription (never paid/active) and credit account.
     * Grants the configurable pilot placeholder allowance once per period.
     */
    public function bootstrapAccount(User $user, bool $isSynthetic = false): CreditAccount
    {
        $this->catalog->ensureSynced();
        $defaultPlan = $user->isSuperAdmin()
            ? $this->catalog->getAdminInternalPlan()
            : $this->catalog->getDefaultPlan();

        return DB::transaction(function () use ($user, $defaultPlan, $isSynthetic): CreditAccount {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $now = now();
            $periodDays = max(1, (int) config('pharmasis_billing.period_days', 30));
            $periodEnd = $defaultPlan->is_internal ? null : $now->copy()->addDays($periodDays);

            $subscription = Subscription::query()
                ->where('user_id', $user->id)
                ->whereIn('status', Subscription::CURRENT_STATUSES)
                ->lockForUpdate()
                ->first();

            if ($subscription === null) {
                $subscription = Subscription::query()->create([
                    'user_id' => $user->id,
                    'plan_id' => $defaultPlan->id,
                    'status' => Subscription::STATUS_FREE,
                    'is_synthetic' => $isSynthetic,
                    'current_period_start' => $now,
                    'current_period_end' => $periodEnd,
                    'source' => $defaultPlan->is_internal ? 'admin_internal' : 'bootstrap',
                    'notes' => $defaultPlan->is_internal
                        ? 'Internal super admin entitlement (product quota bypass only).'
                        : 'Bootstrapped Free pilot allowance. Paid plans not enabled.',
                ]);
            }

            $account = CreditAccount::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($account === null) {
                try {
                    $account = CreditAccount::query()->create([
                        'user_id' => $user->id,
                        'available_units' => 0,
                        'reserved_units' => 0,
                        'lifetime_granted_units' => 0,
                        'lifetime_consumed_units' => 0,
                        'period_start' => $subscription->current_period_start,
                        'period_end' => $subscription->current_period_end,
                        'last_reconciled_at' => $now,
                    ]);
                } catch (QueryException) {
                    $account = CreditAccount::query()
                        ->where('user_id', $user->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                }

                $allowance = max(0, (int) $defaultPlan->monthly_credit_allowance);
                if ($allowance > 0 && ! $defaultPlan->is_internal) {
                    $this->grantLocked(
                        $account,
                        $user,
                        $subscription,
                        $allowance,
                        CreditLedgerEntry::TYPE_GRANT,
                        'plan_allowance',
                        'bootstrap:' . $subscription->current_period_start->format('Y-m-d'),
                        ['plan_code' => $defaultPlan->code, 'plan_version' => $defaultPlan->version, 'placeholder' => true]
                    );
                }
            }

            return $account->refresh();
        });
    }

    /** Explicitly restricted to the local synthetic demo patient. */
    public function demoSandboxAllowed(User $user): bool
    {
        return app()->environment(['local','testing']) && $user->isPatient() && $user->isActive()
            && strtolower((string)$user->email) === strtolower((string)config('pharmasis_billing.sandbox_demo_account_email'))
            && app(MidtransSnapSandboxAdapter::class)->isSandboxConfigured();
    }

    /** Called only after server-side Sandbox status verification; serializes grants per demo owner. */
    public function activateSandboxDemo(User $user, PaymentOrder $order): bool
    {
        if (!$this->demoSandboxAllowed($user) || $order->user_id !== $user->id
            || !$order->is_sandbox || !$order->is_synthetic || $order->status !== PaymentOrder::STATUS_PAID
            || !$order->provider_transaction_id || $order->provider !== 'midtrans_snap'
            || !str_starts_with($order->merchant_order_id,'pharmasis-sandbox-')) return false;
        $packages=config('pharmasis_billing.sandbox_packages',[]);
        $matched=collect($packages)->filter(fn($p)=>(int)$p['amount_minor']===(int)$order->amount_minor && $p['currency']===$order->currency);
        if($matched->count()!==1)return false;
        $key=$matched->keys()->first();$package=$matched->first();
        return DB::transaction(function()use($user,$order,$key,$package){
            $lockedUser=User::query()->lockForUpdate()->findOrFail($user->id);
            if(!$this->demoSandboxAllowed($lockedUser))return false;
            $lockedOrder=PaymentOrder::query()->lockForUpdate()->findOrFail($order->id);
            if($lockedOrder->status!==PaymentOrder::STATUS_PAID || !$lockedOrder->is_sandbox || !$lockedOrder->is_synthetic || $lockedOrder->user_id!==$lockedUser->id)return false;
            $existing=Subscription::query()->where('user_id',$lockedUser->id)->where('is_synthetic',true)->where('external_reference',$lockedOrder->merchant_order_id)->lockForUpdate()->first();
            if($existing){
                if($existing->status===Subscription::STATUS_ACTIVE && $existing->current_period_end?->isFuture()){
                    $this->restoreSandboxFreeCarryover($lockedUser,$existing,$lockedOrder);
                    return true;
                }
                return false;
            }
            $account=$this->bootstrapAccount($lockedUser,true);
            $account=CreditAccount::query()->lockForUpdate()->findOrFail($account->id);
            if($account->reserved_units>0)throw new DomainException('Complete pending demo usage first.');
            $old=Subscription::query()->where('user_id',$lockedUser->id)->whereIn('status',Subscription::CURRENT_STATUSES)->lockForUpdate()->firstOrFail();
            // Never replace genuine paid memberships, only Free or a previous synthetic demo subscription.
            if($old->plan?->code!=='free' && (!$old->is_synthetic || !str_starts_with((string)$old->plan?->code,'sandbox_')))return false;
            // A late previous payment cannot renew or downgrade an already-active demo tier.
            if($old->isPaidActive() && !EntitlementService::canSelectSandboxPackage($old->plan?->code,$key))return false;
            $plan=Plan::query()->firstOrCreate(['code'=>'sandbox_'.$key,'version'=>1],[
                'name_key'=>$key==='plus_max'?'billing.sandbox_plan_plus_max':'billing.sandbox_plan_plus',
                'currency'=>$package['currency'],'billing_interval'=>'monthly','price_minor'=>$package['amount_minor'],
                'is_preview'=>true,'is_purchasable'=>false,'is_internal'=>false,'is_active'=>false,
                'monthly_credit_allowance'=>$package['credits'],'metadata'=>['sandbox_only'=>true],
            ]);
            if($plan->is_active || $plan->is_purchasable || !($plan->metadata['sandbox_only']??false) || $plan->monthly_credit_allowance!==$package['credits'])throw new DomainException('Invalid sandbox plan.');
            foreach(config('pharmasis_billing.features',[]) as $feature=>$definition){
                $essential=!empty($definition['essential_unpaywalled']);
                $enabled=$essential||(!empty($definition['plans']['premium'])&&empty($definition['requires_super_admin']));
                PlanEntitlement::query()->firstOrCreate(['plan_id'=>$plan->id,'feature_key'=>$feature],[
                    'is_enabled'=>$enabled,'credit_cost'=>$essential?0:($enabled?(int)($definition['credit_cost']??0):0),'is_essential_free'=>$essential,
                ]);
            }
            $now=now();$end=$now->copy()->addDays(30);$operation='sandbox-payment:'.$lockedOrder->merchant_order_id;
            $old->status=Subscription::STATUS_CANCELED;$old->ended_at=$now;$old->save();
            $sub=Subscription::query()->create(['user_id'=>$lockedUser->id,'plan_id'=>$plan->id,'status'=>Subscription::STATUS_ACTIVE,'is_synthetic'=>true,'current_period_start'=>$now,'current_period_end'=>$end,'source'=>'gateway_verified','external_reference'=>$lockedOrder->merchant_order_id,'notes'=>'Sandbox demo only; no real paid product.']);
            // Carry only genuinely unused Free credits at the upgrade. They expire with the new period.
            $carryover=$old->plan?->code==='free' ? min((int)$account->available_units,(int)$old->plan->monthly_credit_allowance) : 0;
            if($account->available_units>$carryover){
                $expired=(int)$account->available_units-$carryover;$account->available_units=$carryover;
                CreditLedgerEntry::query()->create(['credit_account_id'=>$account->id,'user_id'=>$lockedUser->id,'subscription_id'=>$old->id,'entry_type'=>CreditLedgerEntry::TYPE_EXPIRY,'status'=>CreditLedgerEntry::STATUS_SETTLED,'feature_key'=>'plan_allowance','operation_key'=>$operation,'units'=>$expired,'available_delta'=>-$expired,'reserved_delta'=>0,'balance_after_available'=>$account->available_units,'balance_after_reserved'=>0,'period_start'=>$account->period_start,'period_end'=>$account->period_end,'metadata'=>['sandbox_only'=>true],'created_at'=>$now]);
            }
            $account->period_start=$now;$account->period_end=$end;$account->save();
            $this->grantLocked($account,$lockedUser,$sub,(int)$package['credits'],CreditLedgerEntry::TYPE_GRANT,'plan_allowance',$operation,['sandbox_only'=>true,'plan_code'=>$plan->code,'free_carryover_units'=>$carryover]);
            return true;
        });
    }

    /** Restore an earlier demo upgrade's expired Free balance exactly once, append-only. */
    private function restoreSandboxFreeCarryover(User $user,Subscription $subscription,PaymentOrder $order): void
    {
        $op='sandbox-payment:'.$order->merchant_order_id;
        $grant=CreditLedgerEntry::query()->where('user_id',$user->id)->where('subscription_id',$subscription->id)->where('operation_key',$op)->where('entry_type',CreditLedgerEntry::TYPE_GRANT)->first();
        // New upgrades already encode carryover, even if zero. Repair only the previous policy.
        if(!$grant || array_key_exists('free_carryover_units',$grant->metadata??[]))return;
        $expired=CreditLedgerEntry::query()->where('user_id',$user->id)->where('feature_key','plan_allowance')->where('operation_key',$op)->where('entry_type',CreditLedgerEntry::TYPE_EXPIRY)->first();
        if(!$expired || $expired->subscription?->plan?->code!=='free')return;
        if(CreditLedgerEntry::query()->where('user_id',$user->id)->where('feature_key','plan_allowance')->where('operation_key',$op)->where('entry_type',CreditLedgerEntry::TYPE_ADJUSTMENT_CREDIT)->exists())return;
        $units=min((int)$expired->units,(int)$expired->subscription->plan->monthly_credit_allowance);
        if($units<=0)return;
        $account=CreditAccount::query()->where('user_id',$user->id)->lockForUpdate()->firstOrFail();
        $account->available_units+=$units;$account->save();
        // Restored credits are not new grants; lifetime_granted remains 5 + paid allowance.
        CreditLedgerEntry::query()->create(['credit_account_id'=>$account->id,'user_id'=>$user->id,'subscription_id'=>$subscription->id,'entry_type'=>CreditLedgerEntry::TYPE_ADJUSTMENT_CREDIT,'status'=>CreditLedgerEntry::STATUS_SETTLED,'feature_key'=>'plan_allowance','operation_key'=>$op,'units'=>$units,'available_delta'=>$units,'reserved_delta'=>0,'balance_after_available'=>$account->available_units,'balance_after_reserved'=>$account->reserved_units,'period_start'=>$account->period_start,'period_end'=>$account->period_end,'metadata'=>['sandbox_only'=>true,'free_carryover_units'=>$units,'reason'=>'restore_unused_free_on_upgrade'],'created_at'=>now()]);
    }

    /**
     * Activate a verified live order, within the caller's transaction (user
     * and order row already locked). Returns a review reason, or null on
     * successful/idempotent activation. No provider calls here.
     */
    public function activateVerifiedLiveOrder(User $user, PaymentOrder $order): ?string
    {
        if (!app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->isLiveConfigured()
            || $order->user_id!==$user->id || $order->is_sandbox || $order->is_synthetic
            || $order->status!==PaymentOrder::STATUS_PAID || !$order->provider_transaction_id
            || $order->provider!=='midtrans_snap' || !str_starts_with($order->merchant_order_id,'pharmasis-live-')) {
            throw new DomainException('Unverified live payment.');
        }
        if ($order->activated_at) return null;
        if (!$user->isActive() || $user->role===User::ROLE_SUPER_ADMIN) return 'account_not_eligible';
        $plan=$order->plan;
        $package=config('pharmasis_billing.live_packages.'.$plan?->code);
        if (!$package || !$plan || $plan->version!==1 || $plan->is_internal
            || $plan->price_minor!==$order->amount_minor || $plan->monthly_credit_allowance!==(int)$package['credits']
            || $order->amount_minor!==(int)$package['amount_minor'] || $order->currency!==$package['currency']) {
            return 'catalog_mismatch';
        }

        $account=$this->ensureCurrentPeriod($user);
        $account=CreditAccount::query()->lockForUpdate()->findOrFail($account->id);
        if ($account->reserved_units>0) return 'reservation_pending';
        $old=Subscription::query()->where('user_id',$user->id)->whereIn('status',Subscription::CURRENT_STATUSES)
            ->with('plan')->lockForUpdate()->firstOrFail();
        // The database and ledger both prevent double credit. No late prior
        // payment may renew or downgrade a current active tier.
        $existing=Subscription::query()->where('user_id',$user->id)->where('external_reference',$order->merchant_order_id)
            ->where('is_synthetic',false)->first();
        if ($existing) return null;
        if ($old->is_synthetic || !EntitlementService::canSelectSandboxPackage($old->plan?->code,$plan->code)
            || !in_array($old->plan?->code,['free','plus','plus_max'],true)) {
            return 'late_or_duplicate_payment';
        }
        $now=now(); $end=$now->copy()->addDays(max(1,(int)config('pharmasis_billing.period_days',30)));
        $op='live-payment:'.$order->merchant_order_id;
        $carryover=$old->plan?->code==='free' ? min((int)$account->available_units,(int)$old->plan->monthly_credit_allowance) : 0;
        $expired=(int)$account->available_units-$carryover;
        if ($expired>0) {
            $account->available_units=$carryover;
            CreditLedgerEntry::query()->create(['credit_account_id'=>$account->id,'user_id'=>$user->id,'subscription_id'=>$old->id,
                'entry_type'=>CreditLedgerEntry::TYPE_EXPIRY,'status'=>CreditLedgerEntry::STATUS_SETTLED,'feature_key'=>'plan_allowance',
                'operation_key'=>$op,'units'=>$expired,'available_delta'=>-$expired,'reserved_delta'=>0,
                'balance_after_available'=>$account->available_units,'balance_after_reserved'=>$account->reserved_units,
                'period_start'=>$account->period_start,'period_end'=>$account->period_end,'metadata'=>['reason'=>'paid_upgrade'],'created_at'=>$now]);
        }
        $old->status=Subscription::STATUS_CANCELED; $old->ended_at=$now; $old->save();
        $subscription=Subscription::query()->create(['user_id'=>$user->id,'plan_id'=>$plan->id,'status'=>Subscription::STATUS_ACTIVE,
            'is_synthetic'=>false,'current_period_start'=>$now,'current_period_end'=>$end,'source'=>'gateway_verified',
            'external_reference'=>$order->merchant_order_id,'notes'=>'One-time verified Midtrans payment; not auto-renewing.']);
        $account->period_start=$now; $account->period_end=$end; $account->save();
        $this->grantLocked($account,$user,$subscription,(int)$package['credits'],CreditLedgerEntry::TYPE_GRANT,
            'plan_allowance',$op,['plan_code'=>$plan->code,'plan_version'=>$plan->version,'free_carryover_units'=>$carryover]);
        return null;
    }

    /** Hold an entitlement after an authoritative provider reversal; no automated refund. */
    public function holdReversedLiveOrder(User $user, PaymentOrder $order): void
    {
        $subscription=Subscription::query()->where('user_id',$user->id)->where('external_reference',$order->merchant_order_id)
            ->where('is_synthetic',false)->where('status',Subscription::STATUS_ACTIVE)->lockForUpdate()->first();
        if (!$subscription) return; // An older, replaced payment never affects a valid newer membership.
        $account=CreditAccount::query()->where('user_id',$user->id)->lockForUpdate()->firstOrFail();
        $available=(int)$account->available_units;
        if ($available>0) {
            $account->available_units=0; $account->save();
            CreditLedgerEntry::query()->create(['credit_account_id'=>$account->id,'user_id'=>$user->id,
                'subscription_id'=>$subscription->id,'entry_type'=>CreditLedgerEntry::TYPE_EXPIRY,'status'=>CreditLedgerEntry::STATUS_SETTLED,
                'feature_key'=>'plan_allowance','operation_key'=>'live-reversal:'.$order->merchant_order_id,
                'units'=>$available,'available_delta'=>-$available,'reserved_delta'=>0,'balance_after_available'=>0,
                'balance_after_reserved'=>$account->reserved_units,'period_start'=>$account->period_start,'period_end'=>$account->period_end,
                'metadata'=>['reason'=>'provider_reversal_review'],'created_at'=>now()]);
        }
        $subscription->status=Subscription::STATUS_PAUSED; $subscription->save();
    }

    /**
     * Roll over an expired billing period atomically: expires remaining unused credits
     * (unless rollover is explicitly enabled) and grants the new period allowance once.
     */
    public function ensureCurrentPeriod(User $user): CreditAccount
    {
        $account = $this->bootstrapAccount($user);

        return DB::transaction(function () use ($user, $account): CreditAccount {
            $locked = CreditAccount::query()->lockForUpdate()->findOrFail($account->id);
            $subscription = Subscription::query()
                ->where('user_id', $user->id)
                ->whereIn('status', Subscription::CURRENT_STATUSES)
                ->with('plan')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($subscription === null || $subscription->plan === null || $subscription->plan->is_internal) {
                return $locked;
            }

            if ($locked->period_end !== null && $locked->period_end->isFuture()) {
                return $locked;
            }

            $now = now();
            $periodDays = max(1, (int) config('pharmasis_billing.period_days', 30));
            $newPeriodStart = $now;
            $newPeriodEnd = $now->copy()->addDays($periodDays);
            $opKey = 'period:' . $newPeriodStart->format('Y-m-d') . ':' . $subscription->plan->code . 'v' . $subscription->plan->version;

            // If a paid subscription expired, fall back to Free plan (never keep paid active).
            $activePlan = $subscription->plan;
            if ($activePlan->code !== 'free' && $subscription->current_period_end !== null && $subscription->current_period_end->isPast()) {
                $subscription->status = Subscription::STATUS_EXPIRED;
                $subscription->ended_at = $now;
                $subscription->save();

                $freePlan = $this->catalog->getDefaultPlan();
                $subscription = Subscription::query()->create([
                    'user_id' => $user->id,
                    'plan_id' => $freePlan->id,
                    'status' => Subscription::STATUS_FREE,
                    'is_synthetic' => $subscription->is_synthetic,
                    'current_period_start' => $newPeriodStart,
                    'current_period_end' => $newPeriodEnd,
                    'source' => 'system',
                    'notes' => 'Returned to Free after prior period ended.',
                ]);
                $activePlan = $freePlan;
                $opKey = 'period:' . $newPeriodStart->format('Y-m-d') . ':freev' . $freePlan->version;
            } else {
                $subscription->current_period_start = $newPeriodStart;
                $subscription->current_period_end = $newPeriodEnd;
                $subscription->save();
            }

            // Expire unused available balance when rollover is disabled (default).
            if (! (bool) config('pharmasis_billing.rollover_unused_credits', false) && $locked->available_units > 0) {
                $expiring = (int) $locked->available_units;
                $alreadyExpired = CreditLedgerEntry::query()
                    ->where('user_id', $user->id)
                    ->where('feature_key', 'plan_allowance')
                    ->where('operation_key', $opKey)
                    ->where('entry_type', CreditLedgerEntry::TYPE_EXPIRY)
                    ->exists();

                if (! $alreadyExpired) {
                    $locked->available_units -= $expiring;
                    CreditLedgerEntry::query()->create([
                        'credit_account_id' => $locked->id,
                        'user_id' => $user->id,
                        'subscription_id' => $subscription->id,
                        'entry_type' => CreditLedgerEntry::TYPE_EXPIRY,
                        'status' => CreditLedgerEntry::STATUS_SETTLED,
                        'feature_key' => 'plan_allowance',
                        'operation_key' => $opKey,
                        'units' => $expiring,
                        'available_delta' => -$expiring,
                        'reserved_delta' => 0,
                        'balance_after_available' => $locked->available_units,
                        'balance_after_reserved' => $locked->reserved_units,
                        'period_start' => $locked->period_start,
                        'period_end' => $locked->period_end,
                        'metadata' => ['reason' => 'period_rollover_expiry'],
                        'created_at' => $now,
                    ]);
                }
            }

            $locked->period_start = $newPeriodStart;
            $locked->period_end = $newPeriodEnd;
            $locked->save();

            $allowance = max(0, (int) $activePlan->monthly_credit_allowance);
            if ($allowance > 0) {
                $this->grantLocked(
                    $locked,
                    $user,
                    $subscription,
                    $allowance,
                    CreditLedgerEntry::TYPE_PERIOD_RESET,
                    'plan_allowance',
                    $opKey,
                    ['plan_code' => $activePlan->code, 'plan_version' => $activePlan->version, 'placeholder' => true]
                );
            }

            return $locked->refresh();
        });
    }

    /**
     * Atomically reserve credit units before executing a chargeable AI operation.
     * Idempotent per (user_id, feature_key, operation_key).
     */
    public function reserve(
        User $user,
        string $featureKey,
        string $operationKey,
        int $units,
        array $metadata = [],
    ): CreditReservation {
        if ($units <= 0) {
            throw new DomainException('Reservation units must be a positive integer.');
        }

        $safeFeature = $this->assertAllowlistedFeature($featureKey);
        $safeOpKey = substr(trim($operationKey), 0, 128);
        if ($safeOpKey === '') {
            throw new DomainException('Operation key is required for credit reservation.');
        }

        $account = $this->ensureCurrentPeriod($user);

        return DB::transaction(function () use ($account, $user, $safeFeature, $safeOpKey, $units, $metadata): CreditReservation {
            $locked = CreditAccount::query()->lockForUpdate()->findOrFail($account->id);

            $existing = CreditLedgerEntry::query()
                ->where('user_id', $user->id)
                ->where('feature_key', $safeFeature)
                ->where('operation_key', $safeOpKey)
                ->where('entry_type', CreditLedgerEntry::TYPE_RESERVE)
                ->first();

            if ($existing !== null) {
                $state = $this->deriveReservationState($existing->id);

                return new CreditReservation(
                    ledgerEntryId: $existing->id,
                    publicId: $existing->public_id,
                    userId: $existing->user_id,
                    featureKey: $existing->feature_key,
                    operationKey: $existing->operation_key,
                    units: $existing->units,
                    replayed: true,
                    state: $state,
                );
            }

            if ($locked->available_units < $units) {
                throw new InsufficientCreditsException(
                    featureKey: $safeFeature,
                    requiredUnits: $units,
                    availableUnits: (int) $locked->available_units,
                );
            }

            $subscription = Subscription::query()
                ->where('user_id', $user->id)
                ->whereIn('status', Subscription::CURRENT_STATUSES)
                ->latest('id')
                ->first();

            $locked->available_units -= $units;
            $locked->reserved_units += $units;
            $locked->save();

            $entry = CreditLedgerEntry::query()->create([
                'credit_account_id' => $locked->id,
                'user_id' => $user->id,
                'subscription_id' => $subscription?->id,
                'entry_type' => CreditLedgerEntry::TYPE_RESERVE,
                'status' => CreditLedgerEntry::STATUS_PENDING,
                'feature_key' => $safeFeature,
                'operation_key' => $safeOpKey,
                'units' => $units,
                'available_delta' => -$units,
                'reserved_delta' => $units,
                'balance_after_available' => $locked->available_units,
                'balance_after_reserved' => $locked->reserved_units,
                'period_start' => $locked->period_start,
                'period_end' => $locked->period_end,
                'metadata' => $this->sanitizeMetadata($metadata),
                'created_at' => now(),
            ]);

            return new CreditReservation(
                ledgerEntryId: $entry->id,
                publicId: $entry->public_id,
                userId: $entry->user_id,
                featureKey: $entry->feature_key,
                operationKey: $entry->operation_key,
                units: $entry->units,
                replayed: false,
                state: CreditLedgerEntry::STATUS_PENDING,
            );
        });
    }

    /**
     * Atomically finalize a reservation as consumed. Safe & idempotent on retry.
     */
    public function consume(CreditReservation|int $reservationOrId, array $metadata = []): CreditLedgerEntry
    {
        $reserveId = $reservationOrId instanceof CreditReservation
            ? $reservationOrId->ledgerEntryId
            : $reservationOrId;

        return DB::transaction(function () use ($reserveId, $metadata): CreditLedgerEntry {
            $reserve = CreditLedgerEntry::query()
                ->where('id', $reserveId)
                ->where('entry_type', CreditLedgerEntry::TYPE_RESERVE)
                ->firstOrFail();

            $locked = CreditAccount::query()->lockForUpdate()->findOrFail($reserve->credit_account_id);

            $existing = CreditLedgerEntry::query()
                ->where('user_id', $reserve->user_id)
                ->where('feature_key', $reserve->feature_key)
                ->where('operation_key', $reserve->operation_key)
                ->where('entry_type', CreditLedgerEntry::TYPE_CONSUME)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $released = CreditLedgerEntry::query()
                ->where('parent_entry_id', $reserve->id)
                ->where('entry_type', CreditLedgerEntry::TYPE_RELEASE)
                ->exists();

            if ($released) {
                throw new DomainException('Cannot consume a reservation that has already been released.');
            }

            if ($locked->reserved_units < $reserve->units) {
                throw new DomainException('Reserved balance mismatch while consuming reservation.');
            }

            $locked->reserved_units -= $reserve->units;
            $locked->lifetime_consumed_units += $reserve->units;
            $locked->save();

            return CreditLedgerEntry::query()->create([
                'credit_account_id' => $locked->id,
                'user_id' => $reserve->user_id,
                'subscription_id' => $reserve->subscription_id,
                'entry_type' => CreditLedgerEntry::TYPE_CONSUME,
                'status' => CreditLedgerEntry::STATUS_SETTLED,
                'feature_key' => $reserve->feature_key,
                'operation_key' => $reserve->operation_key,
                'parent_entry_id' => $reserve->id,
                'units' => $reserve->units,
                'available_delta' => 0,
                'reserved_delta' => -$reserve->units,
                'balance_after_available' => $locked->available_units,
                'balance_after_reserved' => $locked->reserved_units,
                'period_start' => $reserve->period_start,
                'period_end' => $reserve->period_end,
                'metadata' => $this->sanitizeMetadata($metadata),
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Atomically release a reservation back to available units after failure or cancellation.
     * Safe & idempotent on retry. Refuses to release an already-consumed charge.
     */
    public function release(CreditReservation|int $reservationOrId, string $reason = 'request_failed'): ?CreditLedgerEntry
    {
        $reserveId = $reservationOrId instanceof CreditReservation
            ? $reservationOrId->ledgerEntryId
            : $reservationOrId;

        return DB::transaction(function () use ($reserveId, $reason): ?CreditLedgerEntry {
            $reserve = CreditLedgerEntry::query()
                ->where('id', $reserveId)
                ->where('entry_type', CreditLedgerEntry::TYPE_RESERVE)
                ->firstOrFail();

            $locked = CreditAccount::query()->lockForUpdate()->findOrFail($reserve->credit_account_id);

            $existing = CreditLedgerEntry::query()
                ->where('user_id', $reserve->user_id)
                ->where('feature_key', $reserve->feature_key)
                ->where('operation_key', $reserve->operation_key)
                ->where('entry_type', CreditLedgerEntry::TYPE_RELEASE)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $consumed = CreditLedgerEntry::query()
                ->where('parent_entry_id', $reserve->id)
                ->where('entry_type', CreditLedgerEntry::TYPE_CONSUME)
                ->exists();

            if ($consumed) {
                return null;
            }

            if ($locked->reserved_units < $reserve->units) {
                throw new DomainException('Reserved balance mismatch while releasing reservation.');
            }

            $locked->reserved_units -= $reserve->units;
            $oldSubscription=$reserve->subscription;
            $reversed=$oldSubscription?->status===Subscription::STATUS_PAUSED
                && str_starts_with((string)$oldSubscription?->external_reference,'pharmasis-live-');
            $samePeriod=$locked->period_start?->equalTo($reserve->period_start) ?? false;
            $returned=(!$reversed && $samePeriod) ? (int)$reserve->units : 0;
            $locked->available_units += $returned;
            $locked->save();

            return CreditLedgerEntry::query()->create([
                'credit_account_id' => $locked->id,
                'user_id' => $reserve->user_id,
                'subscription_id' => $reserve->subscription_id,
                'entry_type' => CreditLedgerEntry::TYPE_RELEASE,
                'status' => CreditLedgerEntry::STATUS_RELEASED,
                'feature_key' => $reserve->feature_key,
                'operation_key' => $reserve->operation_key,
                'parent_entry_id' => $reserve->id,
                'units' => $reserve->units,
                'available_delta' => $returned,
                'reserved_delta' => -$reserve->units,
                'balance_after_available' => $locked->available_units,
                'balance_after_reserved' => $locked->reserved_units,
                'period_start' => $reserve->period_start,
                'period_end' => $reserve->period_end,
                'metadata' => ['reason' => substr($reason, 0, 64)],
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Service-level refund of a settled consume entry.
     * Intentionally NOT exposed over HTTP in Stage 2A (dual-control & MFA required first).
     */
    public function refund(CreditLedgerEntry|int $consumeEntryOrId, User $authorizedActor, string $reason): CreditLedgerEntry
    {
        if (! $authorizedActor->isSuperAdmin()) {
            throw new DomainException('Only an authorized super admin may execute a ledger refund.');
        }

        $consumeId = $consumeEntryOrId instanceof CreditLedgerEntry
            ? $consumeEntryOrId->id
            : $consumeEntryOrId;

        return DB::transaction(function () use ($consumeId, $authorizedActor, $reason): CreditLedgerEntry {
            $consume = CreditLedgerEntry::query()
                ->where('id', $consumeId)
                ->where('entry_type', CreditLedgerEntry::TYPE_CONSUME)
                ->firstOrFail();

            $locked = CreditAccount::query()->lockForUpdate()->findOrFail($consume->credit_account_id);

            $existing = CreditLedgerEntry::query()
                ->where('user_id', $consume->user_id)
                ->where('feature_key', $consume->feature_key)
                ->where('operation_key', $consume->operation_key)
                ->where('entry_type', CreditLedgerEntry::TYPE_REFUND)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $locked->available_units += $consume->units;
            $locked->save();

            $refund = CreditLedgerEntry::query()->create([
                'credit_account_id' => $locked->id,
                'user_id' => $consume->user_id,
                'subscription_id' => $consume->subscription_id,
                'entry_type' => CreditLedgerEntry::TYPE_REFUND,
                'status' => CreditLedgerEntry::STATUS_SETTLED,
                'feature_key' => $consume->feature_key,
                'operation_key' => $consume->operation_key,
                'parent_entry_id' => $consume->id,
                'units' => $consume->units,
                'available_delta' => $consume->units,
                'reserved_delta' => 0,
                'balance_after_available' => $locked->available_units,
                'balance_after_reserved' => $locked->reserved_units,
                'period_start' => $consume->period_start,
                'period_end' => $consume->period_end,
                'metadata' => ['reason' => substr($reason, 0, 64), 'actor_public_id' => $authorizedActor->public_id],
                'created_at' => now(),
            ]);

            $this->audit->record(
                'billing.credit_refunded',
                $authorizedActor,
                null,
                'allowed',
                'credit_ledger_entry',
                $refund->public_id,
                ['feature_key' => $consume->feature_key, 'units' => $consume->units, 'reason' => substr($reason, 0, 64)]
            );

            return $refund;
        });
    }

    /**
     * Reconcile cached account balances against the append-only ledger sum.
     * Reports discrepancies without silently overwriting records.
     */
    public function reconcileAccount(User $user): array
    {
        $account = CreditAccount::query()->where('user_id', $user->id)->first();
        if ($account === null) {
            return [
                'exists' => false,
                'balanced' => true,
                'cached_available' => 0,
                'ledger_available' => 0,
                'cached_reserved' => 0,
                'ledger_reserved' => 0,
            ];
        }

        $sums = CreditLedgerEntry::query()
            ->where('credit_account_id', $account->id)
            ->selectRaw('COALESCE(SUM(available_delta), 0) AS avail_sum, COALESCE(SUM(reserved_delta), 0) AS res_sum')
            ->first();

        $ledgerAvailable = (int) ($sums->avail_sum ?? 0);
        $ledgerReserved = (int) ($sums->res_sum ?? 0);
        $balanced = $ledgerAvailable === (int) $account->available_units
            && $ledgerReserved === (int) $account->reserved_units;

        return [
            'exists' => true,
            'balanced' => $balanced,
            'cached_available' => (int) $account->available_units,
            'ledger_available' => $ledgerAvailable,
            'cached_reserved' => (int) $account->reserved_units,
            'ledger_reserved' => $ledgerReserved,
        ];
    }

    public function generateOperationKey(string $prefix = 'op'): string
    {
        return substr($prefix, 0, 24) . ':' . Str::uuid();
    }

    private function grantLocked(
        CreditAccount $locked,
        User $user,
        Subscription $subscription,
        int $units,
        string $entryType,
        string $featureKey,
        string $operationKey,
        array $metadata,
    ): CreditLedgerEntry {
        $existing = CreditLedgerEntry::query()
            ->where('user_id', $user->id)
            ->where('feature_key', $featureKey)
            ->where('operation_key', $operationKey)
            ->where('entry_type', $entryType)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $locked->available_units += $units;
        $locked->lifetime_granted_units += $units;
        $locked->save();

        return CreditLedgerEntry::query()->create([
            'credit_account_id' => $locked->id,
            'user_id' => $user->id,
            'subscription_id' => $subscription->id,
            'entry_type' => $entryType,
            'status' => CreditLedgerEntry::STATUS_SETTLED,
            'feature_key' => $featureKey,
            'operation_key' => $operationKey,
            'units' => $units,
            'available_delta' => $units,
            'reserved_delta' => 0,
            'balance_after_available' => $locked->available_units,
            'balance_after_reserved' => $locked->reserved_units,
            'period_start' => $subscription->current_period_start,
            'period_end' => $subscription->current_period_end,
            'metadata' => $this->sanitizeMetadata($metadata),
            'created_at' => now(),
        ]);
    }

    private function deriveReservationState(int $reserveId): string
    {
        $child = CreditLedgerEntry::query()
            ->where('parent_entry_id', $reserveId)
            ->whereIn('entry_type', [CreditLedgerEntry::TYPE_CONSUME, CreditLedgerEntry::TYPE_RELEASE])
            ->orderByDesc('id')
            ->first();

        if ($child === null) {
            return CreditLedgerEntry::STATUS_PENDING;
        }

        return $child->entry_type === CreditLedgerEntry::TYPE_CONSUME
            ? CreditLedgerEntry::STATUS_SETTLED
            : CreditLedgerEntry::STATUS_RELEASED;
    }

    private function assertAllowlistedFeature(string $featureKey): string
    {
        $allowed = $this->catalog->allowlistedFeatureKeys();
        if (! in_array($featureKey, $allowed, true)) {
            throw new DomainException("Unknown or disallowed billing feature key: {$featureKey}");
        }

        return $featureKey;
    }

    private function sanitizeMetadata(array $metadata): ?array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::FORBIDDEN_META_KEYS, true)) {
                continue;
            }
            if (is_array($value)) {
                $nested = $this->sanitizeMetadata($value);
                if ($nested !== null) {
                    $clean[$key] = $nested;
                }
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = is_string($value) ? substr($value, 0, 120) : $value;
            }
        }

        return empty($clean) ? null : $clean;
    }
}
