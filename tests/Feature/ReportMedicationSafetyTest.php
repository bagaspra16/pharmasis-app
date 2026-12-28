<?php

namespace Tests\Feature;

use App\Services\Quality\MedicationAdviceGuard;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReportMedicationSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.groq.key' => 'test-key',
            'quality.enabled' => false, // Guard must remain active even when OFF.
            'triage.enabled' => false,
            'evidence.enabled' => false,
        ]);
        Http::preventStrayRequests();
    }

    public function test_patient_advice_is_withheld_even_when_quality_is_disabled(): void
    {
        $warning = 'Seek emergency care immediately if breathing becomes difficult.';
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => [
            'content' => json_encode([
                'mode' => 'patient',
                'assumed_condition' => ['name' => 'Reported discomfort', 'plain_explanation' => 'The exact cause needs an examination.'],
                'self_care' => ['Rest as needed.', 'Take paracetamol 500 mg every six hours.', 'Take Zorbex daily.'],
                'lifestyle' => ['Minum air putih secara teratur.', 'Minum ibuprofen 200 mg dua kali sehari.'],
                'when_to_seek_care' => $warning,
            ]),
        ]]]])]);
        $r = $this->postJson('/medicheck/conclude', ['symptoms' => 'Synthetic symptom scenario', 'lang' => 'en', 'role' => 'patient']);
        $r->assertOk()
            ->assertJsonPath('data.conclusion.self_care', ['Rest as needed.'])
            ->assertJsonPath('data.conclusion.lifestyle', ['Minum air putih secara teratur.'])
            ->assertJsonPath('data.conclusion.when_to_seek_care', $warning)
            ->assertJsonPath('data.conclusion.medication_safety.withheld', 3)
            ->assertJsonPath('data.conclusion.medication_safety.notice', trans('report.medication_notice', [], 'en'))
            ->assertJsonPath('data.conclusion.quality.notices.0', trans('report.medication_notice', [], 'en'))
            ->assertJsonPath('data.conclusion.evidence.status', 'unavailable');
        $this->assertStringNotContainsString('500 mg', $r->getContent());
        $this->assertStringNotContainsString('200 mg', $r->getContent());
        $this->assertStringNotContainsString('Zorbex', $r->getContent());
    }

    public function test_clinician_report_keeps_provisional_reference_and_warning_but_never_generated_regimen(): void
    {
        $this->actingAs((new \App\Models\User())->forceFill([
            'id' => -901, 'public_id' => 'synthetic-test-admin', 'role' => 'super_admin',
            'account_status' => 'active', 'session_version' => 1,
        ]));
        $warning = 'Refer immediately if new respiratory distress is reported.';
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => [
            'content' => json_encode([
                'mode' => 'doctor',
                'clinical_summary' => 'Assessment remains provisional.',
                'drugs' => [['name' => 'Paracetamol 500 mg', 'generic' => 'Paracetamol', 'drug_class' => 'Analgesic',
                    'dose' => '500 mg', 'frequency' => 'q6h', 'duration' => '3 days', 'route' => 'oral',
                    'mechanism' => 'Analgesic action.', 'notes' => 'Give 500 mg now.',
                    'contraindications' => ['Avoid in severe hepatic impairment.']]],
                'management' => ['Evaluate the reported symptom.', 'Give 500 mg now.'],
                'red_flags' => [$warning],
            ]),
        ]]]])]);
        $r = $this->postJson('/medicheck/conclude', ['symptoms' => 'Synthetic symptom scenario', 'lang' => 'en', 'role' => 'doctor']);
        $r->assertOk()
            ->assertJsonPath('data.conclusion.drugs.0.name', 'Paracetamol')
            ->assertJsonPath('data.conclusion.drugs.0.contraindications.0', 'Avoid in severe hepatic impairment.')
            ->assertJsonPath('data.conclusion.management', ['Evaluate the reported symptom.'])
            ->assertJsonPath('data.conclusion.red_flags.0', $warning)
            ->assertJsonMissingPath('data.conclusion.drugs.0.dose')
            ->assertJsonMissingPath('data.conclusion.drugs.0.frequency')
            ->assertJsonMissingPath('data.conclusion.drugs.0.duration')
            ->assertJsonMissingPath('data.conclusion.drugs.0.route')
            ->assertJsonMissingPath('data.conclusion.drugs.0.notes')
            ->assertJsonPath('data.conclusion.evidence.status', 'unavailable');
        $this->assertStringNotContainsString('500 mg', $r->getContent());
        $this->assertGreaterThan(0, $r->json('data.conclusion.medication_safety.withheld'));
        // The descriptive drug claims still enter evidence review after stripping regimen fields.
        $this->assertTrue(collect($r->json('data.conclusion.evidence.claims'))->contains(fn ($claim) =>
            str_contains($claim['text'], 'Paracetamol contraindication:')));
    }

    public function test_dose_units_are_not_limited_to_english_and_indonesian(): void
    {
        $samples = [
            'en' => 'Take 500 mg daily.',
            'id' => 'Minum 500 mg sehari.',
            'ja' => '500mgを服用してください。',
            'es' => 'Tome 500 mg al día.',
            'zh' => '服用500毫克药物。',
            'ar' => 'تناول ٥٠٠ ملغ يوميا.',
            'fr' => 'Prenez 500 mg par jour.',
            'de' => 'Nehmen Sie 500 mg täglich.',
            'ko' => '500mg을 복용하세요.',
            'pt' => 'Tome 500 mg por dia.',
            'ru' => 'Принимайте 500 мг ежедневно.',
        ];
        foreach ($samples as $locale => $sample) {
            [$cleaned, $count] = (new MedicationAdviceGuard())->apply(['self_care' => [$sample]], 'patient');
            $this->assertSame([], $cleaned['self_care'], $locale);
            $this->assertGreaterThan(0, $count, $locale);
        }
    }

    public function test_mixed_patient_warning_retains_distinct_escalation_and_removes_dose(): void
    {
        [$cleaned, $count] = (new MedicationAdviceGuard())->apply([
            'when_to_seek_care' => 'Take 500 mg now, and seek emergency care if breathing becomes difficult.',
            'red_flags' => ['Call emergency services if breathing becomes difficult.'],
        ], 'patient');
        $this->assertStringNotContainsString('500 mg', $cleaned['when_to_seek_care']);
        $this->assertStringContainsString('seek emergency care if breathing becomes difficult', $cleaned['when_to_seek_care']);
        $this->assertSame(['Call emergency services if breathing becomes difficult.'], $cleaned['red_flags']);
        $this->assertGreaterThan(0, $count);
    }
}
