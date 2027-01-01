<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Services\DrugSearchService;
use App\Services\OpenFdaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class MedicineReferenceDisplayRenderTest extends TestCase
{
    public function test_production_like_homepage_renders_clean_reference_previews_and_no_private_contributors(): void
    {
        Http::preventStrayRequests();
        $valid = json_encode(['<h2 class="source">Reference heading</h2>', '<p>Quoted "source" text.</p>']);
        $overescaped = str_replace(chr(92).'"', str_repeat(chr(92), 2).'"', $valid);
        $fixture = new Drug(['id'=>'synthetic-reference-a','name'=>'Synthetic reference A','generic_name'=>'Synthetic ingredient','drug_class'=>'Synthetic class','uses'=>$overescaped,'source'=>'synthetic']);
        $broken = new Drug(['id'=>'synthetic-reference-b','name'=>'Synthetic reference B','generic_name'=>'Synthetic ingredient','drug_class'=>'Synthetic class','uses'=>'["Unparseable legacy text','source'=>'synthetic']);
        $this->mock(DrugSearchService::class, function ($mock) use ($fixture,$broken) {
            $mock->shouldReceive('getFeatured')->once()->andReturn(new Collection([$fixture,$broken]));
            $mock->shouldReceive('getAlphaIndex')->once()->andReturn(['s']);
        });
        $this->mock(OpenFdaService::class)->shouldNotReceive('popular');
        $this->app->instance('env', 'production');
        config(['app.env'=>'production', 'healthcare_partners.contributors'=>[
            ['name'=>'Unapproved private fixture','role_key'=>'contributor_private','publication_approved'=>false,'local_preview'=>true],
        ], 'healthcare_partners.supporters'=>[]]);
        try {
            $response = $this->get('/?lang=en')->assertOk()->assertDontSee('Unapproved private fixture');
            $html = $response->getContent();
            $this->assertStringContainsString('id="healthcare-partnerships"', $html);
            foreach (['Puskesmas Cikarang','Groq','WebMD','openFDA','DomaiNesia'] as $name) $this->assertStringContainsString($name, $html);
            $this->assertStringContainsString('no formal partnership or endorsement implied.', $html);
            $this->assertStringContainsString('Social-project demo &amp; staff feedback · 22 July 2026', $html);
            $this->assertStringContainsString('class="pharma-contributor-role sr-only"', $html);
            $this->assertStringContainsString('Collaborations &amp; contributors', $html);
            $this->assertStringNotContainsString('data-i18n="partner_supported"', $html);
            $this->assertStringNotContainsString('pharma-contributor-logo" src=', $html);
            $this->assertStringNotContainsString('private-design/contributor-logos', $html);
            $this->assertStringNotContainsString('Unparseable legacy text', $html);
            $document = new \DOMDocument();
            $previous = libxml_use_internal_errors(true);
            try { $document->loadHTML($html); } finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
            $xpath = new \DOMXPath($document);
            $excerpts = [];
            foreach($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " med-card__excerpt ")]') as $node) $excerpts[] = trim($node->textContent);
            $this->assertCount(4,$excerpts);
            $this->assertContains('Reference heading Quoted "source" text.',$excerpts);
            $this->assertContains('Clinical monograph details available upon inspection.',$excerpts);
        } finally {
            $this->app->instance('env','testing');
            config(['app.env'=>'testing']);
        }
    }
}
