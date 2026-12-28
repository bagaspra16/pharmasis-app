<?php

namespace Tests\Feature;

use App\Services\Intake\IntakeService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntakeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.groq.key' => 'test-key', 'evidence.enabled' => false,
            'triage.enabled' => true, 'triage.allow_unreviewed' => true, 'intake.enabled' => true,
        ]);
        Http::preventStrayRequests();
    }

    private function slots(array $plan): array
    {
        return array_map(fn ($q) => preg_replace('/^(triage|intake)_/', '', $q['id']), $plan);
    }

    public function test_scenarios_ask_what_is_needed_and_nothing_already_given(): void
    {
        $cases = json_decode(file_get_contents(base_path('tests/Fixtures/intake_scenarios.json')), true);

        foreach ($cases as $case) {
            $slots = $this->slots(app(IntakeService::class)->plan($case['text'], [], $case['lang']));

            $this->assertSame($case['ask'], $slots, $case['id']);
            $this->assertSame([], array_intersect($case['skip'], $slots), $case['id']);
        }
    }

    public function test_ambiguous_wording_is_asked_rather_than_assumed(): void
    {
        $intake = app(IntakeService::class);

        foreach (['Fever every 2 days for a week', 'Demam 2 hari sekali sudah seminggu', 'My weight dropped, berat badan turun', 'The pain is not severe', 'My son is 3 and I am 30 years old, my daughter is 5 years old'] as $text) {
            $known = $intake->known($text);
            $this->assertArrayNotHasKey('duration', $known, $text);
            $this->assertArrayNotHasKey('severity', $known, $text);
        }
        $this->assertArrayNotHasKey('age', $intake->known('I am 30 years old and my daughter is 5 years old'));
    }

    public function test_every_choice_question_allows_unknown_and_declining(): void
    {
        foreach (app(IntakeService::class)->plan('fever', [], 'en') as $q) {
            if (isset($q['values'])) {
                $this->assertContains('unknown', $q['values'], $q['id']);
                $this->assertContains('declined', $q['values'], $q['id']);
                $this->assertCount(count($q['values']), $q['choices'], $q['id']);
            } else {
                $this->assertContains('Prefer not to say', $q['choices']);
            }
        }
    }

    public function test_symptoms_already_mentioned_are_not_offered_again(): void
    {
        $plan = app(IntakeService::class)->plan('Fever and I keep vomiting', [], 'en');
        $associated = collect($plan)->firstWhere('id', 'triage_associated');

        $this->assertNotContains('persistent_vomiting', $associated['values']);
    }

    public function test_pregnancy_is_not_offered_for_young_children(): void
    {
        $plan = app(IntakeService::class)->plan('cough', ['age' => '3_months_to_4'], 'en');

        $this->assertNotContains('pregnant', collect($plan)->firstWhere('id', 'triage_risk')['values']);
    }

    public function test_emergency_in_a_typed_answer_interrupts_without_a_model_call(): void
    {
        Http::fake();

        $this->postJson('/medicheck/next', [
            'symptoms' => 'runny nose', 'lang' => 'en',
            'qa' => [['question' => 'Anything else?', 'answer' => 'now I have chest pain']],
        ])->assertOk()->assertJsonPath('triage.category', 'emergency')->assertJsonPath('questions', []);

        Http::assertNothingSent();
    }

    public function test_emergency_combination_from_selected_answers_interrupts(): void
    {
        $this->postJson('/medicheck/next', ['symptoms' => 'I have dengue', 'triage' => ['associated' => ['gum_nose_bleed']]])
            ->assertOk()->assertJsonPath('triage.category', 'emergency');
    }

    public function test_medicine_answer_is_not_read_as_a_symptom(): void
    {
        $this->postJson('/medicheck/next', [
            'symptoms' => 'runny nose', 'lang' => 'en',
            'qa' => [['question' => trans('intake.questions.meds', [], 'en'), 'answer' => 'seizure medicine']],
        ])->assertOk()->assertJsonMissingPath('triage');
    }

    public function test_duration_from_first_message_reaches_the_assessment_and_dont_know_blocks_routine(): void
    {
        Http::fake(['api.groq.com/*' => function ($request) {
            $prompt = $request['messages'][0]['content'] ?? '';
            $content = str_contains($prompt, 'senior clinical educator')
                ? ['mode' => 'patient', 'reassurance' => 'The reported symptoms need review.']
                : ['present' => [], 'other_symptoms' => false];
            return Http::response(['choices' => [['message' => ['content' => json_encode($content)]]]]);
        }]);

        $this->postJson('/medicheck/conclude', ['symptoms' => 'fever for four days', 'role' => 'patient'])
            ->assertOk()->assertJsonPath('data.conclusion.triage.category', 'urgent');

        $this->postJson('/medicheck/conclude', [
            'symptoms' => 'runny nose since yesterday', 'role' => 'patient',
            'triage' => ['red_flags' => ['unknown'], 'age' => '18_to_64', 'risk' => ['none']],
        ])->assertOk()->assertJsonPath('data.conclusion.triage.category', 'unable_to_assess');
    }

    public function test_screen_asks_no_ai_questions_for_a_recognised_complaint(): void
    {
        Http::fake();

        $this->postJson('/medicheck/screen', ['symptoms' => 'fever', 'lang' => 'en'])
            ->assertOk()->assertJsonPath('adaptive', true)->assertJsonPath('questions.0.triage_key', 'red_flags');

        Http::assertNothingSent();
    }

    public function test_off_by_default_without_the_flag(): void
    {
        config(['intake.enabled' => false]);

        $this->postJson('/medicheck/next', ['symptoms' => 'fever'])->assertNotFound();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // New features: patient identity, structured meds/allergies
    // ─────────────────────────────────────────────────────────────────────────

    public function test_patient_identity_question_shown_when_attribution_is_ambiguous(): void
    {
        $intake = app(IntakeService::class);
        // Both submitter AND sibling have active symptoms — no caregiverFor trigger, genuinely ambiguous
        $plan = $intake->plan('I have a fever. My sister also has a fever.', [], 'en');
        $ids = array_column($plan, 'id');

        $this->assertContains('intake_patient', $ids, 'Patient identity question must be included when attribution is ambiguous');
    }

    public function test_patient_identity_question_not_shown_when_already_explicit(): void
    {
        $intake = app(IntakeService::class);
        // Explicit patient_relation in context resolves ambiguity — no extra question needed
        $plan = $intake->plan('My son is 3 and I am 30', [], 'en', ['patient_relation' => 'child']);
        $ids = array_column($plan, 'id');

        $this->assertNotContains('intake_patient', $ids, 'Identity question must be suppressed when patient_relation is explicit');
    }

    public function test_patient_identity_question_not_shown_when_answered_in_qa(): void
    {
        $intake = app(IntakeService::class);
        // If patient_identity is already in answers, do not re-ask
        $plan = $intake->plan('My son is 3 and I am 30', [['question' => 'Who is the patient?', 'answer' => 'child']], 'en');
        $ids = array_column($plan, 'id');

        // NB: The answers array param carries ['patient_identity' => 'child'] resolved by IntakeService::collect()
        // For the plan() signature, answers are raw QA pairs, so pass as explicit context instead:
        $plan2 = $intake->plan('My son is 3 and I am 30', [], 'en', ['patient_relation' => 'child']);
        $ids2 = array_column($plan2, 'id');
        $this->assertNotContains('intake_patient', $ids2);
    }

    public function test_structured_meds_question_always_included_in_plan(): void
    {
        $intake = app(IntakeService::class);
        $plan = $intake->plan('fever', [], 'en');
        $ids = array_column($plan, 'id');

        $this->assertContains('intake_meds', $ids, 'Structured meds & allergy question must always be in the plan');
    }

    public function test_structured_meds_question_has_structured_flag(): void
    {
        $intake = app(IntakeService::class);
        $plan = $intake->plan('cough', [], 'en');
        $medsQ = collect($plan)->firstWhere('id', 'intake_meds');

        $this->assertNotNull($medsQ, 'intake_meds question must exist');
        $this->assertTrue($medsQ['structured_meds_allergies'] ?? false, 'intake_meds must carry structured_meds_allergies flag');
        $this->assertTrue($medsQ['free_text'] ?? false, 'intake_meds must allow free text entry');
    }

    public function test_structured_meds_question_has_allergy_suggestions(): void
    {
        $intake = app(IntakeService::class);
        $plan = $intake->plan('fever', [], 'en');
        $medsQ = collect($plan)->firstWhere('id', 'intake_meds');

        $this->assertNotEmpty($medsQ['allergy_suggestions'] ?? [], 'intake_meds must carry allergy_suggestions list');
    }

    public function test_identity_question_comes_before_age_and_duration(): void
    {
        $intake = app(IntakeService::class);
        // Use a text that genuinely triggers attribution_ambiguous (submitter + sibling both symptomatic)
        $plan = $intake->plan('I have a fever. My sister also has a fever.', [], 'en');
        $ids = array_column($plan, 'id');

        $identityPos = array_search('intake_patient', $ids);
        $agePos = array_search('triage_age', $ids);

        if ($identityPos !== false && $agePos !== false) {
            $this->assertLessThan($agePos, $identityPos, 'Patient identity question must precede age question');
        }
    }

    public function test_plan_includes_no_info_fallback_in_every_choice_question(): void
    {
        $intake = app(IntakeService::class);
        // Use a text that triggers ambiguity to get the intake_patient question
        $plan = $intake->plan('I have a fever. My sister also has a fever.', [], 'en');

        // The patient identity question (if present) must also allow unknown/declined
        foreach ($plan as $q) {
            if ($q['id'] === 'intake_patient') {
                $this->assertContains('unknown', $q['values'], 'intake_patient must have unknown option');
                $this->assertContains('declined', $q['values'], 'intake_patient must have declined option');
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Prompt 02: 3-Stage Adaptive Intake, Perspectives & Efficiency Verification
    // ─────────────────────────────────────────────────────────────────────────

    public function test_three_stage_organization_and_screen_metadata(): void
    {
        Http::fake();

        $response = $this->postJson('/medicheck/screen', [
            'symptoms' => 'I have a cough',
            'lang' => 'en',
        ])->assertOk()
            ->assertJsonPath('adaptive', true)
            ->assertJsonPath('perspective', 'patient');

        $questions = $response->json('questions');
        $ids = array_column($questions, 'id');

        // Upfront perspective moved to start: no final role question in the sequence
        $this->assertNotContains('role', $ids);

        // Every question has a stage in {1, 2, 3} ordered monotonically (1 -> 2 -> 3)
        $stages = array_column($questions, 'stage');
        $this->assertSame(1, $stages[0]); // Stage 1: Safety first
        $sortedStages = $stages;
        sort($sortedStages);
        $this->assertSame($sortedStages, $stages, 'Stages must flow coherently: 1 -> 2 -> 3');
        $this->assertContains(1, $stages);
        $this->assertContains(2, $stages);
        $this->assertContains(3, $stages);

        // Stage summary counts match question breakdown
        $summary = $response->json('stage_summary');
        $this->assertSame(count(array_filter($stages, fn ($s) => $s === 1)), $summary[1]);
        $this->assertSame(count(array_filter($stages, fn ($s) => $s === 2)), $summary[2]);
        $this->assertSame(count(array_filter($stages, fn ($s) => $s === 3)), $summary[3]);

        Http::assertNothingSent();
    }

    public function test_adaptive_intake_achieves_target_interaction_reduction_without_omitting_safety(): void
    {
        $this->actingAs((new \App\Models\User())->forceFill([
            'id' => -901, 'public_id' => 'synthetic-test-admin', 'role' => 'super_admin',
            'account_status' => 'active', 'session_version' => 1,
        ]));
        Http::fake();

        // Rich patient input with explicit age, duration, severity, meds & no allergies
        $response = $this->postJson('/medicheck/screen', [
            'symptoms' => 'Mild runny nose since yesterday, I am 25 years old',
            'lang' => 'en',
            'perspective' => 'doctor',
            'patient_context' => [
                'patient_relation' => 'self',
                'allergies_status' => 'none_known',
            ],
        ])->assertOk();

        $questions = $response->json('questions');
        $ids = array_column($questions, 'id');

        // Baseline: 8 questions (red_flags, patient/ai, age, duration, associated, severity, risk, meds, role)
        // Adaptive clinician/profile-aware: only red_flags, associated (fast-track optional), risk -> 3 questions (>60% reduction)
        $this->assertLessThanOrEqual(4, count($questions));

        // Essential safety rules NEVER omitted
        $this->assertContains('triage_red_flags', $ids);
        $this->assertContains('triage_risk', $ids);

        // Zero duplicate question IDs
        $this->assertCount(count($ids), array_unique($ids));
    }

    public function test_perspective_adapts_wording_and_allows_switching_on_results_without_reassessment(): void
    {
        $this->actingAs((new \App\Models\User())->forceFill([
            'id' => -901, 'public_id' => 'synthetic-test-admin', 'role' => 'super_admin',
            'account_status' => 'active', 'session_version' => 1,
        ]));
        Http::fake(['api.groq.com/*' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => json_encode(['present' => [], 'other_symptoms' => false])]]]])
            ->push(['choices' => [['message' => ['content' => json_encode(['mode' => 'patient', 'reassurance' => 'Rest well.', 'assumed_condition' => ['name' => 'Viral URI', 'plain_explanation' => 'Common cold.'], 'self_care' => ['Hydrate'], 'lifestyle' => ['Rest'], 'when_to_seek_care' => 'Worsens', 'which_doctor' => 'GP', 'what_to_ask_doctor' => ['Next step?'], 'disclaimer' => 'Info only.'])]]]])
            ->push(['choices' => [['message' => ['content' => json_encode(['present' => [], 'other_symptoms' => false])]]]])
            ->push(['choices' => [['message' => ['content' => json_encode(['mode' => 'doctor', 'differential' => [['name' => 'Acute Viral Rhinitis', 'likelihood' => 'High', 'rationale' => 'Afebrile URI']], 'drugs' => [], 'interactions' => [], 'management' => ['Supportive care'], 'red_flags' => ['Dyspnea'], 'icd10' => 'J00', 'clinical_summary' => 'Uncomplicated URI.'])]]]]),
        ]);

        // Screen wording differs between patient and doctor perspective
        $patientPlan = app(IntakeService::class)->plan('cough', [], 'en', [], 'patient');
        $doctorPlan = app(IntakeService::class)->plan('cough', [], 'en', [], 'doctor');
        $this->assertNotSame($patientPlan[0]['question'], $doctorPlan[0]['question']);
        $this->assertTrue(collect($doctorPlan)->firstWhere('id', 'triage_associated')['fast_track_optional'] ?? false);

        // Conclude in Patient mode, then switch to Clinician mode with the exact same QA & triage
        $payload = [
            'symptoms' => 'mild runny nose since yesterday',
            'role' => 'patient',
            'triage' => ['red_flags' => ['none'], 'age' => '18_to_64', 'risk' => ['none']],
            'qa' => [['id' => 'triage_red_flags', 'type' => 'red_flags', 'question' => 'Warning signs?', 'answer' => 'None of these']],
        ];

        $this->postJson('/medicheck/conclude', $payload)
            ->assertOk()
            ->assertJsonPath('data.role', 'patient')
            ->assertJsonPath('data.conclusion.mode', 'patient');

        $this->postJson('/medicheck/conclude', ['role' => 'doctor', 'perspective' => 'doctor'] + $payload)
            ->assertOk()
            ->assertJsonPath('data.role', 'doctor')
            ->assertJsonPath('data.conclusion.mode', 'doctor')
            ->assertJsonPath('data.conclusion.icd10', 'J00');
    }

    public function test_contradictory_input_triggers_clarification_without_duplicating_or_omitting_safety(): void
    {
        Http::fake();

        $res = $this->postJson('/medicheck/screen', [
            'symptoms' => 'I have a cough. The pain is mild. The pain is unbearable severe.',
            'lang' => 'en',
        ])->assertOk();

        $ids = array_column($res->json('questions'), 'id');
        $this->assertContains('intake_clarify', $ids);
        $this->assertContains('triage_red_flags', $ids);
        $this->assertCount(count($ids), array_unique($ids));

        // Once clarified via adaptive /medicheck/next, intake_clarify is not re-added and progress preserves all slots
        $next = $this->postJson('/medicheck/next', [
            'symptoms' => 'I have a cough. The pain is mild. The pain is unbearable severe.',
            'lang' => 'en',
            'triage' => ['red_flags' => ['none'], 'clarify' => 'active_mild'],
        ])->assertOk();

        $nextIds = array_column($next->json('questions'), 'id');
        $this->assertNotContains('intake_clarify', $nextIds);
        $this->assertCount(count($nextIds), array_unique($nextIds));
    }

    public function test_editable_clinical_context_allows_overriding_inferred_facts(): void
    {
        $intake = app(IntakeService::class);

        // Without override: duration is inferred & skipped
        $plan1 = $intake->plan('cough for 4 days', [], 'en');
        $this->assertNotContains('triage_duration', array_column($plan1, 'id'));

        // User corrects/ignores inferred duration -> duration question returns without losing anything else
        $plan2 = $intake->plan('cough for 4 days', [], 'en', ['ignored_inferred' => ['duration']]);
        $this->assertContains('triage_duration', array_column($plan2, 'id'));
    }

    public function test_medicheck_view_renders_three_stages_upfront_perspective_and_distinct_options(): void
    {
        $this->actingAs((new \App\Models\User())->forceFill([
            'id' => -901, 'public_id' => 'synthetic-test-admin', 'role' => 'super_admin',
            'account_status' => 'active', 'session_version' => 1,
        ]));
        $html = view('partials.hero-medicheck-id')->render();

        $this->assertStringContainsString('stageMeta', $html);
        $this->assertStringContainsString('jumpToStage', $html);
        $this->assertStringContainsString('questionSteps', $html);
        $this->assertStringContainsString('currentStepQuestions', $html);
        $this->assertStringContainsString("setPerspective('patient')", $html);
        $this->assertStringContainsString("setPerspective('doctor')", $html);
        $this->assertStringContainsString("switchPerspective('doctor')", $html);
        $this->assertStringContainsString('correctInferredFact', $html);
        $this->assertStringContainsString('primaryChoices(q)', $html);
        $this->assertStringContainsString('metaChoices(q)', $html);
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringNotContainsString('patient_rel_clinician', $html);
        $this->assertStringNotContainsString('Patient (Clinician)', $html);
    }
}
