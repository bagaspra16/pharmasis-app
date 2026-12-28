<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Read-only release gate. Never print credentials or run migrations. */
final class ProductionReleaseCheck extends Command
{
    protected $signature = 'pharmasis:release-check {--phase=post : pre before additive migrations; post after migrations} {--live : verify explicitly approved live payment configuration} {--stage-live : verify production credentials with sales and usage enforcement disabled}';
    protected $description = 'Validate the production preview configuration, PostgreSQL and release schema without modifying them';

    public function handle(): int
    {
        $phase = $this->option('phase');
        $live=(bool)$this->option('live');
        $stageLive=(bool)$this->option('stage-live');
        if ($live && $stageLive) { $this->error('Choose live or stage-live, not both.'); return self::FAILURE; }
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
            'Billing purchases disabled' => !$live && config('pharmasis_billing.purchases_enabled') === false,
            'Billing enforcement disabled' => config('pharmasis_billing.enforcement_enabled') === false,
            'Guest trial enforcement disabled' => config('pharmasis_billing.guest_trial_enabled') === false,
            'Payment gateway stub only' => config('pharmasis_billing.payment.mode') === 'stub' && config('pharmasis_billing.payment.midtrans.enabled') === false && config('pharmasis_billing.payment.midtrans.is_production') === false,
        ];
        if ($stageLive) {
            unset($checks['Payment gateway stub only'], $checks['Guest trial enforcement disabled']);
            $checks['Guest allowance matches approved three uses'] = (int)config('pharmasis_billing.guest_trial_allowance') === 3;
            $checks['Production credentials staged; paid sales and account enforcement off'] = app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->isLiveConfigured()
                && !app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout();
        }
        if ($live) {
            unset($checks['Billing purchases disabled'],$checks['Billing enforcement disabled'],$checks['Guest trial enforcement disabled'],$checks['Payment gateway stub only']);
            $checks['Production Midtrans infrastructure configured (dashboard attestation required for sales)'] = app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->deploymentReady();
            $checks['Free and guest allowances match approved plan'] = (int)collect(config('pharmasis_billing.plans'))->firstWhere('code','free')['monthly_credit_allowance']===5
                && config('pharmasis_billing.guest_trial_allowance')===3;
            $checks['Paid package catalog matches approved prices'] = config('pharmasis_billing.live_packages')===[
                'plus'=>['amount_minor'=>19000,'credits'=>20,'currency'=>'IDR'],
                'plus_max'=>['amount_minor'=>29000,'credits'=>40,'currency'=>'IDR']];
            $checks['Live payment release requires post-migration phase'] = $phase==='post';
        }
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
                    if (($live || $stageLive) && $checks['Table billing.payment_orders exists']) {
                        $checks['Operational readiness fields present'] = (int) DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.columns WHERE table_schema='billing' AND table_name='sales_control' AND column_name IN ('attested_at','attestation_fingerprint','metering_started_at')")->n===3;
                        $checks['Sales control table and default row present'] = DB::selectOne("SELECT to_regclass('billing.sales_control') AS name")->name!==null && DB::table('billing.sales_control')->where('id',1)->exists();
                        $checks['Live reconciliation fields present'] = (int) DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.columns WHERE table_schema='billing' AND table_name='payment_orders' AND column_name IN ('checkout_url','activated_at','review_reason','last_status_checked_at')")->n===4;
                        $checks['Unique live pending order index present'] = DB::selectOne("SELECT to_regclass('billing.uq_billing_live_open_order') AS name")->name!==null;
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
