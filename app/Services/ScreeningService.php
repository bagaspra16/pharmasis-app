<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class ScreeningService
{
    const MODEL = 'openai/gpt-oss-120b';

    public function __construct(private GroqService $groq) {}

    /**
     * Generate 3-5 focused screening questions tailored to the patient's first
     * complaint. The fixed role question (doctor vs patient) is appended by the
     * controller — not here — so its shape and values are guaranteed.
     *
     * @return array<int,array<string,mixed>>  List of question objects.
     */
    public function generateQuestions(string $firstPrompt, string $lang = 'auto', string $covered = ''): array
    {
        $resolvedLang = $lang === 'auto' ? $this->detectLang($firstPrompt) : $lang;
        $langInstr    = $this->langInstruction($resolvedLang);

        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are an expert clinical intake specialist conducting a focused screening interview. "
              . "Given the patient's initial complaint, generate 3 to 5 SHORT, highly relevant follow-up questions "
              . "whose only goal is to gather enough detailed clinical context (onset, duration, severity, "
              . "location, associated symptoms, triggers, aggravating/relieving factors, relevant history, "
              . "current medications) to later form a clear conclusion about the patient's problem. "
              . "Ask ONLY what is genuinely useful for THIS specific complaint — do not pad with generic questions. "
              . "For each question, when it makes sense, offer 2-5 quick-choice options the user can tap; always also allow free text. "
              . "For a complaint clearly unrelated to health, return only input_status=out_of_scope. When no interpretable health issue is present return only input_status=needs_clarification. Never reject an actual symptom only because it lacks detail. "
              . "Do NOT ask whether the user is a doctor or patient — that question is handled separately. "
              . "CRITICAL: Return ONLY valid JSON starting with { and ending with }. No conversational text.\n{$langInstr}"],
            ['role' => 'user', 'content' =>
                "Patient's initial complaint: {$firstPrompt}\n\n"
              . ($covered === '' ? '' : "Already asked or answered, do NOT ask again in any wording:\n{$covered}\n\n")
              . "Return JSON with EXACTLY this structure:\n"
              . '{"questions":[{'
              . '"id":"q1",'
              . '"question":"the follow-up question text",'
              . '"hint":"a short helper line clarifying why you ask or how to answer (optional, can be empty)",'
              . '"choices":["quick option 1","quick option 2"],'
              . '"allow_multiple":false,'
              . '"free_text":true'
              . '}]}'
              . "\nProvide between 3 and 5 questions. Use an empty choices array [] if a question is best answered freely."
            ],
        ], ['temperature' => 0.4, 'max_tokens' => 2500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        $parsed = $this->parseJson($raw, 'screen_questions');
        if ($feedback = MedicalInputFeedback::code($parsed)) {
            throw new MedicalInputFeedbackException($feedback);
        }
        $questions = $parsed['questions'] ?? [];

        // Guard: clamp to 3-5 and normalize shape so the frontend never breaks.
        $questions = array_slice(array_values(array_filter($questions, fn($q) => !empty($q['question']))), 0, 5);

        return array_map(function ($q, $i) {
            return [
                'id'             => $q['id'] ?? ('q' . ($i + 1)),
                'question'       => (string) ($q['question'] ?? ''),
                'hint'           => (string) ($q['hint'] ?? ''),
                'choices'        => array_values(array_filter((array) ($q['choices'] ?? []), fn($c) => is_string($c) && $c !== '')),
                'allow_multiple' => (bool) ($q['allow_multiple'] ?? false),
                'free_text'      => array_key_exists('free_text', $q) ? (bool) $q['free_text'] : true,
                'is_role'        => false,
            ];
        }, $questions, array_keys($questions));
    }

    /**
     * Produce the final conclusion, branched by role.
     *
     * @param  array<int,array{question:string,answer:string}> $qa
     * @param  string $role  'doctor' or 'patient'
     */
    public function conclude(string $firstPrompt, array $qa, string $role, string $lang = 'auto', string $reference = '', string $structuredContext = ''): array
    {
        $resolvedLang = $lang === 'auto' ? $this->detectLang($firstPrompt) : $lang;
        $langInstr    = trim($this->langInstruction($resolvedLang) . "\n\n" . $reference);
        $transcript   = $this->buildTranscript($firstPrompt, $qa, $structuredContext);

        return $role === 'doctor'
            ? $this->concludeDoctor($transcript, $langInstr)
            : $this->concludePatient($transcript, $langInstr);
    }

    // ── Doctor branch ─────────────────────────────────────────────────────────
    private function concludeDoctor(string $transcript, string $langInstr): array
    {
        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are preparing an AI-generated consultation-support draft for a licensed healthcare clinician, not acting as the treating physician. "
              . "Use crisp medical documentation style (SOAP Assessment & Plan "
              . "precision — ZERO conversational filler, ZERO generic textbook boilerplate). "
              . "Synthesize pertinent positives, pertinent negatives, timeline, and unanswered/missing clinical slots in "
              . "`clinical_summary`. For each differential diagnosis, cite specific supporting vs discriminating clinical "
              . "features in this patient. Include focused physical examination or diagnostic workup considerations for clinician review in `workup`. "
              . "CLINICAL INTEGRITY RULES: Distinguish the actual patient from the submitter/caregiver and never "
              . "attribute another person's symptoms, age, or history to the patient. Preserve negations, uncertainty, "
              . "chronology, and flag contradictions without inventing resolutions. Never treat missing/unanswered "
              . "information (such as allergies or medications) as 'none', and flag unverified medication names as unconfirmed. Do not present an established diagnosis, a prescription or clinician sign-off. Drug and interaction information is illustrative reference only; include only when supported and appropriate, otherwise return empty lists. Do not generate patient-specific dose, frequency, duration, or route instructions. Keep those schema fields empty. Drug names, if genuinely relevant, are provisional reference options only for clinician review. Never invent findings, evidence, or ICD codes. If a code cannot be justified, return an empty string. "
              . "For a transcript unrelated to health or with no interpretable concern, return only an input_status of out_of_scope or needs_clarification respectively. Do not invent a clinical report. Never apply this to a genuine symptom or safety concern solely because details are missing. "
              . "CRITICAL: Return ONLY valid JSON starting with { and ending with }. No markdown or prose outside JSON.\n{$langInstr}"],
            ['role' => 'user', 'content' =>
                "Screening transcript:\n{$transcript}\n\n"
              . "Return JSON with EXACTLY this structure:\n"
              . '{"mode":"doctor",'
              . '"differential":[{"name":"condition","likelihood":"High|Moderate|Low","rationale":"supporting features vs discriminating/opposing features in this case"}],'
              . '"workup":["targeted physical exam maneuver, vitals check, or diagnostic test to narrow differential"],'
              . '"drugs":[{"name":"Drug/INN","generic":"INN","drug_class":"class","dose":"empty","frequency":"empty","duration":"empty","route":"empty","mechanism":"concise mechanism (1 sentence)","contraindications":["key allergy, organ, or age contraindication"],"notes":"renal/hepatic/allergy caution or clinical pearl"}],'
              . '"interactions":[{"drug_a":"...","drug_b":"...","severity":"Avoid|Caution|Monitor","effect":"mechanism/outcome","management":"specific clinical action"}],'
              . '"management":["targeted clinical or non-pharmacologic intervention"],'
              . '"red_flags":["objective escalation or ED referral threshold"],'
              . '"icd10":"e.g. J06.9",'
              . '"clinical_summary":"concise provisional clinical summary synthesizing reported age/patient, onset, pertinent positives and negatives, and missing safety history"}'
            ],
        ], ['temperature' => 0.25, 'max_tokens' => 4500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        return $this->validatedConclusion($raw, 'doctor');
    }

    // ── Patient branch ──────────────────────────────────────────────────────
    private function concludePatient(string $transcript, string $langInstr): array
    {
        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are a senior clinical educator delivering a clear, objective, patient-friendly health assessment. "
              . "ANTI-SLOP & CLINICAL COMMUNICATION RULES: "
              . "1) NO sycophantic chatbot greetings, hollow praise, or robotic filler ('I understand how worrying...', 'Tenang saja...', 'Remember, everyone is different', 'It is important to listen to your body'). "
              . "2) Lead with a calm, respectful summary in the actual patient's everyday language. Use short, readable sentences or short paragraphs. Explain the reported concern first in everyday words, then separate practical non-drug self-care from lifestyle adjustments and clear signs for seeking care. Avoid medical jargon or explain essential terms immediately in familiar words. Never speculate about environmental exposures or causes not reported by the person. Do not write like a clinician or claim a diagnosis. "
              . "3) Ground explanations specifically in what the patient actually reported (symptoms, duration, patient group, and key negatives/history). "
              . "4) Make `self_care` and `lifestyle` concrete, practical steps (e.g., exact hydration/rest/monitoring guidance) — never pad lists with generic filler or repeat the same point across bullets. "
              . "5) Keep `when_to_seek_care` sharp and objective (specific warning signs and timeframe thresholds). 6) Never instruct a patient to start, stop, change, administer or dose a medication. Use only non-drug self-care when safe. For medicines, advise consultation with a licensed doctor or pharmacist. Do not include drug-specific prescriptions or numerical dosing. "
              . "CLINICAL INTEGRITY RULES: Address the actual patient (e.g. if a caregiver is asking for a child or parent, "
              . "tailor guidance to that patient). Preserve negations, uncertainty, and timeline. "
              . "Never assume missing allergy or medication info means 'none'. Flag unverified medication names as needing confirmation. "
              . "For a transcript unrelated to health or with no interpretable concern, return only an input_status of out_of_scope or needs_clarification respectively. Do not invent a clinical report. Never apply this to a genuine symptom or safety concern solely because details are missing. "
              . "CRITICAL: Return ONLY valid JSON starting with { and ending with }. No markdown or prose outside JSON.\n{$langInstr}"],
            ['role' => 'user', 'content' =>
                "Screening transcript:\n{$transcript}\n\n"
              . "Return JSON with EXACTLY this structure:\n"
              . '{"mode":"patient",'
              . '"reassurance":"1 concise factual sentence synthesizing the reported complaint, duration, and patient context (no filler greeting)",'
              . '"assumed_condition":{"name":"possible explanation in everyday words, not a confirmed diagnosis","plain_explanation":"direct 2-3 short everyday sentences linking reported symptoms and timeline to why this might fit and what remains uncertain"},'
              . '"self_care":["specific practical care measure (concrete step, not vague filler)"],'
              . '"lifestyle":["specific supportive routine or trigger avoidance measure"],'
              . '"when_to_seek_care":"clear objective signs and timeframe threshold that require prompt medical or emergency evaluation",'
              . '"which_doctor":"appropriate clinician or facility type, translated naturally in the required response language",'
              . '"what_to_ask_doctor":["plain-language question the patient can ask about evaluation or safe treatment"],'
              . '"disclaimer":"short localized statement that this is education and consultation preparation, not diagnosis or treatment"}'
            ],
        ], ['temperature' => 0.35, 'max_tokens' => 3500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        return $this->validatedConclusion($raw, 'patient');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function buildTranscript(string $firstPrompt, array $qa, string $structuredContext = ''): string
    {
        $lines = ["Initial complaint: {$firstPrompt}", ''];
        if ($structuredContext !== '') {
            $lines[] = $structuredContext;
            $lines[] = '';
        }
        foreach ($qa as $pair) {
            $q = trim((string) ($pair['question'] ?? ''));
            $a = trim((string) ($pair['answer'] ?? ''));
            if ($q === '' && $a === '') continue;
            $lines[] = "Q: {$q}";
            $lines[] = "A: " . ($a !== '' ? $a : '(no answer)');
        }
        return implode("\n", $lines);
    }

    /**
     * Detect dominant language from free text via shared LanguageDetector.
     */
    private function detectLang(string $text): string
    {
        return LanguageDetector::resolve('auto', $text);
    }

    /**
     * Build a hard language directive from an already-resolved language code.
     * This removes ambiguity — the AI is told exactly which language to use,
     * not asked to guess.
     */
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

        return "LANGUAGE DIRECTIVE (MANDATORY): Write every user-visible free-text value in {$targetName}, including names of medical conditions, question text, hints, explanations, clinical or self-care advice and choice labels. Translate prose placeholders in the schema; they are examples, never literal response wording. Keep JSON keys and machine-readable enum values unchanged (mode: patient/doctor, likelihood: High/Moderate/Low, severity: Avoid/Caution/Monitor), and preserve ICD-10 codes, medication identifiers, numeric values, units, and verbatim reference quotations. Do not mix other languages in authored prose. Preserve clinical safety constraints, all claims of uncertainty and negations.";
    }

    /** Return a report only when output is a JSON object; role is server-controlled. */
    private function validatedConclusion(?string $raw, string $role): array
    {
        $result = $this->parseJson($raw ?? '', 'conclude_' . $role);
        if ($feedback = MedicalInputFeedback::code($result)) {
            return ['success' => false, 'code' => $feedback];
        }
        if (!$result || isset($result['_error']) || array_is_list($result)) {
            throw new \RuntimeException('Invalid MediCheck conclusion payload');
        }
        // A partial report is allowed (missing clinical context is normal), but
        // a mode-only or arbitrary JSON object is not a successful conclusion.
        $fields = $role === 'doctor'
            ? ['clinical_summary', 'differential', 'workup', 'management', 'red_flags']
            : ['reassurance', 'assumed_condition', 'self_care', 'lifestyle', 'when_to_seek_care', 'which_doctor', 'what_to_ask_doctor'];
        $payload = array_intersect_key($result, array_flip($fields));
        $hasText = static function ($value) use (&$hasText): bool {
            if (is_string($value)) {
                return trim($value) !== '';
            }
            if (is_array($value)) {
                foreach ($value as $entry) {
                    if ($hasText($entry)) {
                        return true;
                    }
                }
            }
            return false;
        };
        if (!$hasText($payload)) {
            throw new \RuntimeException('MediCheck conclusion contains no report content');
        }
        // Urgency is exclusively produced by TriageService, never by generated prose.
        unset($result['triage'], $result['severity'], $result['urgency']);
        $result['mode'] = $role;
        return $result;
    }

    private function parseJson(string $raw, string $step): array
    {
        $clean = preg_replace('/```(?:json)?\s*([\s\S]*?)```/i', '$1', trim($raw));
        $clean = trim($clean);

        $decoded = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning("ScreeningService {$step} JSON parse error", [
                'error' => json_last_error_msg(),
            ]);
            return ['_raw' => $clean, '_error' => 'JSON parse failed'];
        }

        return $decoded;
    }
}
