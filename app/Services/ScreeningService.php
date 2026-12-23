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
                "You are an attending physician authoring a concise, rigorous clinical assessment and management note "
              . "for a fellow healthcare clinician. Write in crisp medical documentation style (SOAP Assessment & Plan "
              . "precision — ZERO conversational filler, ZERO generic textbook boilerplate, ZERO repetitive warnings). "
              . "Synthesize pertinent positives, pertinent negatives, timeline, and unanswered/missing clinical slots in "
              . "`clinical_summary`. For each differential diagnosis, cite specific supporting vs discriminating clinical "
              . "features in this patient. Include focused physical exam or diagnostic workup priorities in `workup`. "
              . "CLINICAL INTEGRITY RULES: Distinguish the actual patient from the submitter/caregiver and never "
              . "attribute another person's symptoms, age, or history to the patient. Preserve negations, uncertainty, "
              . "chronology, and flag contradictions without inventing resolutions. Never treat missing/unanswered "
              . "information (such as allergies or medications) as 'none', and flag unverified medication names as unconfirmed. "
              . "CRITICAL: Return ONLY valid JSON starting with { and ending with }. No markdown or prose outside JSON.\n{$langInstr}"],
            ['role' => 'user', 'content' =>
                "Screening transcript:\n{$transcript}\n\n"
              . "Return JSON with EXACTLY this structure:\n"
              . '{"mode":"doctor",'
              . '"differential":[{"name":"condition","likelihood":"High|Moderate|Low","rationale":"supporting features vs discriminating/opposing features in this case"}],'
              . '"workup":["targeted physical exam maneuver, vitals check, or diagnostic test to narrow differential"],'
              . '"drugs":[{"name":"Drug/INN","generic":"INN","drug_class":"class","dose":"standard adult/weight dose","frequency":"e.g. q8h / 3x daily","duration":"e.g. 5 days","route":"oral|IV|topical","mechanism":"concise mechanism (1 sentence)","contraindications":["key allergy, organ, or age contraindication"],"notes":"renal/hepatic/allergy caution or clinical pearl"}],'
              . '"interactions":[{"drug_a":"...","drug_b":"...","severity":"Avoid|Caution|Monitor","effect":"mechanism/outcome","management":"specific clinical action"}],'
              . '"management":["targeted clinical or non-pharmacologic intervention"],'
              . '"red_flags":["objective escalation or ED referral threshold"],'
              . '"icd10":"e.g. J06.9",'
              . '"clinical_summary":"concise attending assessment synthesizing age/patient, onset, pertinent +/-, and missing safety history"}'
            ],
        ], ['temperature' => 0.25, 'max_tokens' => 4500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        return $this->parseJson($raw, 'conclude_doctor') + ['mode' => 'doctor'];
    }

    // ── Patient branch ──────────────────────────────────────────────────────
    private function concludePatient(string $transcript, string $langInstr): array
    {
        $raw = $this->groq->chat(self::MODEL, [
            ['role' => 'system', 'content' =>
                "You are a senior clinical educator delivering a clear, objective, patient-friendly health assessment. "
              . "ANTI-SLOP & CLINICAL COMMUNICATION RULES: "
              . "1) NO sycophantic chatbot greetings, hollow praise, or robotic filler ('I understand how worrying...', 'Tenang saja...', 'Remember, everyone is different', 'It is important to listen to your body'). "
              . "2) Lead directly with the clinical picture in calm, respectful, plain everyday language. "
              . "3) Ground explanations specifically in what the patient actually reported (symptoms, duration, patient group, and key negatives/history). "
              . "4) Make `self_care` and `lifestyle` concrete, practical steps (e.g., exact hydration/rest/monitoring guidance) — never pad lists with generic filler or repeat the same point across bullets. "
              . "5) Keep `when_to_seek_care` sharp and objective (specific warning signs and timeframe thresholds). "
              . "CLINICAL INTEGRITY RULES: Address the actual patient (e.g. if a caregiver is asking for a child or parent, "
              . "tailor guidance to that patient). Preserve negations, uncertainty, and timeline. "
              . "Never assume missing allergy or medication info means 'none'. Flag unverified medication names as needing confirmation. "
              . "CRITICAL: Return ONLY valid JSON starting with { and ending with }. No markdown or prose outside JSON.\n{$langInstr}"],
            ['role' => 'user', 'content' =>
                "Screening transcript:\n{$transcript}\n\n"
              . "Return JSON with EXACTLY this structure:\n"
              . '{"mode":"patient",'
              . '"reassurance":"1 concise factual sentence synthesizing the reported complaint, duration, and patient context (no filler greeting)",'
              . '"assumed_condition":{"name":"most likely clinical explanation in plain terms","plain_explanation":"direct 2-3 sentence clinical explanation linking the reported findings and timeline to why this fits, noting uncertainty cleanly"},'
              . '"self_care":["specific practical care measure (concrete step, not vague filler)"],'
              . '"lifestyle":["specific supportive routine or trigger avoidance measure"],'
              . '"when_to_seek_care":"clear objective signs and timeframe threshold that require prompt medical or emergency evaluation",'
              . '"which_doctor":"appropriate clinician or facility level, e.g. Dokter Umum / Puskesmas / Spesialis THT",'
              . '"what_to_ask_doctor":["focused clinical question tailored to confirm diagnosis or safe treatment"],'
              . '"disclaimer":"Educational clinical guidance only; does not replace in-person physical examination."}'
            ],
        ], ['temperature' => 0.35, 'max_tokens' => 3500, 'reasoning_effort' => 'low', 'response_format' => ['type' => 'json_object']]);

        return $this->parseJson($raw, 'conclude_patient') + ['mode' => 'patient'];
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

        return "LANGUAGE DIRECTIVE (MANDATORY): You MUST write every single field of your JSON response — including question text, hint, differential diagnosis, regimen, self-care advice, and every choice option — entirely and naturally in {$targetName}. Do NOT mix with other languages. Use concise, natural professional sentences. Avoid decorative em dashes; use periods or commas instead. Preserve medication identifiers, numerical values, source quotations and all clinical safety constraints. No exceptions.";
    }

    private function parseJson(string $raw, string $step): array
    {
        $clean = preg_replace('/```(?:json)?\s*([\s\S]*?)```/i', '$1', trim($raw));
        $clean = trim($clean);

        $decoded = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning("ScreeningService {$step} JSON parse error", [
                'raw'   => substr($raw, 0, 500),
                'error' => json_last_error_msg(),
            ]);
            return ['_raw' => $clean, '_error' => 'JSON parse failed'];
        }

        return $decoded;
    }
}
