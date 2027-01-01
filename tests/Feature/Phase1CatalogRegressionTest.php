<?php

namespace Tests\Feature;

use App\Models\Drug;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\UsesSyntheticCatalog;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase1CatalogRegressionTest extends TestCase
{
    use DatabaseTransactions, UsesSyntheticCatalog;
    public function test_masterdata_catalog_preserved_and_qualified(): void
    {
        $this->assertSame('masterdata.drugs', (new Drug())->getTable());

        $expected = 16052;
        if ($this->usesSyntheticCatalog()) {
            $this->createSyntheticCatalogDrug();
            $expected = 1;
        }
        $count = DB::connection()->selectOne('SELECT COUNT(*) AS n FROM masterdata.drugs')->n;
        $this->assertSame($expected, (int) $count);
        $this->assertSame($expected, Drug::query()->count());

        // Verify Drug model reads masterdata.drugs even when search_path is identity,public
        $originalPath = DB::connection()->selectOne('SHOW search_path')->search_path;
        try {
            DB::statement('SET search_path TO identity, public');
            $sample = Drug::query()->select('id', 'name')->first();
            $this->assertNotNull($sample);
            $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/i', (string) $sample->id);
        } finally {
            DB::statement("SET search_path TO {$originalPath}");
        }
    }

    public function test_public_catalog_routes_work_without_authentication(): void
    {
        if ($this->usesSyntheticCatalog()) {
            Http::preventStrayRequests();
            $this->createSyntheticCatalogDrug();
        }
        $sample = Drug::query()->select('id')->firstOrFail();

        $this->get('/')->assertOk();
        $this->get('/search?q=aspirin')->assertOk();
        $this->get("/drugs/{$sample->id}")->assertOk();
        $this->get('/interactions')->assertOk();
        $this->get('/api/v1/search/instant?q=as')->assertOk();
    }

    public function test_no_legacy_tables_or_unintended_schemas_created(): void
    {
        $clinicalTables = DB::connection()->select(
            "SELECT table_schema, table_name FROM information_schema.tables WHERE table_schema IN ('clinical', 'billing', 'public') AND table_type = 'BASE TABLE' ORDER BY table_schema, table_name"
        );
        $this->assertSame(['billing.credit_accounts','billing.credit_ledger_entries','billing.guest_trial_operations','billing.guest_trials','billing.outbox_events','billing.payment_orders','billing.plan_entitlements','billing.plans','billing.sales_control','billing.subscriptions','billing.usage_events','billing.webhook_events','clinical.patient_personalizations'], array_map(fn($table)=>$table->table_schema.'.'.$table->table_name,$clinicalTables));
    }
}
