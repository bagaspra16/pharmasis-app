<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediComboTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.groq.key' => 'test-key',
            'triage.enabled' => false,
            'evidence.enabled' => false,
        ]);
        Http::preventStrayRequests();
    }

    public function test_medi_check_route_returns_classification_without_duplicate_screening(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'classification' => 'medi_check',
                            'requires_clinical_assessment' => true,
                            'requests_general_information' => false,
                            'is_emergency' => false,
                            'confidence' => 0.95,
                            'summary_title' => 'Fever and cough screening',
                            'detected_entities' => ['fever', 'cough'],
                            'reasoning' => 'User describes personal symptoms.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->postJson('/medicheck/route', [
            'input' => 'I have a fever and cough since yesterday',
            'lang' => 'auto',
            'ui_lang' => 'id',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.classification', 'medi_check')
            ->assertJsonPath('data.resolved_lang', 'en')
            ->assertJsonMissingPath('data.screening_payload')
            ->assertJsonMissingPath('data.medical_facts_payload');
    }

    public function test_medi_combo_route_returns_facts_without_duplicate_screening(): void
    {
        Http::fakeSequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'classification' => 'medi_combo',
                            'requires_clinical_assessment' => true,
                            'requests_general_information' => true,
                            'is_emergency' => false,
                            'confidence' => 0.92,
                            'summary_title' => 'Paracetamol & headache screening',
                            'detected_entities' => ['paracetamol', 'headache'],
                            'reasoning' => 'User asks about a drug while reporting symptoms.',
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'core_explanation' => 'Paracetamol is an analgesic and antipyretic.',
                            'key_points' => [
                                ['heading' => 'Dosage', 'content' => '500-1000 mg every 4-6 hours, max 4g/day.'],
                            ],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'patient_mode' => [
                                'explanation' => 'Suitable for mild-to-moderate headache if no liver disease.',
                                'self_care_tips' => ['Stay hydrated'],
                                'recommended_specialist' => 'General Practitioner',
                            ],
                            'clinician_mode' => [
                                'differential_diagnoses' => [],
                                'pathophysiology' => 'COX inhibition in CNS.',
                                'recommended_workup' => [],
                                'drug_regimen_considerations' => ['Avoid >4g/24h'],
                            ],
                        ]),
                    ],
                ]],
            ], 200);

        $response = $this->postJson('/medicheck/route', [
            'input' => 'Can I take paracetamol for my headache since this morning?',
            'lang' => 'auto',
            'ui_lang' => 'id',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.classification', 'medi_combo')
            ->assertJsonPath('data.resolved_lang', 'en')
            ->assertJsonStructure(['data' => ['medical_facts_payload', 'conclusions']])
            ->assertJsonMissingPath('data.screening_payload');
    }

    public function test_medi_facts_withholds_generated_dosing_even_when_quality_disabled(): void
    {
        Http::fakeSequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'classification' => 'medi_facts',
                            'requires_clinical_assessment' => false,
                            'requests_general_information' => true,
                            'is_emergency' => false,
                            'confidence_score' => 0.97,
                            'summary_title' => 'Paracetamol dosing facts',
                            'intent_reasoning' => 'Educational query without active symptoms.',
                            'detected_entities' => ['symptoms' => [], 'medications' => ['Paracetamol'], 'medical_concepts' => ['Analgesic']],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'core_explanation' => 'Paracetamol reduces fever and mild pain.',
                            'key_points' => [
                                ['heading' => 'Mechanism', 'content' => 'Central COX inhibition.'],
                            ],
                        ]),
                    ],
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'patient_mode' => [
                                'explanation' => 'Usually safe at standard adult doses.',
                                'self_care_tips' => ['Do not exceed 4g daily'],
                                'recommended_specialist' => 'Pharmacist / GP',
                            ],
                            'clinician_mode' => [
                                'differential_diagnoses' => [],
                                'pathophysiology' => 'COX-2/COX-3 modulation.',
                                'recommended_workup' => ['LFTs if overdose suspected'],
                                'drug_regimen_considerations' => 'Reduce max daily dose to 2g in chronic alcohol use.',
                            ],
                        ]),
                    ],
                ]],
            ], 200);

        $response = $this->postJson('/medicheck/route', [
            'input' => 'What is the standard dose of paracetamol?',
            'lang' => 'en',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.classification', 'medi_facts')
            ->assertJsonMissingPath('data.conclusions.clinician_mode.drug_regimen_considerations.0')
            ->assertJsonMissingPath('data.conclusions.patient_mode.self_care_tips.0')
            ->assertJsonMissingPath('data.conclusions.clinician_mode')
            ->assertJsonStructure(['data' => ['medical_facts_payload', 'conclusions' => ['patient_mode']]]);
    }

    public function test_general_question_uses_facts_even_when_advisory_label_says_check(): void
    {
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode([
                'classification' => 'medi_check',
                'requires_clinical_assessment' => false,
                'requests_general_information' => true,
                'is_emergency' => false,
                'summary_title' => 'Fungsi sistem imun',
            ])]]]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode([
                'core_explanation' => 'Sistem imun melindungi tubuh.',
                'key_points' => [],
            ])]]]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode([
                'patient_mode' => [], 'clinician_mode' => [],
            ])]]]], 200);

        $this->postJson('/medicheck/route', ['input' => 'Saya ingin tahu, apa fungsi sistem imun manusia?', 'lang' => 'id'])
            ->assertOk()
            ->assertJsonPath('data.classification', 'medi_facts')
            ->assertJsonPath('data.ui_route.show_screening_card', false)
            ->assertJsonPath('data.ui_route.show_fact_card', true);
    }

    public function test_personal_clinical_request_is_not_demoted_to_facts_by_label(): void
    {
        Http::fakeSequence()->push(['choices' => [['message' => ['content' => json_encode([
            'classification' => 'medi_facts',
            'requires_clinical_assessment' => true,
            'requests_general_information' => false,
            'is_emergency' => false,
        ])]]]], 200);
        $this->postJson('/medicheck/route', ['input' => 'Kepala saya sakit sejak kemarin. Apa yang harus saya lakukan?', 'lang' => 'id'])
            ->assertOk()
            ->assertJsonPath('data.classification', 'medi_check')
            ->assertJsonPath('data.ui_route.show_screening_card', true);
        Http::assertSentCount(1);
    }

    public function test_invalid_or_ambiguous_route_does_not_start_screening(): void
    {
        Http::fakeSequence()->push(['choices' => [['message' => ['content' => '{}']]]], 200);
        $this->postJson('/medicheck/route', ['input' => 'Apa itu alergi?', 'lang' => 'id'])->assertStatus(503);
        Http::assertSentCount(1);
    }

    public function test_emergency_route_skips_ai_calls_and_returns_emergency_payload(): void
    {
        config(['triage.enabled' => true, 'triage.allow_unreviewed' => true]);
        Http::fake();

        $res = $this->postJson('/medicheck/route', [
            'input' => 'I have crushing chest pain radiating to my arm',
            'lang' => 'en',
        ])->assertOk()
            ->assertJsonPath('data.classification', 'emergency_alert')
            ->assertJsonPath('data.is_emergency', true)
            ->assertJsonPath('data.triage.category', 'emergency');

        $this->assertStringNotContainsString('🚨', (string) $res->json('data.emergency_alert.title'));

        Http::assertNothingSent();
    }

    public function test_conclude_preserves_medi_combo_facts_and_history_metadata(): void
    {
        $this->actingAs((new \App\Models\User())->forceFill([
            'id' => -901, 'public_id' => 'synthetic-test-admin', 'role' => 'super_admin',
            'account_status' => 'active', 'session_version' => 1,
        ]));
        config(['triage.enabled' => true, 'triage.allow_unreviewed' => true, 'quality.enabled' => true, 'quality.model_review' => false]);
        Http::fake([
            'api.groq.com/*' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => json_encode(['present' => [], 'other_symptoms' => false])]]]])
                ->push(['choices' => [['message' => ['content' => json_encode([
                    'mode' => 'doctor',
                    'differential' => [['name' => 'Tension headache', 'likelihood' => 'High', 'rationale' => 'Mild bilateral ache']],
                    'drugs' => [['name' => 'Paracetamol', 'generic' => 'Acetaminophen', 'drug_class' => 'Analgesic', 'dose' => '500mg', 'frequency' => 'PRN q6h', 'duration' => '3 days', 'route' => 'oral', 'mechanism' => 'Central prostaglandin inhibition', 'contraindications' => ['Severe hepatic impairment'], 'notes' => 'Max 4g/day']],
                    'interactions' => [],
                    'management' => ['Hydration and rest'],
                    'red_flags' => ['Sudden thunderclap onset'],
                    'icd10' => 'G44.2',
                    'clinical_summary' => 'Likely tension-type headache.',
                ])]]]]),
        ]);

        $factsData = [
            'classification' => 'medi_combo',
            'summary_title' => 'Paracetamol & headache',
            'medical_facts_payload' => ['core_explanation' => 'Paracetamol is an analgesic.'],
        ];

        $res = $this->postJson('/medicheck/conclude', [
            'classification' => 'medi_combo',
            'facts_data' => $factsData,
            'symptoms' => 'mild headache since yesterday',
            'role' => 'doctor',
            'triage' => ['red_flags' => ['none'], 'age' => '18_to_64', 'risk' => ['none']],
        ])->assertOk()
            ->assertJsonPath('data.classification', 'medi_combo')
            ->assertJsonPath('data.facts_data.summary_title', 'Paracetamol & headache')
            ->assertJsonPath('data.conclusion.icd10', 'G44.2');

        // Verify session history retains classification, role, conditions, and full facts_data
        $hist = $this->getJson('/medicheck/history')->assertOk();
        $this->assertSame('medi_combo', $hist->json('history.0.classification'));
        $this->assertSame('doctor', $hist->json('history.0.role'));
        $id = $hist->json('history.0.id');

        $this->getJson("/medicheck/history/{$id}")
            ->assertOk()
            ->assertJsonPath('data.facts_data.medical_facts_payload.core_explanation', 'Paracetamol is an analgesic.');
    }

    public function test_unified_dossier_views_have_clinical_first_hierarchy_single_ids_and_non_destructive_restore(): void
    {
        $heroHtml = view('partials.hero-medicheck-id')->render();
        $scriptsHtml = view('partials.hero-medicheck-id-scripts')->render();
        $historyHtml = view('partials.medicheck-history')->render();

        // No duplicate mc-result-panel IDs
        $this->assertLessThanOrEqual(1, substr_count($heroHtml, 'id="mc-result-panel"'));

        // Strict Clinical-First rendered DOM order inside #medicheck-output-page:
        // triage-card (conclusion?.triage) -> clinician caution / primary assessment -> evidence (conclusion?.evidence) -> collapsed transcript (showResultTranscript)
        $outputPos = strpos($heroHtml, 'id="medicheck-output-page"');
        $triagePos = strpos($heroHtml, 'conclusion?.triage', $outputPos);
        $doctorPos = strpos($heroHtml, "<h3 x-text=\"reportLabel('result_summary_title'", $outputPos);
        $evidencePos = strpos($heroHtml, 'class="mc-report-evidence"', $outputPos);
        $transcriptPos = strpos($heroHtml, "reportLabel('dossier_transcript_toggle'", $outputPos);

        $this->assertNotFalse($outputPos);
        $this->assertNotFalse($triagePos);
        $this->assertNotFalse($doctorPos);
        $this->assertNotFalse($evidencePos);
        $this->assertNotFalse($transcriptPos);
        $this->assertLessThan($doctorPos, $triagePos, 'Urgency triage card must come before primary clinical assessment');
        $this->assertLessThan($evidencePos, $doctorPos, 'Clinical answer must come before evidence & quality checks');
        $this->assertLessThan($transcriptPos, $evidencePos, 'Consultation transcript must sit collapsed after clinical dossier & evidence');

        // Enriched drawer, reference disclaimer & perspective unification present
        $this->assertStringContainsString('openDrugDrawer(d, i)', $heroHtml);
        $this->assertStringContainsString('selectDrawerDrug($event.target.value)', $heroHtml);
        $this->assertStringContainsString("reportLabel('report_clinician_notice'", $heroHtml);
        $this->assertStringContainsString('id="medicheck-report-document"', $heroHtml);
        $this->assertStringContainsString("reportLabel('report_document_notice'", $heroHtml);
        $this->assertStringContainsString('reportPerspectiveError', $heroHtml);
        $this->assertStringContainsString(':lang="reportLocale()"', $heroHtml);
        $this->assertStringNotContainsString('https://pharmasis.id', $scriptsHtml);
        $this->assertStringContainsString('https://pharmasis.biz.id/', $scriptsHtml);
        $this->assertStringContainsString("dossierClassification === 'medi_facts'", $heroHtml);

        // Non-destructive history restoration & explicit kiosk guard
        $this->assertStringNotContainsString('window.location.reload()', $historyHtml);
        $this->assertStringContainsString('medicheck-restore-result', $historyHtml);
        $this->assertStringContainsString('medicheck-restore-result', $scriptsHtml);
        $this->assertStringContainsString('startFreshAssessment()', $scriptsHtml);
        $this->assertStringContainsString("p.get('kiosk') !== '0'", $scriptsHtml);

        // Live loading progress UI (both intake & concluding sibling cards), background IP facility prefetch, & clinical workup
        $this->assertStringContainsString('id="mc-intake-loading"', $heroHtml);
        $this->assertStringContainsString('id="mc-concluding-card"', $heroHtml);
        $panelStart = strpos($heroHtml, 'id="screening-panel"');
        $concludeStart = strpos($heroHtml, 'id="mc-concluding-card"');
        $slice = substr($heroHtml, $panelStart, $concludeStart - $panelStart);
        // #mc-concluding-card is a direct sibling of phase==='questions' inside #screening-panel (open divs - close divs === 1)
        $depth = preg_match_all('/<div\b/', $slice) - preg_match_all('/<\/div>/', $slice);
        $this->assertSame(1, $depth, '#mc-concluding-card must be a direct child of #screening-panel, not nested inside phase === questions');
        $this->assertStringContainsString('conclusion.workup', $heroHtml);
        $this->assertStringContainsString('prefetchedFacilities', $heroHtml);
        $this->assertStringContainsString('prefetchNearbyFacilities(', $scriptsHtml);

        // Cancel & reset capability across intake loading, medicore combo loading, questions, and concluding phases
        $this->assertSame(3, substr_count($heroHtml, 'data-cancel-assessment'), 'One cancel control per intake, combo, and shared screening/concluding panel');
        $screeningPanel = substr($heroHtml, strpos($heroHtml, 'id="screening-panel"'), 2000);
        $this->assertStringContainsString("phase === 'questions' || phase === 'concluding'", $screeningPanel);
        $this->assertStringContainsString('data-cancel-assessment', $screeningPanel);
        $this->assertStringContainsString("phase === 'intake' && !screening", $heroHtml);
        $this->assertStringContainsString('mc-progress-indeterminate', $heroHtml);
        $this->assertStringContainsString('facilityPrefetchStatus', $heroHtml);
        $this->assertStringContainsString('facilityPrefetchStatus', $scriptsHtml);
        $this->assertStringContainsString('transcribing', $scriptsHtml);
        $this->assertStringContainsString('cancelAndReset()', $scriptsHtml);
        $this->assertStringContainsString('_screeningAbort', $scriptsHtml);
        $this->assertStringContainsString('_replanAbort', $scriptsHtml);
        $this->assertStringContainsString('_concludeAbort', $scriptsHtml);
        $this->assertStringContainsString('_perspectiveAbort', $scriptsHtml);

        // Professional emergency card (zero sirens/emojis), top-aligned emergency focus, & clean Start Over reset
        $triageHtml = view('partials.triage-card', ['expr' => 'mcData?.triage'])->render();
        $this->assertStringNotContainsString('🚨', $heroHtml);
        $this->assertStringNotContainsString('🚨', $triageHtml);
        $this->assertStringContainsString("phase === 'emergency' ? 'items-start'", $heroHtml);
        $this->assertStringContainsString("phase === 'intake' ? 'items-start mc-intake-phase'", $heroHtml);
        $this->assertStringContainsString('id="mc-triage-panel"', $heroHtml);
        $this->assertStringContainsString('focusEmergencyPanel(', $scriptsHtml);
        $this->assertStringContainsString('mc-triage-panel', $scriptsHtml);
        $this->assertStringNotContainsString('@click="resetMcPanel()"', $heroHtml);
        $this->assertGreaterThanOrEqual(4, substr_count($heroHtml, 'startFreshAssessment()'));
    }
}
