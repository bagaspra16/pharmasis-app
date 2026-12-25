<?php

namespace Tests\Feature;

use App\Services\DrugSearchService;
use App\Services\OpenFdaService;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class OfficialContactTest extends TestCase
{
    public function test_public_pages_show_official_contact_links(): void
    {
        $this->mock(DrugSearchService::class, function ($mock) {
            $mock->shouldReceive('getFeatured')->once()->andReturn(new Collection());
            $mock->shouldReceive('getAlphaIndex')->once()->andReturn([]);
        });
        $this->mock(OpenFdaService::class)->shouldNotReceive('popular');

        foreach (['/', '/interactions'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('href="mailto:teampharmasis@gmail.com"', false)
                ->assertSee('href="https://www.instagram.com/pharmasis.ai/"', false)
                ->assertSee('href="https://www.linkedin.com/company/pharmasis-ai/"', false)
                ->assertSee('rel="noopener noreferrer"', false)
                ->assertSee('data-i18n="footer_contact"', false)
                ->assertSee('@pharmasis.ai')
                ->assertSee('Kontak & media sosial', false);
        }
    }
}
