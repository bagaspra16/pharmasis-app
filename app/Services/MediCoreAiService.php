<?php

namespace App\Services;

use App\Services\Evidence\EvidenceService;
use App\Services\Quality\ResponseQuality;
use App\Services\Triage\TriageService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * MediCore AI — Intelligent Medical Intent Router
 *
 * Classifies free-form user input into one of three operational routes:
 *  • medi_facts  — educational/factual query, no active symptoms
 *  • medi_check  — active personal symptoms reported
 *  • medi_combo  — factual question + active symptoms simultaneously
 *
 * For emergencies (chest pain, stroke signs, severe dyspnoea, etc.) it
 * overrides all routes and returns an emergency_alert payload immediately.
 *
 * Output always conforms to the MediCore JSON schema so the frontend can
 * render adaptive UI components without additional parsing.
 */
class MediCoreAiService
{
    private const MODEL = 'openai/gpt-oss-120b';

    // Cache medi_facts responses for 7 days (facts don't change often).
    // medi_check / medi_combo are never cached (personal + contextual).
    private const FACTS_CACHE_TTL_DAYS = 7;

    public function __construct(private GroqService $groq, private EvidenceService $evidence, private TriageService $triage, private ResponseQuality $quality) {}

    /**
     * Main entry point.
     *
     * @param  string      $input   Raw user input (symptom description, question, or both)
     * @param  string      $lang    'en' | 'id' | ... | 'auto'
     * @param  string|null $uiLang  Optional UI language fallback when input text is language-neutral
     * @return array                Structured MediCore JSON payload
     */
    public function process(string $input, string $lang = 'auto', ?string $uiLang = null): array
    {
        $input        = trim(substr(strip_tags($input), 0, 2000));
        $resolvedLang = LanguageDetector::resolve($lang, $input, $uiLang);
        $langInstr    = $this->langInstruction($resolvedLang);

        if (empty($input)) {
            $emptyMsg = $resolvedLang === 'id'
                ? 'Input kosong. Tolong ketik gejala atau pertanyaan medis kamu.'
                : 'Empty input. Please enter your symptoms or medical question.';
            return $this->errorPayload($emptyMsg, $resolvedLang);
        }

        // Rule-based warning signs first: instant, and works if the AI service is down.
        // Analyze patient attribution so third-party historical mentions do not false-trigger.
        $analysis = app(\App\Services\Intake\ClinicalInputAnalyzer::class)->analyze($input);
        $activeText = $analysis['active_patient_text'] !== '' ? $analysis['active_patient_text'] : $input;
        if ($alert = $this->triage->emergencyFromText($activeText, $resolvedLang)) {
            return $this->buildEmergencyPayload(['emergency_message' => $alert['meaning']], $resolvedLang, $alert);
        }

        try {
            // Phase 1: Intent classification + emergency check
            $classifyResult = $this->classify($input, $langInstr);

            // Emergency override: return immediately without further AI calls
            if (!empty($classifyResult['is_emergency'])) {
                return $this->buildEmergencyPayload($classifyResult, $resolvedLang);
            }

            $classification  = $classifyResult['classification'] ?? 'medi_check';
            if (!in_array($classification, ['medi_facts', 'medi_check', 'medi_combo'], true)) {
                $classification = 'medi_check';
            }
            $confidence      = (float) ($classifyResult['confidence_score'] ?? 0.80);
            $summaryTitle    = $classifyResult['summary_title'] ?? '';
            $intentReasoning = $classifyResult['intent_reasoning'] ?? '';
            $entities        = $classifyResult['detected_entities'] ?? null;

            // medi_check routes directly to the authoritative screening pipeline (/medicheck/screen + /medicheck/conclude).
            // Skip duplicate screening/conclusion/evidence/quality LLM work here to avoid discarded calls and latency.
            if ($classification === 'medi_check') {
                return $this->assemblePayload(
                    classification:   $classification,
                    confidence:       $confidence,
                    summaryTitle:     $summaryTitle,
                    intentReasoning:  $intentReasoning,
                    entities:         $entities,
                    resolvedLang:     $resolvedLang,
                );
            }

            // Phase 2: Branch-specific factual knowledge processing (medi_facts & medi_combo)
            $cacheKey = 'medicore_facts_v5_' . md5($input . '_' . $resolvedLang) . ($this->quality->isActive() ? '_q1' : '');

            if ($classification === 'medi_facts' && Cache::has($cacheKey)) {
                return Cache::get($cacheKey);
            }

            // Sources are retrieved first so the factual answer can be written from them.
            $grounding = $this->evidence->ground($input, generalEducation: $classification === 'medi_facts');
            $grounded  = trim($langInstr . "\n\n" . $grounding['block'] . "\n\n" . $this->quality->rules());

            // Both medi_facts and medi_combo need grounded educational facts + dual-mode reference brief.
            // For medi_combo, screening questions and personalized triage conclusions are handled authoritatively
            // by /medicheck/screen and /medicheck/conclude (never generated twice here).
            $factsPayload = $this->generateFactsPayload($input, $grounded);
            $conclusions  = $this->generateFactsConclusions($input, $grounded);
            $guard = new \App\Services\Quality\MedicationAdviceGuard();
            [$factsPayload, $withheldFacts] = $guard->apply($factsPayload, 'patient');
            [$patient, $withheldPatient] = $guard->apply(is_array($conclusions['patient_mode'] ?? null) ? $conclusions['patient_mode'] : [], 'patient');
            [$clinical, $withheldClinical] = $guard->apply(is_array($conclusions['clinician_mode'] ?? null) ? $conclusions['clinician_mode'] : [], 'doctor');
            $conclusions['patient_mode'] = $patient;
            $conclusions['clinician_mode'] = $clinical;
            $withheld = $withheldFacts + $withheldPatient + $withheldClinical;
            // Server owns the educational notice; never display a generic
            // model-generated prescription disclaimer on an unrelated topic.
            unset($factsPayload['disclaimer']);
            if ($withheld > 0) {
                $factsPayload['medication_safety'] = ['withheld'=>$withheld,'notice'=>trans('report.medication_notice', [], $resolvedLang)];
            }


            $report = null;
            if ($this->quality->isActive()) {
                [$checked, $report] = $this->quality->apply(
                    ['facts' => $factsPayload, 'conclusions' => $conclusions],
                    $input, [], $resolvedLang, general: true
                );
                $factsPayload = $checked['facts'] ?? null;
                $conclusions  = $checked['conclusions'] ?? null;
            }

            // Phase 3: Assemble final structured payload
            $result = $this->assemblePayload(
                classification:   $classification,
                confidence:       $confidence,
                summaryTitle:     $summaryTitle,
                intentReasoning:  $intentReasoning,
                entities:         $entities,
                factsPayload:     $factsPayload,
                screeningPayload: null,
                conclusions:      $conclusions,
                resolvedLang:     $resolvedLang,
            );

            $result['evidence'] = $this->evidence->assess(
                ['facts' => $factsPayload, 'conclusions' => $conclusions],
                $input,
                $resolvedLang,
                grounding: $grounding
            );

            if ($report) {
                $result['quality'] = $report;
            }

            // An unchecked answer is not cached, so the next request retries the check.
            if ($classification === 'medi_facts' && $result['evidence']['status'] !== 'unavailable') {
                Cache::put($cacheKey, $result, now()->addDays(self::FACTS_CACHE_TTL_DAYS));
            }

            return $result;

        } catch (\RuntimeException $e) {
            Log::error('MediCoreAiService RuntimeException', ['message' => $e->getMessage()]);
            throw $e;
        } catch (\Exception $e) {
            Log::error('MediCoreAiService unexpected error', ['message' => $e->getMessage()]);
            $errMsg = $resolvedLang === 'id'
                ? 'Terjadi kesalahan tidak terduga. Coba lagi nanti.'
                : 'An unexpected error occurred. Please try again.';
            return $this->errorPayload($errMsg, $resolvedLang);
        }
    }

    // Phase 1: Classification & Semantic Intent Analysis

    private function classify(string $input, string $langInstr): array
    {
        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are MediCore AI, an elite clinical intent router and triage intelligence system. "
              . "Your primary objective is to analyze user input with deep semantic and medical accuracy, classify its operational intent into exactly ONE route (`medi_facts`, `medi_check`, or `medi_combo`), and detect any life-threatening medical emergencies.\n\n"
              . "SEMANTIC INTENT FRAMEWORK:\n"
              . "Evaluate the input along three core clinical axes:\n"
              . "A. Experiential vs Objective (Ownership): Does the user report personal/active physical symptoms (first-person or family member: 'saya', 'keluarga saya', 'my head hurts', 'anak demam') vs asking an impersonal/academic question ('dosis parasetamol', 'apa itu diabetes')?\n"
              . "B. Actionable Triage vs Knowledge Retrieval: Is the user seeking diagnostic evaluation/symptom screening vs seeking pharmacology, disease mechanism, dosage, or health advice?\n"
              . "C. Dual Intent (Hybrid): Does the input combine active personal symptom complaints WITH specific informational/pharmacological queries?\n\n"
              . "EXACT CLASSIFICATION RULES:\n"
              . "1. `medi_facts` (Pure Educational / Knowledge Query):\n"
              . "   - User asks about drug indications, dosages, side effects, physiological mechanisms, lab value interpretations, or general health facts.\n"
              . "   - CRITICAL: NO active personal symptoms or ongoing patient discomfort are reported.\n"
              . "   - Examples: 'Berapa dosis aman parasetamol?', 'Apakah amlodipine bisa bikin batuk?', 'Berapa gula darah normal puasa?'\n\n"
              . "2. `medi_check` (Active Symptom Triage & Screening):\n"
              . "   - User reports active personal symptoms, physical discomfort, onset of illness, or distress (experienced by user or a dependant).\n"
              . "   - User requires clinical symptom screening, differential assessment, and triage guidance.\n"
              . "   - Examples: 'Kepala saya pusing berputar dan mual sejak tadi pagi.', 'Anak saya demam 38.5C dan batuk berdahak.'\n\n"
              . "3. `medi_combo` (Dual Intent — Active Symptom + Specific Factual Query):\n"
              . "   - User simultaneously presents active personal symptoms AND explicitly asks a factual/medical/pharmacological question.\n"
              . "   - Examples: 'Saya minum amlodipine 5 hari dan sekarang batuk kering terus, kenapa obat ini bikin batuk dan berbahaya gak?', 'Gula darah saya 260 mg/dL dan kaki kesemutan, kenapa bisa kesemutan dan obat apa yang cocok?'\n\n"
              . "EMERGENCY RED FLAGS — If ANY of these are detected as CURRENT symptoms of the actual patient (NOT negated, NOT uncertain/hypothetical, and NOT past history of another person), set is_emergency=true IMMEDIATELY:\n"
              . "• Acute chest pain radiating to arm, neck, jaw, or back\n"
              . "• Severe sudden dyspnoea, choking, or respiratory distress\n"
              . "• Stroke red flags (FAST): sudden facial drooping, arm weakness, slurred speech\n"
              . "• Anaphylaxis / severe systemic allergic reaction (lip/throat swelling, stridor)\n"
              . "• Sudden loss of consciousness, unresponsiveness, or status epilepticus\n"
              . "• Active severe uncontrolled hemorrhage or major trauma\n"
              . "• Suicidal ideation, acute psychosis, or self-harm threat\n\n"
              . "SAFETY INTEGRITY RULES:\n"
              . "• NEVER set is_emergency=true when the user denies a red-flag symptom ('no chest pain', 'tidak sesak'), expresses uncertainty ('not sure if chest pain'), asks a general/hypothetical question ('can ibuprofen cause chest pain?'), or mentions a relative's resolved past medical history.\n"
              . "• Distinguish the actual patient from the person submitting the message.\n\n"
              . "CRITICAL: Return ONLY valid JSON. No conversational text or markdown wrappers.\n{$langInstr}",
            ],
            ['role' => 'user', 'content' =>
                "User input: \"{$input}\"\n\n"
              . "Analyze intent and return JSON with EXACTLY this structure:\n"
              . '{"classification":"medi_facts|medi_check|medi_combo",'
              . '"confidence_score":0.95,'
              . '"intent_reasoning":"Precise 1-sentence explanation of why this input maps to the selected classification based on ownership and intent.",'
              . '"detected_entities":{"symptoms":[],"medications":[],"medical_concepts":[]},'
              . '"summary_title":"Short descriptive title of the topic (max 8 words)",'
              . '"is_emergency":false,'
              . '"emergency_message":"Only fill if is_emergency=true: calm, direct clinical instructions to contact emergency services immediately, without phone numbers, emojis, or exclamation marks"}'
            ],
        ], ['temperature' => 0.1, 'max_tokens' => 1500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        return $this->parseJson($raw, 'classify');
    }

    // Phase 2a: medi_facts

    private function generateFactsPayload(string $input, string $langInstr): array
    {
        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are a clinical pharmacologist & medical reference editor. Answer the exact question first in clear, concise, everyday language, "
              . "then provide one to four genuinely relevant facts with short descriptive headings. Do not add unrelated points to fill a quota. "
              . "Explain essential medical terminology simply, distinguish established knowledge from uncertainty, and avoid repetition, sensationalism, or clinical claims unsupported by provided sources. "
              . "Never give a personalized diagnosis, medication choice, administration, dosage, or treatment regimen. Mention safety context only as relevant. "
              . "Do not invent citations or URLs. CRITICAL: Return ONLY valid JSON.\n{$langInstr}",
            ],
            ['role' => 'user', 'content' =>
                "Medical question: \"{$input}\"\n\n"
              . "Return JSON:\n"
              . '{"core_explanation":"Direct 1-2 short sentences answering the exact question in plain language, concise enough for a social preview (around 220 characters when possible; never omit important safety context)",'
              . '"key_points":['
              .   '{"heading":"Context-appropriate clinical heading 1","content":"concise clinical point"},'
              .   '{"heading":"Context-appropriate clinical heading 2","content":"concise clinical point"},'
              .   '{"heading":"Context-appropriate clinical heading 3","content":"concise clinical point"}'
              . '],'
              . '"disclaimer":"Clinical reference information only; verify dosing and contraindications against patient history."}'
            ],
        ], ['temperature' => 0.2, 'max_tokens' => 2500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        // References come only from EvidenceService, never from the model.
        return array_diff_key($this->parseJson($raw, 'facts_payload'), ['medical_sources' => 1, 'fact_badge' => 1]);
    }

    private function generateFactsConclusions(string $input, string $langInstr): array
    {
        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are MediCore AI generating clinical dual-mode reference briefs. Avoid chatty openings or filler; "
              . "present only genuinely relevant supplemental information for patients (plain, objective terms) and clinicians "
              . "(technical context when relevant). Do not repeat the core answer or invent a clinical scenario, differential, workup or regimen for a general factual question. "
              . "Leave irrelevant fields empty. Never prescribe or give individualized medication instructions. CRITICAL: Return ONLY valid JSON.\n{$langInstr}",
            ],
            ['role' => 'user', 'content' =>
                "Medical question: \"{$input}\"\n\n"
              . "Return JSON:\n"
              . '{"patient_mode":{'
              .   '"explanation":"Plain language explanation for everyday people",'
              .   '"self_care_tips":["actionable tip 1","tip 2"],'
              .   '"recommended_specialist":"e.g., General Practitioner"'
              . '},'
              . '"clinician_mode":{'
              .   '"differential_diagnoses":[{"disease":"...","icd_10":"...","likelihood":"High|Moderate|Low"}],'
              .   '"pathophysiology":"Precise pathophysiological explanation",'
              .   '"recommended_workup":["diagnostic test 1","test 2"],'
              .   '"drug_regimen_considerations":"Pharmacological considerations or N/A"'
              . '}}'
            ],
        ], ['temperature' => 0.3, 'max_tokens' => 3000, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        $parsed = $this->parseJson($raw, 'facts_conclusions');
        if (isset($parsed['clinician_mode']['drug_regimen_considerations'])
            && is_string($parsed['clinician_mode']['drug_regimen_considerations'])) {
            $text = trim($parsed['clinician_mode']['drug_regimen_considerations']);
            $parsed['clinician_mode']['drug_regimen_considerations'] = ($text !== '' && strtoupper($text) !== 'N/A')
                ? [$text]
                : [];
        }
        return $parsed;
    }

    // Emergency

    private function buildEmergencyPayload(array $classifyResult, string $lang, ?array $triage = null): array
    {
        $isId = $lang === 'id';
        $rawMessage = (string) ($classifyResult['emergency_message'] ?? '');
        $cleanMessage = trim((string) preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', '', $rawMessage));

        return [
            'classification'   => 'emergency_alert',
            'resolved_lang'    => $lang,
            'confidence_score' => 1.0,
            'summary_title'    => $isId ? 'Kondisi Darurat Medis Terdeteksi' : 'Medical Emergency Detected',
            'is_emergency'     => true,
            'emergency_alert'  => [
                'title'         => $isId ? 'Penanganan Gawat Darurat Diperlukan' : 'Immediate Emergency Care Required',
                'message'       => $cleanMessage !== '' ? $cleanMessage : (
                    $isId
                    ? 'Gejala yang Anda laporkan mengindikasikan potensi kondisi medis darurat. Segera hubungi layanan gawat darurat atau menuju IGD rumah sakit terdekat.'
                    : 'The symptoms you reported indicate a potential medical emergency. Contact emergency services or proceed to the nearest emergency department immediately.'
                ),
                'emergency_numbers' => ['id' => '119', 'international' => '112'],
                'actions'           => $isId
                    ? ['Hubungi layanan gawat darurat setempat atau IGD terdekat', 'Segera menuju unit gawat darurat tanpa menunda', 'Jangan berkendara sendiri; minta orang terdekat mendampingi']
                    : ['Call your local emergency number immediately', 'Proceed to the nearest Emergency Department', 'Do not drive yourself; have someone stay with you'],
            ],
            'ui_route' => [
                'show_fact_card'      => false,
                'show_screening_card' => false,
                'layout_mode'         => 'emergency',
            ],
            'medical_facts_payload' => null,
            'screening_payload'     => null,
            'conclusions'           => null,
            'triage'                => $triage,
        ];
    }

    // Assembly

    private function assemblePayload(
        string  $classification,
        float   $confidence,
        string  $summaryTitle,
        string  $intentReasoning = '',
        ?array  $entities = null,
        ?array  $factsPayload = null,
        ?array  $screeningPayload = null,
        ?array  $conclusions = null,
        string  $resolvedLang = 'en',
    ): array {
        $showFact      = in_array($classification, ['medi_facts', 'medi_combo']);
        $showScreening = in_array($classification, ['medi_check', 'medi_combo']);
        $layoutMode    = match ($classification) {
            'medi_facts' => 'single_knowledge_wiki',
            'medi_check' => 'screening_flow',
            'medi_combo' => 'split_edu_screening',
            default      => 'screening_flow',
        };

        $payload = [
            'classification'        => $classification,
            'resolved_lang'         => $resolvedLang,
            'confidence_score'      => $confidence,
            'summary_title'         => $summaryTitle,
            'intent_reasoning'      => $intentReasoning,
            'detected_entities'     => $entities ?? ['symptoms' => [], 'medications' => [], 'medical_concepts' => []],
            'is_emergency'          => false,
            'ui_route'              => [
                'show_fact_card'      => $showFact,
                'show_screening_card' => $showScreening,
                'layout_mode'         => $layoutMode,
            ],
            'conclusions'           => $conclusions,
        ];

        if ($factsPayload !== null) {
            $payload['medical_facts_payload'] = $factsPayload;
        }
        if ($screeningPayload !== null) {
            $payload['screening_payload'] = $screeningPayload;
        }

        return $payload;
    }

    // Helpers

    private function errorPayload(string $message, string $lang): array
    {
        return [
            'classification'        => 'error',
            'resolved_lang'         => $lang,
            'confidence_score'      => 0.0,
            'summary_title'         => 'Error',
            'is_emergency'          => false,
            'error'                 => $message,
            'ui_route'              => ['show_fact_card' => false, 'show_screening_card' => false, 'layout_mode' => 'error'],
            'medical_facts_payload' => null,
            'screening_payload'     => null,
            'conclusions'           => null,
        ];
    }

    private function langInstruction(string $lang): string
    {
        $langNames = [
            'id' => 'Bahasa Indonesia',
            'ja' => 'Japanese (日本語)',
            'es' => 'Spanish (Español)',
            'zh' => 'Simplified Chinese (简体中文)',
            'ar' => 'Arabic (العربية)',
            'fr' => 'French (Français)',
            'de' => 'German (Deutsch)',
            'ko' => 'Korean (한국어)',
            'pt' => 'Portuguese (Português)',
            'ru' => 'Russian (Русский)',
            'en' => 'English',
        ];

        $targetName = $langNames[$lang] ?? 'English';

        return "LANGUAGE DIRECTIVE (MANDATORY): You MUST write every single field of your JSON response — including facts, titles, summaries, conclusions, self-care steps, and clinical reasoning — entirely and naturally in {$targetName}. Do NOT mix with other languages. Use concise, natural professional sentences. Avoid decorative em dashes; use periods or commas instead. Preserve medication identifiers, numerical values, source quotations and all clinical safety constraints. No exceptions.";
    }

    private function parseJson(string $raw, string $step): array
    {
        $clean   = preg_replace('/```(?:json)?\s*([\s\S]*?)```/i', '$1', trim($raw));
        $clean   = trim($clean);
        $decoded = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning("MediCoreAiService {$step} JSON parse error", [
                'raw'   => substr($raw, 0, 600),
                'error' => json_last_error_msg(),
            ]);
            return ['_raw' => $clean, '_error' => 'JSON parse failed at: ' . $step];
        }

        return $decoded;
    }
}
