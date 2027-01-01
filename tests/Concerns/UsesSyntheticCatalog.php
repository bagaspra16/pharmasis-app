<?php

namespace Tests\Concerns;

use App\Models\Drug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opt-in, rollback-only fixture for the freshly provisioned release QA database.
 * The real-data integration path still enforces the exact catalog baseline;
 * production is never populated from a QA fixture.
 */
trait UsesSyntheticCatalog
{
    private function usesSyntheticCatalog(): bool
    {
        if (getenv('PHARMASIS_TEST_SYNTHETIC_CATALOG') !== '1') {
            return false;
        }

        $this->assertTrue(app()->environment('testing'));
        $this->assertMatchesRegularExpression('/^pharmasis_qa_[a-z0-9_]+$/', DB::connection()->getDatabaseName());
        $this->assertContains((string) config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost', '::1']);
        $this->assertSame(0, Drug::query()->count(), 'Synthetic catalog requires an empty isolated database.');

        return true;
    }

    private function createSyntheticCatalogDrug(): Drug
    {
        return Drug::create([
            'id' => (string) Str::uuid(),
            'name' => 'QA fixture aspirin',
            'generic_name' => 'QA fixture ingredient',
            'drug_class' => 'Synthetic test class',
            'source' => 'synthetic',
            'alpha_index' => 'q',
            'is_deleted' => false,
        ]);
    }
}
