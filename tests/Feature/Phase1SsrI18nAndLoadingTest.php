<?php

namespace Tests\Feature;

use App\Services\UiTranslationService;
use Tests\TestCase;

class Phase1SsrI18nAndLoadingTest extends TestCase
{
    public function test_homepage_uses_precompiled_assets_and_preferred_intake_before_hydration(): void
    {
        $html = $this->get('/?lang=id')->assertOk()->getContent();
        $this->assertStringContainsString('css/pharmasis-ui.css', $html);
        $this->assertStringContainsString('js/vendor/alpine.min.js', $html);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
        $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/alpinejs', $html);
        $this->assertMatchesRegularExpression('/x-show="activeTab === \'voice\'" x-cloak/', $html);
        $this->assertMatchesRegularExpression('/x-show="activeTab === \'text\'" x-cloak/', $html);
        $this->assertMatchesRegularExpression('/x-show="activeTab === \'search\'" x-cloak/', $html);
        $this->assertStringContainsString('data-home-input-mode', $html);
        $this->assertStringContainsString('pharmasis.preferredInputMode', $html);
        foreach (['text','voice','search'] as $mode) {
            $this->assertStringContainsString("selectInputMode('".$mode."')", $html);
            $this->assertStringContainsString('mc-home-skeleton-panel mc-home-skeleton-'.$mode.'" data-mode="'.$mode.'"', $html);
        }
        $this->assertStringNotContainsString('mc-initial-selected', $html);
        $this->assertStringContainsString('mc-home-skeleton', $html);
        $this->assertStringContainsString('data-home-booting', $html);
        $this->assertStringContainsString('setTimeout(release, 3000)', $html);
        $this->assertFileExists(public_path('css/pharmasis-ui.css'));
        $this->assertFileExists(public_path('js/vendor/alpine.min.js'));
    }

    public function test_ui_translation_service_loads_all_11_locales_and_loading_keys(): void
    {
        $service = app(UiTranslationService::class);
        $locales = config('pharmasis_identity.locales', []);
        $this->assertCount(11, $locales);

        $requiredKeys = [
            'nav_facilities',
            'nav_interactions',
            'nav_browse',
            'nav_sign_in',
            'nav_account',
            'nav_search_placeholder',
            'nav_search_mobile',
            'footer_tagline',
            'footer_disclaimer',
            'loading_navigating',
            'loading_signing_in',
            'loading_creating_account',
            'loading_saving',
            'loading_sending',
            'loading_searching',
            'loading_submitting',
        ];

        foreach ($locales as $code) {
            $dict = $service->forLocale($code);
            foreach ($requiredKeys as $key) {
                $this->assertArrayHasKey($key, $dict, "Missing {$key} in {$code}");
                $this->assertNotSame('', trim((string) $dict[$key]), "Empty {$key} in {$code}");
            }
        }
    }

    public function test_initial_html_eliminates_english_flash_for_all_11_locales_and_rtl(): void
    {
        $service = app(UiTranslationService::class);
        $locales = config('pharmasis_identity.locales', []);

        foreach ($locales as $code) {
            $dict = $service->forLocale($code);
            $expectedDir = $code === 'ar' ? 'rtl' : 'ltr';

            $response = $this->withUnencryptedCookie('pharmasis_lang', $code)
                ->get(route('home'))
                ->assertOk();

            $html = $response->getContent();
            $this->assertStringContainsString('lang="' . $code . '"', $html);
            $this->assertStringContainsString('dir="' . $expectedDir . '"', $html);
            $this->assertStringContainsString('data-ssr-locale="' . $code . '"', $html);

            // Slice <nav> to confirm initial server HTML already renders localized nav & placeholder (no JS needed).
            $navStart = strpos($html, 'id="nav-shell"');
            $navEnd = strpos($html, '</nav>', (int) $navStart);
            $nav = substr($html, (int) $navStart, (int) $navEnd - (int) $navStart);

            $this->assertStringContainsString($dict['nav_facilities'], $nav, "nav_facilities not SSR-localized for {$code}");
            $this->assertStringContainsString($dict['nav_interactions'], $nav, "nav_interactions not SSR-localized for {$code}");
            $this->assertStringContainsString($dict['nav_browse'], $nav, "nav_browse not SSR-localized for {$code}");
            $this->assertStringContainsString($dict['nav_sign_in'], $nav, "nav_sign_in not SSR-localized for {$code}");
            $this->assertStringContainsString(
                'placeholder="' . htmlspecialchars($dict['nav_search_placeholder'], ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"',
                $nav,
                "nav_search_placeholder not SSR-localized for {$code}"
            );

            // For non-English locales, hardcoded English must not flash when the locale has a distinct translation.
            $en = $service->forLocale('en');
            if ($dict['nav_facilities'] !== $en['nav_facilities']) {
                $this->assertStringNotContainsString('>Facilities<', $nav);
            }
            if ($dict['nav_interactions'] !== $en['nav_interactions']) {
                $this->assertStringNotContainsString('>Interactions<', $nav);
            }
            if ($dict['nav_browse'] !== $en['nav_browse']) {
                $this->assertStringNotContainsString('>Browse<', $nav);
            }

            // Ensure <script> blocks were not corrupted.
            $this->assertStringContainsString('const PHARMASIS_TRANSLATIONS = {', $html);
            $this->assertStringContainsString('window.PharmasisI18n = {', $html);
        }
    }

    public function test_lang_query_param_persists_cookie_and_renders_immediately(): void
    {
        $response = $this->get(route('home', ['lang' => 'ja']))
            ->assertOk()
            ->assertPlainCookie('pharmasis_lang', 'ja');

        $html = $response->getContent();
        $this->assertStringContainsString('lang="ja"', $html);
        $this->assertStringContainsString('data-ssr-locale="ja"', $html);
        $this->assertStringContainsString('医療施設', $html);
        $this->assertStringContainsString('サインイン', $html);
    }

    public function test_loading_feedback_renders_on_public_and_auth_layouts_with_a11y_and_reduced_motion(): void
    {
        foreach ([route('home'), route('login'), route('register')] as $url) {
            $html = $this->withUnencryptedCookie('pharmasis_lang', 'id')
                ->get($url)
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('id="pharmasis-nav-progress"', $html);
            $this->assertStringContainsString('id="pharmasis-loading-live"', $html);
            $this->assertStringContainsString('aria-live="polite"', $html);
            $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
            $this->assertStringContainsString('window.addEventListener(\'pageshow\', done)', $html);
            $this->assertStringContainsString('Sedang masuk…', $html);
        }
    }
    public function test_full_page_labels_use_the_real_locale_before_javascript(): void
    {
        $service = app(UiTranslationService::class);
        $all = $service->all();
        $cases = [
            ['drugs.search', 'catalog', 'data-catalog-i18n="heading"'],
            ['interactions.index', 'interactions', "x-text=\"t('heading')\""],
            ['facilities.index', 'facilities', 'x-text="u.heading"'],
        ];
        $keys = [
            'voice_review_title', 'voice_review_desc', 'voice_rerecord_btn',
            'voice_review_urgent_warn', 'voice_confirm_start', 'ctx_summary_label',
            'redflag_confirm_title', 'redflag_confirm_btn', 'redflag_undo_btn',
            'catalog_source_label', 'catalog_source_limited', 'catalog_source_caution',
            'catalog_source_empty', 'catalog_source_retry', 'catalog_toast_title',
            'catalog_toast_fallback', 'catalog_toast_unavailable',
            'mc_return_assessment', 'mc_facts_brief',
        ];
        foreach (config('pharmasis_identity.locales') as $lang) {
            foreach ($keys as $key) {
                $this->assertNotEmpty($all[$lang][$key] ?? null, "{$lang}: {$key}");
            }
            foreach ($cases as [$route, $page, $binding]) {
                $dict = $service->pageForLocale($page, $lang);
                $this->assertNotEmpty($dict['heading'] ?? null);
                $html = $this->withUnencryptedCookie('pharmasis_lang', $lang)->get(route($route))->assertOk()->getContent();
                $this->assertStringContainsString($binding . '>' . e($dict['heading']), $html);
                if ($lang !== 'en') {
                    $this->assertNotSame($service->pageForLocale($page, 'en')['heading'], $dict['heading']);
                }
            }
        }
    }


}
