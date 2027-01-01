<?php

namespace Tests\Feature;

use App\Services\DrugSearchService;
use App\Services\OpenFdaService;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class ClinicalCaseLocalizationTest extends TestCase
{
    public function test_homepage_renders_localizable_case_cards_and_prefill_handler(): void
    {
        $this->mock(DrugSearchService::class, function ($mock) {
            $mock->shouldReceive('getFeatured')->once()->andReturn(new Collection());
            $mock->shouldReceive('getAlphaIndex')->once()->andReturn([]);
        });
        $this->mock(OpenFdaService::class)->shouldNotReceive('popular');
        $this->get('/?lang=id&partner_preview=1')->assertOk()
            ->assertSee('data-case-key=', false)
            ->assertSee('data-case-field="symptom"', false)
            ->assertSee('pharmasisSelectCase(this)', false)
            ->assertSee('pharmasis:languageChanged', false)
            ->assertSee('Jelajahi skenario gejala', false)
            ->assertDontSee('INTERNAL MOCKUP', false);
    }

    public function test_partnership_preview_does_not_claim_support_without_approval(): void
    {
        config([
            'healthcare_partners.attributions' => [],
            'healthcare_partners.contributors' => [
                ['name' => 'Unapproved Preview Contributor', 'role_key' => 'contributor_puskesmas', 'publication_approved' => false, 'local_preview' => true],
            ],
            'healthcare_partners.supporters' => [
                ['name' => 'Unapproved Example Facility', 'publication_approved' => false],
            ],
        ]);
        $html = view('partials.healthcare-partnerships')->render();
        $this->assertStringNotContainsString('Unapproved Preview Contributor', $html);
        $this->assertStringNotContainsString('data-i18n="contributor_title"', $html);
        $this->assertStringNotContainsString('No partners announced', $html);
        $this->assertStringNotContainsString('Unapproved Example Facility', $html);
        $this->assertStringNotContainsString('Supported by', $html);

        config(['healthcare_partners.supporters' => [
            ['name' => 'Approved Example Facility', 'publication_approved' => true],
            ['name' => 'Pending Example Facility', 'publication_approved' => false],
        ]]);
        $html = view('partials.healthcare-partnerships')->render();
        $this->assertStringContainsString('Supported by', $html);
        $this->assertStringContainsString('Approved Example Facility', $html);
        $this->assertStringNotContainsString('Pending Example Facility', $html);
        $this->assertStringNotContainsString('No partners announced', $html);
        config(['healthcare_partners.contributors' => [
            ['name' => 'Approved Example Contributor', 'role_key' => 'contributor_puskesmas', 'publication_approved' => true],
            ['name' => 'Unapproved Preview Contributor', 'role_key' => 'contributor_puskesmas', 'publication_approved' => false, 'local_preview' => true],
        ]]);
        $this->app->instance('env', 'production');
        try {
            $public = view('partials.healthcare-partnerships')->render();
            $this->assertStringContainsString('Approved Example Contributor', $public);
            $this->assertStringNotContainsString('Unapproved Preview Contributor', $public);
            $this->assertStringContainsString('Approved Example Facility', $public);
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    public function test_all_supported_languages_have_complete_case_fields(): void
    {
        $cases = json_decode(file_get_contents(resource_path('clinical-cases-localized.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(18, $cases);
        foreach ($cases as $title => $localized) {
            foreach (['id','ja','es','zh','ar','fr','de','ko','pt','ru'] as $lang) {
                $this->assertArrayHasKey($lang, $localized, "$title / $lang");
                foreach (['title','specialty','symptom','query'] as $field) {
                    $this->assertNotEmpty($localized[$lang][$field], "$title / $lang / $field");
                }
            }
        }
    }

    public function test_intake_and_architecture_have_complete_locale_catalogs(): void
    {
        $languages = ['en','id','ja','es','zh','ar','fr','de','ko','pt','ru'];
        $intake = json_decode(file_get_contents(resource_path('intake-ui-localized.json')), true, 512, JSON_THROW_ON_ERROR);
        $architecture = json_decode(file_get_contents(resource_path('medicore-architecture-localized.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($languages as $lang) {
            $this->assertSame(array_keys($intake['en']), array_keys($intake[$lang]));
            $this->assertCount(3, $architecture[$lang]);
            foreach (['medi_facts','medi_check','medi_combo'] as $mode) {
                $flow = $architecture[$lang][$mode];
                foreach (['title','summary','sampleInput'] as $key) $this->assertNotEmpty($flow[$key]);
                $this->assertCount(4, $flow['stages']);
                $this->assertCount(2, $flow['outputs']);
                foreach ($flow['stages'] as $stage) {
                    $this->assertNotEmpty($stage['title']);
                    $this->assertNotEmpty($stage['desc']);
                }
                foreach ($flow['outputs'] as $output) {
                    foreach (['title','role','summary','points'] as $key) $this->assertNotEmpty($output[$key]);
                }
            }
        }
    }
}
