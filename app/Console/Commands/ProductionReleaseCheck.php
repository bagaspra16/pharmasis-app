<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Read-only release gate. Never print credentials or run migrations. */
final class ProductionReleaseCheck extends Command
{
    protected $signature = 'pharmasis:release-check {--phase=post : pre before additive migrations; post after migrations}';
    protected $description = 'Validate the production preview configuration, PostgreSQL and release schema without modifying them';

    public function handle(): int
    {
        $phase = $this->option('phase');
        if (!in_array($phase, ['pre', 'post'], true)) {
            $this->error('Invalid phase; use pre or post.');
            return self::FAILURE;
        }
        $checks = [
            'APP_ENV is production' => app()->environment('production') && config('app.env') === 'production',
            'Debug disabled' => config('app.debug') === false,
            'HTTPS application URL' => parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https',
            'HTTPS forced' => config('app.force_https') === true,
            'APP_KEY configured' => trim((string) config('app.key')) !== '',
            'Secure encrypted sessions' => config('session.secure') === true && config('session.encrypt') === true,
            'No trust-all proxies' => !in_array(config('app.trusted_proxies'), ['*', '**'], true),
            'No local Sanctum domains' => !collect(config('sanctum.stateful',[]))->contains(fn($domain)=>preg_match('/^(localhost|127\.0\.0\.1|\[?::1\]?)(?::\d+)?$/i', (string)$domain)===1),
            'PostgreSQL driver' => config('database.default') === 'pgsql' && extension_loaded('pdo_pgsql'),
            'Billing purchases disabled' => config('pharmasis_billing.purchases_enabled') === false,
            'Billing enforcement disabled' => config('pharmasis_billing.enforcement_enabled') === false,
            'Guest trial enforcement disabled' => config('pharmasis_billing.guest_trial_enabled') === false,
            'Payment gateway stub only' => config('pharmasis_billing.payment.mode') === 'stub' && config('pharmasis_billing.payment.midtrans.enabled') === false && config('pharmasis_billing.payment.midtrans.is_production') === false,
        ];
        // Never inspect or print any connection secrets. Do not query non-production databases.
        if ($checks['APP_ENV is production'] && $checks['PostgreSQL driver']) {
            try {
                $checks['Database accessible'] = (int) DB::selectOne('SELECT 1 AS ok')->ok === 1;
                foreach (['identity','ops','clinical','billing','masterdata'] as $schema) {
                    $checks['Schema '.$schema.' exists'] = (int) DB::selectOne('SELECT CASE WHEN EXISTS (SELECT 1 FROM information_schema.schemata WHERE schema_name = ?) THEN 1 ELSE 0 END AS ok',[$schema])->ok === 1;
                }
                $checks['Existing medicine catalog present'] = DB::selectOne("SELECT to_regclass('masterdata.drugs') AS name")->name !== null;
                if ($phase === 'post') {
                    foreach (['identity.users','identity.auth_identities','identity.password_reset_tokens','identity.clinician_profiles','identity.clinician_verifications','ops.audit_events','ops.ai_conversation_turns','clinical.patient_personalizations','billing.plans','billing.plan_entitlements','billing.subscriptions','billing.credit_accounts','billing.credit_ledger_entries','billing.usage_events','billing.payment_orders','billing.webhook_events','billing.outbox_events','billing.guest_trials','billing.guest_trial_operations'] as $table) {
                        $checks['Table '.$table.' exists'] = DB::selectOne('SELECT to_regclass(?) AS name',[$table])->name !== null;
                    }
                    if ($checks['Table identity.users exists']) {
                        $checks['No local demo accounts'] = !DB::table('identity.users')->whereRaw('LOWER(email) LIKE ?', ['%@pharmasis.test'])->exists();
                    }
                    if ($checks['Table billing.plans exists']) {
                        $checks['No Sandbox plans in production'] = !DB::table('billing.plans')->where('code','like','sandbox_%')->exists();
                    }
                    if ($checks['Table billing.subscriptions exists']) {
                        $checks['No synthetic subscriptions in production'] = !DB::table('billing.subscriptions')->where('is_synthetic',true)->exists();
                    }
                    if ($checks['Table billing.usage_events exists']) {
                        $checks['No synthetic usage in production'] = !DB::table('billing.usage_events')->where('is_synthetic',true)->exists();
                    }
                    if ($checks['Table billing.payment_orders exists']) {
                        $checks['No test orders in production'] = !DB::table('billing.payment_orders')->where('is_sandbox',true)->orWhere('is_synthetic',true)->exists();
                    }
                }
            } catch (\Throwable) {
                $checks['Database inspection completed'] = false;
            }
        } else {
            $checks['Production database inspection permitted'] = false;
        }
        foreach ($checks as $label => $ok) {
            $ok ? $this->line('PASS '.$label) : $this->error('FAIL '.$label);
        }
        if (in_array(false, $checks, true)) {
            $this->error('STOP: release preconditions not satisfied. No changes made.');
            return self::FAILURE;
        }
        $this->info('Configuration/schema gate passed. Clinical, legal, infrastructure and live-payment approval are separate gates.');
        return self::SUCCESS;
    }
}
