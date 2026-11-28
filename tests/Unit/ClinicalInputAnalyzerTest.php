<?php

namespace Tests\Unit;

use App\Services\Intake\ClinicalInputAnalyzer;
use Tests\TestCase;

/**
 * Unit tests for ClinicalInputAnalyzer.
 *
 * These tests verify that the deterministic clinical parser correctly:
 *  - Identifies the actual patient vs caregiver/submitter
 *  - Excludes third-party and historical mentions from active patient text
 *  - Preserves negation, uncertainty, and contradictions
 *  - Extracts medications and allergies from free text and explicit context
 *  - Correctly resolves age per subject
 *
 * All tests are pure PHP — no HTTP, DB, or cache.
 */
class ClinicalInputAnalyzerTest extends TestCase
{
    private ClinicalInputAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyzer = new ClinicalInputAnalyzer();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Patient identity & attribution
    // ─────────────────────────────────────────────────────────────────────────

    public function test_self_submission_has_submitter_as_patient(): void
    {
        $result = $this->analyzer->analyze('I have a fever and headache');

        $this->assertSame('self', $result['patient_identity']['subject']);
        $this->assertTrue($result['patient_identity']['submitter_is_patient']);
        $this->assertFalse($result['patient_identity']['attribution_ambiguous']);
    }

    public function test_explicit_self_relation_in_context_overrides_text(): void
    {
        // Even when no "I" in text, explicit relation 'self' wins
        $result = $this->analyzer->analyze('chest pain since yesterday', ['patient_relation' => 'self']);

        $this->assertSame('self', $result['patient_identity']['subject']);
        $this->assertTrue($result['patient_identity']['submitter_is_patient']);
    }

    public function test_caregiver_for_child_identified_correctly(): void
    {
        // "asking for my son" triggers caregiverFor=child detection
        $result = $this->analyzer->analyze('I am asking for my son. He is 5 years old and has had a fever for 2 days.');

        $this->assertSame('child', $result['patient_identity']['subject']);
        $this->assertFalse($result['patient_identity']['submitter_is_patient']);
        $this->assertFalse($result['patient_identity']['attribution_ambiguous']);
        // Active patient text must still be non-empty (the child's symptoms are the clinical concern)
        $this->assertNotEmpty($result['active_patient_text']);
    }

    public function test_explicit_child_relation_in_context(): void
    {
        $result = $this->analyzer->analyze('high fever, cannot sleep', ['patient_relation' => 'child', 'age' => '3_months_to_4']);

        $this->assertSame('child', $result['patient_identity']['subject']);
        $this->assertFalse($result['patient_identity']['submitter_is_patient']);
        $this->assertSame('3_months_to_4', $result['patient_age_group']);
    }

    public function test_self_plus_third_party_with_active_symptoms_is_ambiguous(): void
    {
        // Both submitter and sibling have active symptoms → ambiguous, no caregiverFor pattern
        $result = $this->analyzer->analyze('I have a fever. My sister also has a fever.');

        $this->assertTrue($result['patient_identity']['attribution_ambiguous']);
        $this->assertSame('unknown', $result['patient_identity']['subject']);
    }

    public function test_self_and_spouse_both_symptomatic_is_ambiguous(): void
    {
        // "Both me and my husband have symptoms" → ambiguous
        $result = $this->analyzer->analyze('Both me and my husband have symptoms.');

        $this->assertTrue($result['patient_identity']['attribution_ambiguous']);
    }

    public function test_explicit_relation_resolves_ambiguity(): void
    {
        // With explicit patient_relation, no ambiguity
        $result = $this->analyzer->analyze('I have a fever. My sister also has a fever.', ['patient_relation' => 'self']);

        $this->assertFalse($result['patient_identity']['attribution_ambiguous']);
        $this->assertSame('self', $result['patient_identity']['subject']);
    }

    public function test_multiple_people_detected_flag(): void
    {
        // multiple_people_detected should be true when both self and third-party appear
        $result = $this->analyzer->analyze('I have a runny nose and my wife has chest pain.');

        $this->assertTrue($result['patient_identity']['multiple_people_detected']);
    }

    public function test_indonesian_caregiver_for_child_detected(): void
    {
        $result = $this->analyzer->analyze('Saya ingin tanya untuk anak saya. Dia demam sudah 3 hari.');

        $this->assertSame('child', $result['patient_identity']['subject']);
        $this->assertFalse($result['patient_identity']['submitter_is_patient']);
    }

    public function test_third_party_only_in_text_identified_as_non_self(): void
    {
        // No "I" or first-person reference — submitter is not identified as the patient
        $result = $this->analyzer->analyze('She passed out and cannot wake up.');

        // submitter_is_patient must NOT be true (may be false or null — not a confirmed self-report)
        $this->assertNotSame(true, $result['patient_identity']['submitter_is_patient']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Age extraction
    // ─────────────────────────────────────────────────────────────────────────

    public function test_age_extracted_from_explicit_context(): void
    {
        $result = $this->analyzer->analyze('I have a cough', ['patient_relation' => 'self', 'age' => '18_to_64']);

        $this->assertSame('18_to_64', $result['patient_age_group']);
    }

    public function test_single_clear_age_resolves_when_submitter_is_patient(): void
    {
        $result = $this->analyzer->analyze('I am 35 years old and I have a headache');

        // Should resolve to adult group
        $this->assertSame('18_to_64', $result['patient_age_group']);
    }

    public function test_age_ambiguous_when_multiple_people_with_different_ages(): void
    {
        // "I have a fever. My sister also has a fever." → ambiguous, so age should be null or unresolved
        $result = $this->analyzer->analyze('I have a fever. My sister also has a fever.');

        // attribution_ambiguous → patient_age_group unresolvable
        $this->assertNull($result['patient_age_group']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Active patient text segmentation
    // ─────────────────────────────────────────────────────────────────────────

    public function test_self_submission_active_text_contains_own_symptoms(): void
    {
        $result = $this->analyzer->analyze('I have a runny nose and sore throat.');

        $this->assertStringContainsString('runny nose', $result['active_patient_text']);
    }

    public function test_self_plus_nonurgent_third_party_keeps_self_in_active(): void
    {
        // The submitter's own symptoms should remain in active_patient_text
        $result = $this->analyzer->analyze('I have a runny nose. My mother had diabetes.');

        // Submitter's own complaint must be in active text
        $this->assertStringContainsString('runny nose', $result['active_patient_text']);
        // Multiple people detected
        $this->assertTrue($result['patient_identity']['multiple_people_detected']);
    }

    public function test_active_patient_text_is_never_empty_when_input_is_non_empty(): void
    {
        // The fail-safe must ensure active_patient_text is never empty when user typed something
        $result = $this->analyzer->analyze('Some complaint about something.');

        $this->assertNotEmpty($result['active_patient_text']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Negation & uncertainty preservation
    // ─────────────────────────────────────────────────────────────────────────

    public function test_negation_preserved_in_active_patient_text(): void
    {
        $result = $this->analyzer->analyze('I have a runny nose. I do not have chest pain.');

        // The active_patient_text must retain the negated clause, not strip it
        $this->assertStringContainsString('not have chest pain', $result['active_patient_text']);
    }

    public function test_uncertainty_phrases_captured(): void
    {
        $result = $this->analyzer->analyze('I maybe have a fever, not sure if it is a cold.');

        $this->assertNotEmpty($result['uncertainties']);
    }

    public function test_no_uncertainties_on_clear_definite_input(): void
    {
        $result = $this->analyzer->analyze('I have a runny nose and sore throat for 2 days.');

        $this->assertEmpty($result['uncertainties']);
    }

    public function test_missing_information_is_not_treated_as_negative_finding(): void
    {
        // A short input with no mention of severity should not set contradictions or uncertainties
        $result = $this->analyzer->analyze('fever');

        // contradictions should be empty — no info is not a clinical denial
        $this->assertEmpty($result['contradictions']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Contradictions
    // ─────────────────────────────────────────────────────────────────────────

    public function test_contradictions_detected_for_severity(): void
    {
        $result = $this->analyzer->analyze('The pain is very mild. The pain is unbearable and severe.');

        $this->assertNotEmpty($result['contradictions']);
        $types = array_column($result['contradictions'], 'type');
        $this->assertContains('severity', $types);
    }

    public function test_contradictions_detected_for_symptom_polarity(): void
    {
        $result = $this->analyzer->analyze('I have no fever. I have high fever.');

        $this->assertNotEmpty($result['contradictions']);
        $types = array_column($result['contradictions'], 'type');
        $this->assertContains('symptom_polarity', $types);
    }

    public function test_no_contradictions_on_clean_input(): void
    {
        $result = $this->analyzer->analyze('I have a mild headache for 1 day.');

        $this->assertEmpty($result['contradictions']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Medication extraction
    // ─────────────────────────────────────────────────────────────────────────

    public function test_medication_extracted_from_explicit_context(): void
    {
        $context = [
            'medications' => [
                ['name' => 'Paracetamol', 'dose' => '500mg', 'status' => 'current', 'verification' => 'catalog_matched'],
                ['name' => 'Amoxicillin', 'dose' => '250mg', 'status' => 'current', 'verification' => 'manual'],
            ],
        ];
        $result = $this->analyzer->analyze('I have a fever', $context);

        $this->assertCount(2, $result['medications']);
        $this->assertSame('Paracetamol', $result['medications'][0]['name']);
        $this->assertSame('500mg', $result['medications'][0]['dose']);
        $this->assertTrue($result['medications'][0]['verified']);
        $this->assertSame('Amoxicillin', $result['medications'][1]['name']);
        $this->assertFalse($result['medications'][1]['verified']);
    }

    public function test_medication_with_dose_detected_from_free_text(): void
    {
        $result = $this->analyzer->analyze('I took Ibuprofen 400mg this morning.');

        $names = array_column($result['medications'], 'name');
        $this->assertContains('Ibuprofen', $names);
        $found = current(array_filter($result['medications'], fn ($m) => $m['name'] === 'Ibuprofen'));
        $this->assertNotFalse($found);
        $this->assertSame('400mg', $found['dose']);
        $this->assertFalse($found['verified']); // free text — unverified
        $this->assertSame('uncertain', $found['status']); // flagged uncertain from free text
    }

    public function test_medication_extraction_does_not_include_known_stopwords(): void
    {
        // "for about 3 days since yesterday" contains no drug+dose pattern,
        // and stop-words (for, since, about) are excluded even if matched.
        $result = $this->analyzer->analyze('I took it for about 3 days since yesterday.');

        // No medication with a dose pattern should be extracted from this stopword-only input.
        $this->assertEmpty($result['medications'], 'No medications should be extracted when only stop-words are present');
    }

    public function test_explicit_context_medications_supplemented_by_free_text(): void
    {
        // Explicit context should produce catalog_matched entries; free text ones are supplemental
        $context = [
            'medications' => [
                ['name' => 'Metformin', 'dose' => '500mg', 'status' => 'current', 'verification' => 'catalog_matched'],
            ],
        ];
        $result = $this->analyzer->analyze('I took Ibuprofen 400mg', $context);

        $names = array_column($result['medications'], 'name');
        $this->assertContains('Metformin', $names);
        $this->assertContains('Ibuprofen', $names);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Allergy extraction
    // ─────────────────────────────────────────────────────────────────────────

    public function test_allergy_extracted_from_explicit_context(): void
    {
        $context = [
            'allergies' => [
                ['name' => 'Penicillin', 'reaction' => 'rash', 'status' => 'reported', 'verification' => 'manual'],
            ],
        ];
        $result = $this->analyzer->analyze('I have a cough', $context);

        $this->assertCount(1, $result['allergies']);
        $this->assertSame('Penicillin', $result['allergies'][0]['allergen']);
        $this->assertSame('rash', $result['allergies'][0]['reaction']);
        $this->assertSame('reported', $result['allergies'][0]['status']);
        $this->assertFalse($result['allergies'][0]['verified']);
    }

    public function test_allergy_detected_from_free_text(): void
    {
        $result = $this->analyzer->analyze('I am allergic to Penicillin.');

        $allergens = array_column($result['allergies'], 'allergen');
        $this->assertNotEmpty($allergens);
        // Should capture something from "allergic to Penicillin"
        $found = array_filter($result['allergies'], fn ($a) => str_contains(mb_strtolower($a['allergen']), 'penicillin'));
        $this->assertNotEmpty($found, 'Penicillin allergy should be captured from free text');
    }

    public function test_allergy_negative_statements_not_captured_as_allergens(): void
    {
        // "allergic to none" / "no allergies" should not create an allergen entry
        $result = $this->analyzer->analyze('I am not allergic to anything. No known allergies.');

        // Should be empty — none/no are excluded
        foreach ($result['allergies'] as $a) {
            // Use assertFalse with explicit check to stay compatible with PHPUnit 9+
            $this->assertFalse(
                (bool) preg_match('/^(none|no|nothing|unknown)$/i', $a['allergen']),
                "Allergen '{$a['allergen']}' should not be a negative/unknown statement"
            );
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Output structure
    // ─────────────────────────────────────────────────────────────────────────

    public function test_output_has_all_required_keys(): void
    {
        $result = $this->analyzer->analyze('I have a fever');

        $required = [
            'patient_identity', 'active_patient_text', 'non_patient_notes',
            'historical_notes', 'patient_age_group', 'ages_detected',
            'chronology', 'uncertainties', 'contradictions',
            'medications', 'allergies',
        ];
        foreach ($required as $key) {
            $this->assertArrayHasKey($key, $result, "Missing key: {$key}");
        }
    }

    public function test_identity_has_all_required_subkeys(): void
    {
        $result = $this->analyzer->analyze('I have a fever');

        $identity = $result['patient_identity'];
        foreach (['subject', 'submitter_is_patient', 'attribution_ambiguous'] as $key) {
            $this->assertArrayHasKey($key, $identity, "Identity missing key: {$key}");
        }
    }

    public function test_empty_text_returns_safe_defaults(): void
    {
        $result = $this->analyzer->analyze('');

        $this->assertSame('', $result['active_patient_text']);
        $this->assertIsArray($result['medications']);
        $this->assertIsArray($result['allergies']);
        $this->assertIsArray($result['uncertainties']);
        $this->assertIsArray($result['contradictions']);
    }

    public function test_explicit_context_invalid_values_are_sanitized(): void
    {
        // Status values outside allowed set default to 'current' / 'reported'
        $context = [
            'medications' => [
                ['name' => 'Aspirin', 'dose' => '100mg', 'status' => 'invalid_status', 'verification' => 'catalog_matched'],
            ],
            'allergies' => [
                ['name' => 'Sulfa', 'status' => 'invalid_status'],
            ],
        ];
        $result = $this->analyzer->analyze('I have chest pain', $context);

        $this->assertSame('current', $result['medications'][0]['status']);
        $this->assertSame('reported', $result['allergies'][0]['status']);
    }
}
