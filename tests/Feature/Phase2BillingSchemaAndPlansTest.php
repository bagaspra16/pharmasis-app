<?php

namespace Tests\Feature;

use App\Models\Billing\CreditAccount;
use App\Models\Billing\Plan;
use App\Models\User;
use App\Services\Billing\PlanCatalogService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Concerns\UsesSyntheticCatalog;

class Phase2BillingSchemaAndPlansTest extends TestCase
{
    use DatabaseTransactions, UsesSyntheticCatalog;

    public function test_billing_schema_tables_and_catalog_are_intact(): void
    {
        $tables = DB::select(
            "SELECT table_name FROM information_schema.tables WHERE table_schema = 'billing' AND table_type = 'BASE TABLE' ORDER BY table_name"
        );
        $names = array_column($tables, 'table_name');

        foreach ([
            'credit_accounts',
            'credit_ledger_entries',
            'outbox_events',
            'payment_orders',
            'plan_entitlements',
            'plans',
            'subscriptions',
            'usage_events',
            'webhook_events',
        ] as $expected) {
            $this->assertContains($expected, $names, "Missing billing.{$expected} table.");
        }

        // The ordinary integration test retains the exact real catalog baseline.
        // A fresh isolated QA database uses one rollback-only synthetic row.
        $expected = 16052;
        if ($this->usesSyntheticCatalog()) {
            $fixture = $this->createSyntheticCatalogDrug();
            $expected = 1;
            app(PlanCatalogService::class)->syncFromConfig();
            $this->assertSame($fixture->name, \App\Models\Drug::findOrFail($fixture->id)->name);
        }
        $count = (int) DB::selectOne('SELECT COUNT(*) AS n FROM masterdata.drugs')->n;
        $this->assertSame($expected, $count);
    }

    public function test_server_plan_catalog_defaults_are_safe_preview_placeholders(): void
    {
        $this->assertFalse((bool) config('pharmasis_billing.enforcement_enabled'));
        $this->assertFalse((bool) config('pharmasis_billing.purchases_enabled'));

        app(PlanCatalogService::class)->syncFromConfig();

        $free = Plan::query()->where('code', 'free')->where('version', 1)->firstOrFail();
        $premium = Plan::query()->where('code', 'premium')->where('version', 1)->firstOrFail();
        $admin = Plan::query()->where('code', 'admin_internal')->where('version', 1)->firstOrFail();

        $this->assertTrue($free->is_preview);
        $this->assertFalse($free->is_purchasable);
        $this->assertNull($free->price_minor);

        $this->assertTrue($premium->is_preview);
        $this->assertFalse($premium->is_purchasable);
        $this->assertNull($premium->price_minor);

        $this->assertTrue($admin->is_internal);
        $this->assertFalse($admin->is_purchasable);

        // Essential reference & emergency features remain free across every plan.
        foreach ([$free, $premium, $admin] as $plan) {
            foreach (['drug_reference', 'emergency_triage', 'interactions_core', 'facilities_lookup'] as $key) {
                $ent = $plan->entitlements()->where('feature_key', $key)->firstOrFail();
                $this->assertTrue($ent->is_enabled);
                $this->assertTrue($ent->is_essential_free);
                $this->assertSame(0, $ent->credit_cost);
            }
        }
    }

    public function test_postgresql_check_constraints_reject_negative_balance(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);
        CreditAccount::query()->create([
            'user_id' => $user->id,
            'available_units' => -1,
            'reserved_units' => 0,
            'lifetime_granted_units' => 0,
            'lifetime_consumed_units' => 0,
            'period_start' => now(),
        ]);
    }
}
