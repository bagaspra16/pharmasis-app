<?php

namespace Tests\Feature;

use App\DTOs\DrugDTO;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class ClinicalScenarioLocalizationTest extends TestCase
{
    public function test_scenario_first_paint_is_localized_without_browser_javascript(): void
    {
        $catalog = json_decode(file_get_contents(resource_path('clinical-cases-localized.json')), true);
        $labels = json_decode(file_get_contents(resource_path('clinical-case-ui-localized.json')), true);

        $this->assertCount(11, $labels);
        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);
            $featured = collect([DrugDTO::fromArray([
                'name' => 'Synthetic reference entry',
                'slug' => 'synthetic-reference',
                'uses' => 'UI test only.',
            ])]);
            // Render directly: no catalog or external provider call, no
            // patient information, and no browser-side localization.
            $html = view('home', [
                'featured' => $featured,
                'alphaIndex' => [],
                'dbOffline' => false,
                'fdaMode' => false,
            ])->render();

            $dom = new DOMDocument();
            $previous = libxml_use_internal_errors(true);
            try {
                $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
            $xpath = new DOMXPath($dom);
            $section = $xpath->query('//*[@id="section-conditions"]')->item(0);
            $this->assertNotNull($section);
            $this->assertSame($locale, $section->getAttribute('data-case-locale'));
            $this->assertSame($labels[$locale][1], trim($xpath->query('.//*[@data-case-static="heading"]', $section)->item(0)->textContent));

            $cards = $xpath->query('.//*[@data-case-key]', $section);
            $this->assertCount(12, $cards);
            foreach ($cards as $card) {
                $key = $card->getAttribute('data-case-key');
                $title = trim($xpath->query('.//*[@data-case-field="title"]', $card)->item(0)->textContent);
                $symptom = trim($xpath->query('.//*[@data-case-field="symptom"]', $card)->item(0)->textContent);
                $level = trim($xpath->query('.//*[@data-case-field="severity_label"]', $card)->item(0)->textContent);
                if ($locale === 'id') {
                    $this->assertSame($catalog[$key]['id']['title'], $title);
                    $this->assertSame($catalog[$key]['id']['symptom'], $symptom);
                } else {
                    $this->assertSame($key, $title);
                }
                $this->assertContains($level, array_slice($labels[$locale], 6, 3));
                $this->assertStringContainsString($level, $card->getAttribute('aria-label'));
            }
        }
    }
}
