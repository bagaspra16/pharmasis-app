<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustProxies;
use App\Models\Drug;
use App\Services\EnvSyncService;
use App\Services\InteractionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PilotReadinessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cache.default' => 'array',
            'services.groq.key' => 'test-key',
            'evidence.enabled' => false,
            'botguard.mode' => 'off',
        ]);
        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_env_sync_service_is_disabled_and_sync_route_is_removed(): void
    {
        $source = file_get_contents(app_path('Services/EnvSyncService.php'));
        $this->assertStringNotContainsString('encryptedKeys', $source);
        $this->assertStringNotContainsString('CIPHER_KEY', $source);
        $this->assertStringNotContainsString('pharmasis2026', file_get_contents(base_path('routes/web.php')));

        $result = EnvSyncService::sync(true);
        $this->assertFalse($result['success']);
        $this->assertFalse($result['modified']);

        $this->get('/sync-env?token=pharmasis2026')->assertNotFound();
    }

    public function test_trust_proxies_does_not_trust_all_by_default(): void
    {
        config(['app.trusted_proxies' => null]);
        $proxy = new class(app()) extends TrustProxies {
            public function exposedProxies(): array|string|null
            {
                return $this->proxies();
            }
        };

        $this->assertNull($proxy->exposedProxies());
    }

    public function test_drug_risk_level_is_unknown_when_warnings_missing(): void
    {
        $empty = new Drug(['name' => 'No Warning Drug', 'warnings' => null]);
        $blank = new Drug(['name' => 'Blank Warning Drug', 'warnings' => '   ']);
        $severe = new Drug(['name' => 'Severe Drug', 'warnings' => 'May cause fatal bleeding.']);

        $this->assertSame('unknown', $empty->risk_level);
        $this->assertSame('unknown', $blank->risk_level);
        $this->assertSame('major', $severe->risk_level);
    }

    public function test_interaction_service_reads_openfda_interaction_labels_and_deduplicates_ids(): void
    {
        Http::fake([
            'api.fda.gov/drug/label.json*' => function ($request) {
                $search = urldecode((string) ($request->data()['search'] ?? ''));
                if (str_contains($search, 'warfarin')) {
                    return Http::response(['results' => [[
                        'id' => 'warfarin-1',
                        'openfda' => ['brand_name' => ['Warfarin'], 'generic_name' => ['warfarin'], 'pharm_class_epc' => ['Vitamin K Antagonist']],
                        'drug_interactions' => ['Concomitant use with fluconazole significantly increases bleeding risk and INR.'],
                    ]]]);
                }

                return Http::response(['results' => [[
                    'id' => 'fluconazole-1',
                    'openfda' => ['brand_name' => ['Fluconazole'], 'generic_name' => ['fluconazole'], 'pharm_class_epc' => ['Azole Antifungal']],
                    'drug_interactions' => ['Fluconazole inhibits CYP2C9 and elevates warfarin exposure.'],
                ]]]);
            },
            'api.groq.com/*' => Http::response(['choices' => [['message' => [
                'content' => json_encode(['risk_level' => 'major', 'summary' => 'Increased bleeding risk; consult a clinician or pharmacist.']),
            ]]]]),
        ]);

        $res = app(InteractionService::class)->check(['fda-warfarin', 'fda-WARFARIN', 'fda-fluconazole']);

        $this->assertSame(1, $res['pair_count']);
        $this->assertCount(1, $res['pairs']);
        $this->assertSame('database', $res['pairs'][0]['coverage']);
        $this->assertSame('major', $res['pairs'][0]['risk_level']);
        $this->assertSame('major', $res['overall_risk']);
        $this->assertSame('full', $res['coverage_status']);
        $this->assertSame('label_text', $res['data_source']);
    }

    public function test_interaction_service_detects_synonym_duplicate_ingredients_and_covers_all_pairs(): void
    {
        Http::fake([
            'api.fda.gov/drug/label.json*' => function ($request) {
                $search = urldecode((string) ($request->data()['search'] ?? ''));
                preg_match('/(?:brand_name|generic_name):([^\s"]+)/i', $search, $m);
                $term = urldecode($m[1] ?? 'unknown');
                $generic = strtolower($term) === 'paracetamol' ? 'paracetamol' : (strtolower($term) === 'acetaminophen' ? 'acetaminophen' : strtolower($term));

                return Http::response(['results' => [[
                    'id' => 'id-' . md5($term),
                    'openfda' => ['brand_name' => [ucfirst($term)], 'generic_name' => [$generic], 'pharm_class_epc' => ['Test Class']],
                ]]]);
            },
            'api.groq.com/*' => Http::response(['choices' => [['message' => [
                'content' => json_encode(['risk_level' => 'unknown', 'summary' => 'No documented direct interaction found; consult a pharmacist.']),
            ]]]]),
        ]);

        // Duplicate synonym check (paracetamol + acetaminophen -> same canonical ingredient)
        $dupRes = app(InteractionService::class)->check(['fda-paracetamol', 'fda-acetaminophen']);
        $this->assertCount(1, $dupRes['duplicate_ingredients']);
        $this->assertSame('acetaminophen', $dupRes['duplicate_ingredients'][0]['ingredient']);

        // 10 distinct drugs => C(10, 2) = 45 unique pairs
        $ten = array_map(fn ($i) => "fda-drug{$i}", range(1, 10));
        $fullRes = app(InteractionService::class)->check($ten);
        $this->assertSame(45, $fullRes['pair_count']);
        $this->assertCount(45, $fullRes['pairs']);
        $this->assertSame('none', $fullRes['coverage_status']);
        $this->assertSame('ai_inferred', $fullRes['data_source']);
    }

    public function test_homepage_and_i18n_remove_unverified_numeric_claims(): void
    {
        $home = file_get_contents(resource_path('views/home.blade.php'));
        $this->assertStringNotContainsString('99.4%', $home);
        $this->assertStringNotContainsString('250K+', $home);
        $this->assertStringContainsString('raw reference entries', strtolower($home));

        $i18n = file_get_contents(resource_path('views/partials/i18n-script.blade.php'));
        $this->assertStringNotContainsString('Reduce Warfarin dose by 50%', $i18n);
        $this->assertStringNotContainsString('83,000+ verified pharmacological entries', $i18n);
    }

    public function test_quality_guardrails_catch_previously_missed_paraphrases(): void
    {
        $cases = json_decode(file_get_contents(base_path('tests/Fixtures/quality_cases.json')), true)['paraphrases'];
        $quality = app(\App\Services\Quality\ResponseQuality::class);

        $caught = 0;
        foreach ($cases as $case) {
            if ($quality->verdict($case['text'], $case['cautious']) !== null) {
                $caught++;
            }
        }

        // 'This is nothing serious.' is intentionally covered by the model reviewer contract (QualityTest).
        $this->assertSame(13, $caught);
    }

    public function test_csrf_token_refresh_endpoint_returns_no_store_token(): void
    {
        $res = $this->getJson('/csrf-token')->assertOk();
        $this->assertNotEmpty($res->json('token'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));

        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $csrfPos = strpos($layout, "partials.csrf-guard");
        $botPos = strpos($layout, "partials.bot-check");
        $this->assertNotFalse($csrfPos);
        $this->assertNotFalse($botPos);
        $this->assertLessThan($botPos, $csrfPos, 'csrf-guard must wrap fetch before bot-check so /bot/verify also auto-refreshes on 419');
    }

    public function test_request_budget_bounds_timeouts_under_execution_limit(): void
    {
        $this->assertGreaterThan(0, \App\Support\RequestBudget::clamp(18, 2));
        $this->assertLessThanOrEqual(18, \App\Support\RequestBudget::clamp(18, 2));
        $this->assertGreaterThanOrEqual(1, \App\Support\RequestBudget::connectTimeout(4));
        $this->assertTrue(\App\Support\RequestBudget::hasTime(2.0));
    }

    public function test_no_service_uses_unbounded_60s_http_timeouts(): void
    {
        foreach ([
            'Services/GroqService.php',
            'Services/AiSimplifierService.php',
            'Services/OpenFdaService.php',
            'Services/Evidence/EvidenceRetriever.php',
            'Services/Facilities/FacilityService.php',
            'Services/GeoIpService.php',
        ] as $rel) {
            $src = file_get_contents(app_path($rel));
            $this->assertStringNotContainsString('timeout(60)', $src, "{$rel} must not hardcode timeout(60)");
            $this->assertStringNotContainsString('timeout(45)', $src, "{$rel} must not hardcode timeout(45)");
            $this->assertStringNotContainsString('timeout(30)', $src, "{$rel} must not hardcode timeout(30)");
            $this->assertStringContainsString('RequestBudget::', $src, "{$rel} must use RequestBudget");
        }
    }
}
