<?php

namespace Tests\Feature;

use App\Services\LanguageDetector;
use App\Services\Quality\ResponseQuality;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReportLocalizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.groq.key' => 'test-key',
            'triage.enabled' => false,
            'evidence.enabled' => false,
            'quality.enabled' => true,
            'quality.model_review' => false,
        ]);
        Http::preventStrayRequests();
    }

    private const CASES = [
        'en' => ['I have a sore throat today', 'English', 'A sore throat was reported.'],
        'id' => ['Saya merasa sakit tenggorokan hari ini', 'Bahasa Indonesia', 'Tenggorokan terasa sakit.'],
        'ja' => ['昨日からのどが痛いです', 'Japanese', 'のどの痛みが報告されました。'],
        'es' => ['Me duele la garganta y tengo fiebre desde ayer', 'Spanish', 'Se refiere dolor de garganta.'],
        'zh' => ['今天早上开始喉咙痛', 'Simplified Chinese', '报告了喉咙痛。'],
        'ar' => ['أشعر بألم في الحلق منذ الأمس', 'Arabic', 'تم الإبلاغ عن ألم في الحلق.'],
        'fr' => ['J’ai mal à la gorge depuis hier', 'French', 'Un mal de gorge est signalé.'],
        'de' => ['Ich habe seit gestern Halsschmerzen', 'German', 'Halsschmerzen wurden berichtet.'],
        'ko' => ['어제부터 목이 아픕니다', 'Korean', '인후통이 보고되었습니다.'],
        'pt' => ['Estou com dor de garganta desde ontem', 'Portuguese', 'Foi relatada dor de garganta.'],
        'ru' => ['Со вчерашнего дня болит горло', 'Russian', 'Сообщалось о боли в горле.'],
    ];

    public function test_supported_complaint_languages_override_unrelated_ui_language(): void
    {
        foreach (self::CASES as $lang => [$complaint]) {
            $this->assertSame($lang, LanguageDetector::detect($complaint, $lang === 'en' ? 'id' : 'en'), $complaint);
        }
        $this->assertSame('ja', LanguageDetector::detect('aspirin', 'ja'));
    }

    public function test_both_report_perspectives_use_report_locale_and_server_owned_notices(): void
    {
        $this->actingAs((new \App\Models\User())->forceFill([
            'id' => -902, 'public_id' => 'synthetic-report-localization-admin', 'role' => 'super_admin',
            'account_status' => 'active', 'session_version' => 1,
        ]));
        foreach (self::CASES as $lang => [$complaint, $name, $localText]) {
            foreach (['patient', 'doctor'] as $role) {
                Http::fake(['api.groq.com/*' => function ($request) use ($localText, $name, $role) {
                    $prompt = $request['messages'][0]['content'] ?? '';
                    $this->assertStringContainsString($name, $prompt);
                    $this->assertStringContainsString('machine-readable enum values unchanged', $prompt);
                    $this->assertStringContainsString($role === 'doctor' ? 'precise clinical terminology' : 'everyday language', $prompt);
                    $content = $role === 'doctor'
                        ? ['mode' => 'patient', 'clinical_summary' => $localText]
                        : ['mode' => 'doctor', 'assumed_condition' => ['name' => $localText, 'plain_explanation' => $localText]];
                    return Http::response(['choices' => [['message' => ['content' => json_encode($content)]]]]);
                }]);
                $expectedNotice = trans('report.' . ($role === 'doctor' ? 'clinician_notice' : 'patient_notice'), [], $lang);
                $r = $this->postJson('/medicheck/conclude', [
                    'symptoms' => $complaint,
                    'lang' => 'auto',
                    'ui_lang' => $lang === 'en' ? 'id' : 'en',
                    'role' => $role,
                ]);
                $r->assertOk()->assertJsonPath('data.lang', $lang)
                    ->assertJsonPath('data.conclusion.mode', $role)
                    ->assertJsonPath('data.conclusion.disclaimer', $expectedNotice)
                    ->assertJsonPath('data.conclusion.evidence.labels.title', trans('evidence.title', [], $lang))
                    ->assertJsonPath('data.conclusion.quality.labels.title', trans('quality.labels.title', [], $lang));
                if (!in_array($lang, ['en', 'id'], true)) {
                    $this->assertContains(trans('quality.limits.language', [], $lang), $r->json('data.conclusion.quality.limits'));
                }
                // Clear the fake callback before the next locale/role.
                Http::swap(new \Illuminate\Http\Client\Factory());
                Http::preventStrayRequests();
            }
        }
    }

    public function test_model_cannot_invent_a_reviewed_triage_status_when_triage_is_disabled(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'mode' => 'patient',
            'assumed_condition' => ['name' => 'Synthetic example', 'plain_explanation' => 'Synthetic explanation'],
            'triage' => ['category' => 'routine', 'reviewed' => true, 'ruleset' => 'invented', 'missing' => []],
            'severity' => 'low',
        ])]]]])]);
        $this->postJson('/medicheck/conclude', [
            'symptoms' => 'A synthetic symptom',
            'role' => 'patient',
            'lang' => 'en',
        ])->assertOk()->assertJsonMissingPath('data.conclusion.triage')->assertJsonMissingPath('data.conclusion.severity');
    }

    public function test_malformed_or_empty_model_report_cannot_succeed(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => '{"mode":"patient","results":[]}']]]])]);
        $this->postJson('/medicheck/conclude', [
            'symptoms' => 'A headache today',
            'role' => 'patient',
            'lang' => 'en',
        ])->assertStatus(503)->assertJsonMissingPath('data.conclusion');
    }

    public function test_optional_grounding_budget_exhaustion_does_not_block_writer(): void
    {
        config(['evidence.enabled' => true, 'evidence.grounding_budget_seconds' => 0.0]);
        $seen = ['writer' => 0, 'terms' => 0];

        Http::fake([
            'api.groq.com/*' => function ($request) use (&$seen) {
                $prompt = $request['messages'][0]['content'] ?? '';
                if (str_contains($prompt, 'senior clinical educator')) {
                    $seen['writer']++;
                    $this->assertGreaterThanOrEqual(13.0, \App\Support\RequestBudget::remaining());
                    $content = ['mode' => 'patient', 'self_care' => ['Monitor the symptom.']];
                } else {
                    $seen['terms']++;
                    $content = ['drugs' => [], 'topics' => ['throat pain'], 'keywords' => []];
                }
                return Http::response(['choices' => [['message' => ['content' => json_encode($content)]]]]);
            },
            'wsearch.nlm.nih.gov/*' => Http::response([], 503),
            'eutils.ncbi.nlm.nih.gov/*' => Http::response([], 503),
        ]);
        $response = $this->postJson('/medicheck/conclude', [
            'symptoms' => 'Synthetic symptom scenario: a sore throat',
            'role' => 'patient',
            'lang' => 'en',
        ]);
        $response->assertOk()
            ->assertJsonPath('data.conclusion.mode', 'patient')
            ->assertJsonPath('data.conclusion.evidence.status', 'unavailable')
            ->assertJsonPath('data.conclusion.evidence.summary.supported', 0);
        $this->assertSame(1, $seen['writer']);
        // Evidence may search only after the report, not in the exhausted grounding stage.
        $this->assertSame(1, $seen['terms']);
        $this->assertContains('grounding_budget', $response->json('data.conclusion.evidence.failed_providers'));
    }

    public function test_stage_budget_is_nested_and_restored_even_after_exception(): void
    {
        $this->assertGreaterThan(10.0, \App\Support\RequestBudget::remaining());
        try {
            \App\Support\RequestBudget::within(2.0, 5.0, function () {
                $this->assertLessThanOrEqual(2.0, \App\Support\RequestBudget::remaining());
                \App\Support\RequestBudget::within(12.0, 0.0, function () {
                    $this->assertLessThanOrEqual(2.0, \App\Support\RequestBudget::remaining());
                    $this->assertSame(0, \App\Support\RequestBudget::clamp(18, 2));
                    throw new \RuntimeException('test restoration');
                });
            });
        } catch (\RuntimeException $e) {
            $this->assertSame('test restoration', $e->getMessage());
        }
        $this->assertGreaterThan(10.0, \App\Support\RequestBudget::remaining());
    }

    public function test_emergency_result_is_localized_without_model_or_rule_changes(): void
    {
        config(['triage.enabled' => true, 'triage.allow_unreviewed' => true]);
        Http::fake();
        $triage = app(\App\Services\Triage\TriageService::class);
        foreach (LanguageDetector::SUPPORTED as $lang) {
            $file = in_array($lang, ['id', 'en'], true) ? 'triage' : 'triage-report';
            $result = $triage->emergencyFromText('I have chest pain', $lang);
            $this->assertSame('emergency', $result['category'], $lang);
            $this->assertSame(trans("{$file}.title.emergency", [], $lang), $result['title'], $lang);
            $this->assertSame(trans("{$file}.not_diagnosis", [], $lang), $result['labels']['not_diagnosis'], $lang);
            $this->assertFalse($result['reviewed']);
            if ($file === 'triage-report') {
                $this->assertContains(trans("{$file}.findings.chest_pain", [], $lang), $result['reasons']);
            }
        }
        Http::assertNothingSent();
    }

    public function test_every_report_label_dictionary_is_complete(): void
    {
        $keys = static function ($tree) use (&$keys): array {
            $result = [];
            foreach ($tree as $key => $value) {
                $result[] = (string) $key;
                if (is_array($value)) {
                    $result = array_merge($result, $keys($value));
                } else {
                    if (!is_string($value) || trim($value) === '') {
                        throw new \RuntimeException("Missing localized label {$key}");
                    }
                }
            }
            return $result;
        };
        foreach (LanguageDetector::SUPPORTED as $lang) {
            foreach (['report', 'quality', 'evidence'] as $file) {
                $localized = require lang_path("{$lang}/{$file}.php");
                $this->assertSame($keys(require lang_path("en/{$file}.php")), $keys($localized), "{$lang}/{$file}");
            }
        }
    }
}
