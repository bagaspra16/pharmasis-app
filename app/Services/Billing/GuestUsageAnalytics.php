<?php

namespace App\Services\Billing;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * First-party guest browser metrics only. Never associates with account IDs, IP addresses,
 * device fingerprints, clinical details, search terms or raw cookies. A browser is not a person.
 * This cannot tell whether historical visitors registered on another browser.
 */
final class GuestUsageAnalytics
{
    public function __construct(private GuestTrialService $trial) {}

    private function trackingEnabled(): bool
    {
        // The ordinary test harness deliberately disables operational tracking.
        // Billing-specific tests can opt in inside their rollback-only fixture.
        return (bool) config('pharmasis_billing.guest_analytics_enabled', false);
    }

    private function ready(): bool
    {
        return Schema::hasColumns('billing.guest_trials', ['observed_actions', 'authenticated_at']);
    }

    public function recordSuccessfulUnmeteredAction(Request $request): void
    {
        if (!$this->trackingEnabled() || $request->user() !== null || !$request->hasSession()) return;

        try {
            if (!$this->ready()) return;
            $hash = $this->trial->identity($request);
            DB::transaction(function () use ($hash) {
                $now = now();
                DB::table('billing.guest_trials')->insertOrIgnore([
                    'trial_hash' => $hash, 'consumed' => 0, 'reserved' => 0,
                    'observed_actions' => 0, 'last_seen_at' => $now,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('billing.guest_trials')->where('trial_hash', $hash)
                    ->increment('observed_actions', 1, ['last_seen_at' => $now, 'updated_at' => $now]);
            });
        } catch (\Throwable) {
            // Optional analytics must never break a health feature or reveal request content in logs.
            Log::warning('Guest browser usage analytics unavailable.');
        }
    }

    public function markAuthenticated(Request $request): void
    {
        if (!$this->trackingEnabled()) return;
        $token = $request->cookie('pharmasis_guest_trial');
        if (!is_string($token) || !preg_match('/^[a-zA-Z0-9]{48}$/D', $token)) {
            $token = $request->hasSession() ? $request->session()->get('pharmasis_guest_trial') : null;
        }
        if (!is_string($token) || !preg_match('/^[a-zA-Z0-9]{48}$/D', $token)) return;

        try {
            if (!$this->ready()) return;
            // No account identifier is stored. Preserve the first observed sign-in.
            DB::table('billing.guest_trials')->where('trial_hash', hash('sha256', $token))
                ->whereNull('authenticated_at')->update(['authenticated_at' => now()]);
        } catch (\Throwable) {
            Log::warning('Guest browser sign-in analytics unavailable.');
        }
    }

    private function windowDays(): int
    {
        return 7;
    }

    private function successfulBrowsers()
    {
        $today = now('Asia/Jakarta')->startOfDay();
        return DB::table('billing.guest_trials')
            ->where('last_seen_at', '>=', $today->copy()->subDays($this->windowDays() - 1)->utc())
            ->where('last_seen_at', '<', $today->copy()->addDay()->utc())
            ->where(fn ($q) => $q->where('consumed', '>', 0)->orWhere('observed_actions', '>', 0));
    }

    public function summary(): array
    {
        $data = ['available' => false, 'tracking_enabled' => $this->trackingEnabled(), 'window_days' => $this->windowDays(), 'browsers' => 0,
            'no_sign_in' => 0, 'observed_sign_in' => 0, 'successful_actions' => 0];
        if (!$this->ready()) return $data;

        $row = $this->successfulBrowsers()->selectRaw(
            'COUNT(*) AS browsers, COUNT(*) FILTER (WHERE authenticated_at IS NULL) AS no_sign_in,
             COUNT(*) FILTER (WHERE authenticated_at IS NOT NULL) AS observed_sign_in,
             COALESCE(SUM(consumed + observed_actions), 0) AS successful_actions'
        )->first();

        return array_replace($data, [
            'available' => true, 'browsers' => (int) $row->browsers, 'no_sign_in' => (int) $row->no_sign_in,
            'observed_sign_in' => (int) $row->observed_sign_in, 'successful_actions' => (int) $row->successful_actions,
        ]);
    }

    /** Aggregate-compatible operational directory, restricted to Super Admin view by its route. */
    public function anonymousDirectory(): LengthAwarePaginator
    {
        if (!$this->ready()) {
            return new LengthAwarePaginator([], 0, 20, 1, ['pageName' => 'guest_page']);
        }
        $limit = max(0, (int) config('pharmasis_billing.guest_trial_allowance', 3));
        return $this->successfulBrowsers()->whereNull('authenticated_at')
            ->orderByDesc('last_seen_at')->orderBy('trial_hash')
            ->paginate(20, ['trial_hash', 'consumed', 'reserved', 'observed_actions', 'last_seen_at'], 'guest_page')
            ->withQueryString()->appends('guest', 1)->fragment('guest-browsers')
            ->through(fn ($row) => [
                'label' => 'G-'.strtoupper(substr(hash_hmac('sha256', $row->trial_hash, (string)config('app.key')), 0, 10)),
                'last_seen' => \Illuminate\Support\Carbon::parse($row->last_seen_at, 'UTC')
                    ->setTimezone('Asia/Jakarta')->toDateString(),
                'successful_actions' => (int)$row->consumed + (int)$row->observed_actions,
                'remaining' => $this->trial->enabled() ? max(0, $limit - (int)$row->consumed - (int)$row->reserved) : null,
            ]);
    }
}
