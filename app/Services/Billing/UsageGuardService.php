<?php

namespace App\Services\Billing;

use App\Models\Billing\UsageEvent;
use App\Models\Billing\CreditLedgerEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Central entitlement and usage guard invoked around AI entry points.
 *
 * Modes:
 * - off:      No credit deduction, no usage event persistence.
 * - shadow:   Default when enforcement_enabled=false & shadow_mode_enabled=true.
 *             Records allowlisted telemetry only; NEVER blocks or deducts balances.
 * - enforced: Reserves credits atomically before calling the provider, consumes
 *             on success, releases on failure/exception. Never gates emergency or
 *             essential safety paths.
 *
 * Cost-usage telemetry NEVER stores prompts, symptoms, names, emails, or medical content.
 */
class UsageGuardService
{
    public function __construct(
        private EntitlementService $entitlements,
        private CreditLedgerService $ledger,
    ) {}

    public function mode(): string
    {
        if (\App\Services\Billing\SalesControlService::meteringEnabled()) {
            return 'enforced';
        }
        if ((bool) config('pharmasis_billing.shadow_mode_enabled', true)) {
            return 'shadow';
        }

        return 'off';
    }

    /** Only the explicitly allowlisted local demo enforces sandbox usage before launch. */
    public function modeForUser(?User $user): string
    {
        if($user && config('pharmasis_billing.sandbox_demo_usage_enabled',false) && $this->ledger->demoSandboxAllowed($user)) return 'enforced';
        return $this->mode();
    }

    /** One delivered report, one usage. Internal routing and safety calls are never charged. */
    public function chargeCompletedReport(?User $user,string $featureKey,string $operationKey): void
    {
        $mode=$this->modeForUser($user);
        $guestTrial=$user===null && app(GuestTrialService::class)->enabled();
        if ($user === null && !$guestTrial && $mode !== 'enforced') {
            app(GuestUsageAnalytics::class)->recordSuccessfulUnmeteredAction(request());
        }
        if($mode==='off' && !$guestTrial)return;
        if($mode!=='enforced' && !$guestTrial){
            $this->recordUsageSafely($user,null,$featureKey,'local',null,0,$user?->isSuperAdmin()?'bypassed_admin':'shadow_recorded',$mode,null,false);
            return;
        }
        if($user && CreditLedgerEntry::query()->where('user_id',$user->id)->where('feature_key',$featureKey)->where('operation_key',$operationKey)->where('entry_type',CreditLedgerEntry::TYPE_CONSUME)->exists())return;
        $this->execute($user,$featureKey,fn()=>['success'=>true],$operationKey,'local',null,null,$user ? $this->ledger->demoSandboxAllowed($user) : false);
    }

    /** A reservation is consumed only for a delivered, non-cached result. */
    private function isBillableResult(mixed $result): bool
    {
        if ($result === null || $result === false || (is_string($result) && trim($result) === '') || $result === []) return false;
        if (!is_array($result)) return true;
        return ($result['cached'] ?? false) !== true
            && ($result['cache_hit'] ?? false) !== true
            && ($result['success'] ?? true) !== false
            && \App\Services\MedicalInputFeedback::code($result) === null;
    }

    /** Fresh educational report preflight; cached responses and safety classification stay free. */
    public function assertFreshFactsAvailable(?User $user,Request $request): void
    {
        if($user?->isSuperAdmin())return;
        if($user===null){
            $trial=app(GuestTrialService::class);
            if($trial->enabled() && $trial->remaining($request)['remaining']===0)throw new GuestTrialExhaustedException('medifacts_report');
            return;
        }
        if($this->modeForUser($user)!=='enforced')return;
        $balance=$this->ledger->ensureCurrentPeriod($user);
        if($balance->available_units<1)throw new InsufficientCreditsException('medifacts_report',1,(int)$balance->available_units);
    }

    /**
     * Resolve a safe idempotent operation key from headers/body without ever
     * inspecting sensitive clinical text.
     */
    public function operationKeyFromRequest(Request $request, string $featureKey): string
    {
        $raw = $request->header('X-Idempotency-Key') ?: $request->input('submission_id');
        if (is_string($raw) && trim($raw) !== '') {
            return substr($featureKey . ':' . hash('sha256', trim($raw)), 0, 128);
        }

        return $this->ledger->generateOperationKey($featureKey);
    }

    /**
     * Execute an operation with central entitlement, credit reservation, and telemetry.
     *
     * @param  callable(): mixed  $callback
     * @return mixed
     *
     * @throws InsufficientCreditsException when enforcement is ON and credits are exhausted
     */
    public function execute(
        ?User $user,
        string $featureKey,
        callable $callback,
        ?string $operationKey = null,
        string $provider = 'groq',
        ?string $modelId = null,
        ?array $tokenUsage = null,
        bool $isSynthetic = false,
    ): mixed {
        $mode = $this->modeForUser($user);
        if($user && $this->ledger->demoSandboxAllowed($user))$isSynthetic=true;
        $meter=app(UsageMeter::class);$measured=null;
        $invoke=function()use($callback,$meter,&$measured,&$modelId){
            $meter->begin();
            try{return $callback();}finally{$measured=$meter->finish();if($measured['usage']!==null)$modelId=$measured['model_id'];}
        };
        $tokens=function($result)use($tokenUsage,&$measured){return $this->extractTokens($tokenUsage??($measured['usage']??null),$result);};
        $decision = $this->entitlements->evaluate($user, $featureKey);

        // Identity/security denials apply even with commercial enforcement off.
        if (empty($decision['allowed']) && in_array($decision['reason'] ?? '', ['role_denied_super_admin','role_denied_clinical','account_suspended','unknown_feature'], true)) {
            throw new AuthorizationException('Feature access denied.');
        }

        // Essential safety/reference and mandatory assessment paths always pass through.
        // Preserve optional provider cost telemetry, but never charge credit units.
        if (! empty($decision['essential_free'])) {
            try {
                $result = $invoke();
                if ($mode !== 'off') $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, 0, 'essential_free', $mode, $tokens($result), $isSynthetic);
                return $result;
            } catch (Throwable $e) {
                if ($mode !== 'off') $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, 0, 'failed', $mode, null, $isSynthetic);
                throw $e;
            }
        }

        // Super admin bypasses product quota ONLY (never rate limits or audit).
        if (! empty($decision['bypassed_admin'])) {
            try {
                $result = $invoke();
                if ($mode !== 'off') $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, 0, 'bypassed_admin', $mode, $tokens($result), $isSynthetic);

                return $result;
            } catch (Throwable $e) {
                if ($mode !== 'off') $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, 0, 'failed', $mode, null, $isSynthetic);
                throw $e;
            }
        }

        // The guest allowance is separately controlled and counts one optional successful action.
        // Never runs for mandatory clinical safety/base routes (handled above).
        $trial=app(GuestTrialService::class);
        if ($user===null && !empty($decision['chargeable']) && $trial->enabled()) {
            $hash=$trial->identity(request());$op=$trial->reserve($hash,$operationKey??$this->ledger->generateOperationKey($featureKey),$featureKey);
            try {
                $result=$invoke();
                $success=$this->isBillableResult($result);
                $trial->finish($hash,$op,$success);
                $this->recordUsageSafely(null,null,$featureKey,$provider,$modelId,$success?1:0,$success?'completed':'released','enforced',$tokens($result),$isSynthetic);
                return $result;
            } catch(Throwable $e){$trial->finish($hash,$op,false);throw $e;}
        }

        // Off or shadow mode: NEVER block users and NEVER deduct real balances.
        if ($mode !== 'enforced' || $user === null || empty($decision['chargeable'])) {
            try {
                $result = $invoke();
                if ($user === null && !empty($decision['chargeable']) && !$trial->enabled()
                    && $this->isBillableResult($result)) {
                    app(GuestUsageAnalytics::class)->recordSuccessfulUnmeteredAction(request());
                }
                if ($mode !== 'off') {
                    $outcome = $user === null ? 'allowed' : 'shadow_recorded';
                    $this->recordUsageSafely(
                        $user,
                        null,
                        $featureKey,
                        $provider,
                        $modelId,
                        (int) ($decision['credit_cost'] ?? 0),
                        $outcome,
                        $mode,
                        $tokens($result),
                        $isSynthetic
                    );
                }

                return $result;
            } catch (Throwable $e) {
                if ($mode !== 'off') {
                    $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, 0, 'failed', $mode, null, $isSynthetic);
                }
                throw $e;
            }
        }

        // Enforced mode for authenticated non-admin chargeable feature:
        if (! $decision['allowed']) {
            $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, 0, 'denied_quota', $mode, null, $isSynthetic);
            throw new InsufficientCreditsException($featureKey, (int) $decision['credit_cost'], 0, 'Feature is not included in the current plan.');
        }

        $units = (int) $decision['credit_cost'];
        $opKey = $operationKey ?: $this->ledger->generateOperationKey($featureKey);

        try {
            $reservation = $this->ledger->reserve($user, $featureKey, $opKey, $units, [
                'provider' => substr($provider, 0, 32),
                'model_id' => $modelId ? substr($modelId, 0, 80) : null,
            ]);
        } catch (InsufficientCreditsException $e) {
            $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, $units, 'denied_quota', $mode, null, $isSynthetic);
            throw $e;
        }

        try {
            $result = $invoke();
            if (!$this->isBillableResult($result)) {
                $releaseEntry=$this->ledger->release($reservation, 'no_billable_result');
                $this->recordUsageSafely($user,$releaseEntry?->id,$featureKey,$provider,$modelId,0,'released',$mode,$tokens($result),$isSynthetic);
                return $result;
            }
            $consumeEntry = $this->ledger->consume($reservation, [
                'provider' => substr($provider, 0, 32),
                'model_id' => $modelId ? substr($modelId, 0, 80) : null,
            ]);
            $this->recordUsageSafely(
                $user,
                $consumeEntry->id,
                $featureKey,
                $provider,
                $modelId,
                $units,
                'completed',
                $mode,
                $tokens($result),
                $isSynthetic
            );

            return $result;
        } catch (Throwable $e) {
            $releaseEntry = $this->ledger->release($reservation, 'provider_error');
            $this->recordUsageSafely(
                $user,
                $releaseEntry?->id,
                $featureKey,
                $provider,
                $modelId,
                $units,
                'released',
                $mode,
                null,
                $isSynthetic
            );
            throw $e;
        }
    }

    /**
     * Record a usage event directly without reserving credits (e.g., emergency bypass,
     * cache hit, or shadow telemetry after response metadata is known).
     */
    public function recordEvent(
        ?User $user,
        string $featureKey,
        string $outcome,
        int $units = 0,
        string $provider = 'groq',
        ?string $modelId = null,
        ?array $tokenUsage = null,
        bool $isSynthetic = false,
    ): void {
        $mode = $this->mode();
        if ($mode === 'off') {
            return;
        }

        $this->recordUsageSafely($user, null, $featureKey, $provider, $modelId, $units, $outcome, $mode, $this->extractTokens($tokenUsage, null), $isSynthetic);
    }

    private function recordUsageSafely(
        ?User $user,
        ?int $ledgerEntryId,
        string $featureKey,
        string $provider,
        ?string $modelId,
        int $units,
        string $outcome,
        string $mode,
        ?array $tokens,
        bool $isSynthetic,
    ): void {
        try {
            $rateVersion = config('pharmasis_billing.rate_version');
            $cost = $this->estimateCostMinor($modelId, $tokens);

            UsageEvent::query()->create([
                'user_id' => $user?->id,
                'ledger_entry_id' => $ledgerEntryId,
                'feature_key' => substr($featureKey, 0, 64),
                'provider' => substr($provider, 0, 32),
                'model_id' => $modelId ? substr($modelId, 0, 80) : null,
                'input_tokens' => $tokens['input_tokens'] ?? null,
                'output_tokens' => $tokens['output_tokens'] ?? null,
                'total_tokens' => $tokens['total_tokens'] ?? null,
                'units' => max(0, $units),
                'outcome' => $outcome,
                'enforcement_mode' => $mode,
                'estimated_cost_minor' => $cost['amount_minor'],
                'cost_currency' => $cost['currency'],
                'rate_version' => $cost['amount_minor'] !== null && is_string($rateVersion) ? $rateVersion : null,
                'is_synthetic' => $isSynthetic,
                'occurred_at' => now(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            // Telemetry failure must never poison clinical or main DB transactions.
            Log::warning('UsageGuardService failed to persist usage event', [
                'feature_key' => $featureKey,
                'outcome' => $outcome,
                'error_type' => get_class($e),
            ]);
        }
    }

    private function extractTokens(?array $explicit, mixed $result): ?array
    {
        $raw = $explicit;
        if ($raw === null && is_array($result) && isset($result['usage']) && is_array($result['usage'])) {
            $raw = $result['usage'];
        }
        if (! is_array($raw)) {
            return null;
        }

        $input = isset($raw['prompt_tokens']) ? max(0, (int) $raw['prompt_tokens']) : (isset($raw['input_tokens']) ? max(0, (int) $raw['input_tokens']) : null);
        $output = isset($raw['completion_tokens']) ? max(0, (int) $raw['completion_tokens']) : (isset($raw['output_tokens']) ? max(0, (int) $raw['output_tokens']) : null);
        $total = isset($raw['total_tokens']) ? max(0, (int) $raw['total_tokens']) : (($input !== null || $output !== null) ? (int) ($input ?? 0) + (int) ($output ?? 0) : null);

        if ($input === null && $output === null && $total === null) {
            return null;
        }

        return [
            'input_tokens' => $input,
            'output_tokens' => $output,
            'total_tokens' => $total,
        ];
    }

    private function estimateCostMinor(?string $modelId, ?array $tokens): array
    {
        if ($modelId === null || $tokens === null) {
            return ['amount_minor' => null, 'currency' => null];
        }

        $rate = config("pharmasis_billing.model_rates_minor_per_1k_tokens.{$modelId}");
        if (! is_array($rate) || ! isset($rate['input'], $rate['output'], $rate['currency'])) {
            return ['amount_minor' => null, 'currency' => null];
        }

        $in = (int) ($tokens['input_tokens'] ?? 0);
        $out = (int) ($tokens['output_tokens'] ?? 0);
        $cost = (int) ceil(($in * (int) $rate['input'] + $out * (int) $rate['output']) / 1000);

        return [
            'amount_minor' => max(0, $cost),
            'currency' => strtoupper(substr((string) $rate['currency'], 0, 3)),
        ];
    }
}
