<?php

namespace Tests\Feature;

use App\Services\DrugSearchService;
use App\Services\OpenFdaService;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class CatalogSourceStatusTest extends TestCase
{
    public function test_healthy_catalog_does_not_render_offline_toast(): void
    {
        $this->mock(DrugSearchService::class, function ($mock) {
            $mock->shouldReceive('getFeatured')->once()->andReturn(new Collection());
            $mock->shouldReceive('getAlphaIndex')->once()->andReturn([]);
        });
        $this->mock(OpenFdaService::class)->shouldNotReceive('popular');

        $this->get('/')->assertOk()->assertDontSee('data-catalog-toast', false)
            ->assertDontSee('data-catalog-source-status', false);
    }

    public function test_home_discloses_fallback_and_retains_status_after_toast(): void
    {
        $this->mock(DrugSearchService::class)->shouldReceive('getFeatured')->once()
            ->andThrow(new \RuntimeException('Synthetic unavailable catalog'));
        $this->mock(OpenFdaService::class)->shouldReceive('popular')->once()
            ->andReturn([['name' => 'Synthetic reference', 'slug' => 'synthetic-reference']]);

        $this->get('/')->assertOk()->assertSee('data-catalog-toast', false)
            ->assertSee('data-catalog-source-status', false)
            ->assertSee('data-i18n="catalog_source_label"', false)->assertSee('Synthetic reference')
            ->assertSee('5000', false)->assertDontSee('OpenFDA Data Mode.');
    }

    public function test_empty_fallback_is_not_presented_as_available(): void
    {
        $this->mock(DrugSearchService::class)->shouldReceive('getFeatured')->once()
            ->andThrow(new \RuntimeException('Synthetic unavailable catalog'));
        $this->mock(OpenFdaService::class)->shouldReceive('popular')->once()->andReturn([]);

        $this->get('/')->assertOk()->assertSee('data-i18n="catalog_toast_unavailable"', false)
            ->assertSee('data-i18n="catalog_source_empty"', false)->assertDontSee('data-i18n="catalog_source_label"', false);
    }

    public function test_search_counts_actual_fallback_entries(): void
    {
        $this->mock(DrugSearchService::class)->shouldReceive('search')->once()
            ->andThrow(new \RuntimeException('Synthetic unavailable catalog'));
        $this->mock(OpenFdaService::class)->shouldReceive('search')->once()
            ->andReturn([['name' => 'Synthetic reference', 'slug' => 'synthetic-reference']]);

        $this->get('/search?q=synthetic')->assertOk()->assertSee('1 reference matches returned')
            ->assertSee('data-i18n="catalog_source_label"', false)->assertSee('Synthetic reference')
            ->assertDontSee('Search results cannot be loaded right now.');
    }
}
