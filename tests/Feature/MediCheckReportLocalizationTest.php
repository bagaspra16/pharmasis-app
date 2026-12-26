<?php

namespace Tests\Feature;

use Tests\TestCase;

class MediCheckReportLocalizationTest extends TestCase
{
    public function test_every_report_label_is_present_in_all_eleven_locales(): void
    {
        $catalog = json_decode(file_get_contents(resource_path('report-ui-localized.json')), true, 512, JSON_THROW_ON_ERROR);
        $languages = ['en', 'id', 'ja', 'es', 'zh', 'ar', 'fr', 'de', 'ko', 'pt', 'ru'];
        $this->assertEqualsCanonicalizing($languages, array_keys($catalog));
        $keys = array_keys($catalog['en']);
        $this->assertGreaterThanOrEqual(58, count($keys));
        foreach ($languages as $language) {
            $this->assertEqualsCanonicalizing($keys, array_keys($catalog[$language]), $language);
            foreach ($keys as $key) {
                $this->assertIsString($catalog[$language][$key], "$language / $key");
                $this->assertNotSame('', trim($catalog[$language][$key]), "$language / $key");
            }
            if ($language !== 'en') {
                foreach (['report_document_notice', 'report_clinician_notice', 'report_no_evidence', 'report_perspective_error', 'report_status_unverified', 'result_disclaimer'] as $key) {
                    $this->assertNotSame($catalog['en'][$key], $catalog[$language][$key], "$language / $key falls back to English");
                }
            }
        }
    }

    public function test_report_catalog_is_merged_into_the_public_i18n_engine(): void
    {
        $html = view('partials.i18n-script')->render();
        $this->assertStringContainsString('const reportUiTranslations = ', $html);
        $this->assertStringContainsString('Object.entries(reportUiTranslations).forEach', $html);
        $this->assertStringContainsString('"report_document_notice"', $html);
        $this->assertStringContainsString('"report_clinician_notice"', $html);
        $this->assertStringContainsString('"report_no_evidence"', $html);
    }

    public function test_share_platform_icons_are_inline_and_render_without_public_assets(): void
    {
        $view = file_get_contents(resource_path('views/partials/hero-medicheck-id.blade.php'));
        $this->assertStringNotContainsString('--platform-icon:url', $view);
        $this->assertStringContainsString("partials.facts-share-platform-icon", $view);
        foreach (['whatsapp','instagram','x','threads','facebook','linkedin','telegram','pinterest','reddit','tiktok'] as $platform) {
            $html = view('partials.facts-share-platform-icon', ['platform'=>$platform])->render();
            $this->assertStringContainsString('<svg class="mc-platform-icon"', $html);
            $this->assertMatchesRegularExpression('/<path d="[^"]{20,}"/', $html, $platform);
            $this->assertStringNotContainsString('http', $html);
        }
    }

}
