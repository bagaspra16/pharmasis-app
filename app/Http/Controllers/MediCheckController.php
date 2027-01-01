<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\FdaDrug;
use App\Services\AnalyticsRecorder;
use App\Services\Billing\InsufficientCreditsException;
use App\Services\Billing\UsageGuardService;
use App\Services\Evidence\EvidenceService;
use App\Services\GroqService;
use App\Services\Intake\ClinicalInputAnalyzer;
use App\Services\Intake\IntakeService;
use App\Services\LanguageDetector;
use App\Services\MediCoreAiService;
use App\Services\MedicalInputFeedback;
use App\Services\MedicalInputFeedbackException;
use App\Services\MedicalPipelineService;
use App\Services\Quality\ResponseQuality;
use App\Services\Quality\MedicationAdviceGuard;
use App\Services\ScreeningService;
use App\Services\Triage\TriageEngine;
use App\Services\Triage\TriageService;
use App\Support\RequestBudget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MediCheckController extends Controller
{
    public function __construct(
        private GroqService $groq,
        private MedicalPipelineService $pipeline,
        private ScreeningService $screening,
        private MediCoreAiService $mediCore,
        private EvidenceService $evidence,
        private TriageService $triage,
        private IntakeService $intake,
        private ResponseQuality $quality,
        private ClinicalInputAnalyzer $analyzer,
        private TriageEngine $triageEngine,
    ) {}

    /**
     * Analyze symptoms (text or voice) through the 5-model pipeline.
     * POST /medicheck/analyze
     */
    public function analyze(Request $request)
    {
        $startedAt = microtime(true);
        $request->validate([
            'symptoms'   => 'nullable|string|max:2000',
            'audio'      => 'nullable|file|mimes:webm,ogg,mp4,wav,m4a,mp3|max:20480',
            'lang'       => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru,auto',
            'mode'       => 'nullable|in:classic,journey',
            'age'        => 'nullable|integer|min:0|max:120',
            'weight'     => 'nullable|numeric|min:0|max:500',
            'gender'     => 'nullable|in:male,female,other',
            'allergies'  => 'nullable|string|max:500',
            'conditions' => 'nullable|string|max:500',
            'medications'=> 'nullable|string|max:500',
            'location'   => 'nullable|string|max:200',
        ]);

        try {
            // ── Step 0: STT if audio provided ───────────────────────────────────
            $symptoms = $request->input('symptoms', '');

            if ($request->hasFile('audio') && $request->file('audio')->isValid()) {
                $audioFile = $request->file('audio');
                $tempPath  = $audioFile->getPathname();
                $symptoms  = $this->groq->transcribe($tempPath, $audioFile->getMimeType() ?: 'audio/webm');

                if (empty($symptoms)) {
                    return response()->json(['error' => 'Could not transcribe audio. Please try again or type your symptoms.'], 422);
                }
            }

            if (empty(trim($symptoms))) {
                return response()->json(['error' => 'Please describe your symptoms — either by voice or text.'], 422);
            }

            $lang    = $request->input('lang', 'en');
            $mode    = $request->input('mode', 'classic');
            $profile = $request->only(['age', 'weight', 'gender', 'allergies', 'conditions', 'medications', 'location']);

            // ── Run pipeline ────────────────────────────────────────────────────
            $usageGuard = app(UsageGuardService::class);
            $result = $usageGuard->execute(
                $request->user(),
                'medicheck_analyze_clinical',
                fn () => $this->pipeline->run($symptoms, $lang, $profile, $mode),
                $usageGuard->operationKeyFromRequest($request, 'medicheck_analyze_clinical'),
                'groq',
                \App\Services\MedicalPipelineService::MODEL_SYMPTOM_ANALYSIS
            );

            // ── Cross-reference drugs with DB ───────────────────────────────────
            if (isset($result['step2']['drugs']) && is_array($result['step2']['drugs'])) {
                $this->crossReferenceDrugs($result['step2']['drugs']);
            }

            $result['evidence'] = $this->evidence->assess(
                array_intersect_key($result, array_flip(['step1', 'step2', 'step3', 'step4'])),
                $symptoms,
                $this->resolveLang($lang, $symptoms)
            );

            // ── Save to session history (max 5) ─────────────────────────────────
            $history = session('medicheck_history', []);
            array_unshift($history, [
                'id'               => (string) Str::uuid(),
                'owner_id'         => $request->user()?->getAuthIdentifier(),
                'timestamp'        => now()->format('Y-m-d H:i:s'),
                'symptoms_preview' => Str::limit($symptoms, 80),
                'role'             => 'doctor',
                'conditions'       => collect($result['step1']['conditions'] ?? [])->pluck('name')->take(2)->all(),
                'result'           => $result,
            ]);
            $history = array_slice($history, 0, 5);
            session(['medicheck_history' => $history]);

            AnalyticsRecorder::medicheck($request, 'analyze', [
                'pipeline_steps_completed' => is_array($result) ? count(array_filter(array_keys($result), fn($k) => str_starts_with((string) $k, 'step'))) : null,
                'success'     => true,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return response()->json(['success' => true, 'data' => $result]);

        } catch (InsufficientCreditsException $e) {
            return response()->json([
                'error' => __($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message'),
                'code' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? 'guest_trial_exhausted' : 'quota_exhausted',
                'next_url' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? route('register') : route('account.billing'),
                'required_units' => $e->requiredUnits,
                'available_units' => $e->availableUnits,
            ], 402)->header('Cache-Control', 'private, no-store');
        } catch (\Illuminate\Validation\ValidationException $e) {
            AnalyticsRecorder::medicheck($request, 'analyze', [
                'success'     => false,
                'error_code'  => 'validation',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            return response()->json(['error' => $e->errors()], 422);
        } catch (\RuntimeException $e) {
            Log::error('MediCheckController analyze error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'analyze', [
                'success'     => false,
                'error_code'  => 'ai_unavailable',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            return response()->json(['error' => 'AI service is temporarily unavailable. Please try again in a moment.'], 503);
        } catch (\Exception $e) {
            Log::error('MediCheckController unexpected error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'analyze', [
                'success'     => false,
                'error_code'  => 'unexpected',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            return response()->json(['error' => 'An unexpected error occurred. Please try again.'], 500);
        }
    }

    /**
     * MediCore AI — Intelligent intent router.
     * Classifies free-form user input into medi_facts | medi_check | medi_combo,
     * then returns a fully structured adaptive-UI payload.
     * POST /medicheck/route
     */
    public function route(Request $request)
    {
        $startedAt = microtime(true);
        $request->validate([
            'input'           => 'required|string|max:2000',
            'lang'            => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru,auto',
            'ui_lang'         => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru',
            'submission_id'   => 'nullable|string|max:100',
            'patient_context' => 'nullable|array',
            'perspective'     => 'nullable|in:patient,doctor',
        ]);

        if ($cached = $this->checkIdempotency($request)) {
            return $cached;
        }

        try {
            $input          = trim($request->input('input'));
            $lang           = $request->input('lang', 'auto');
            $uiLang         = $request->input('ui_lang');
            $patientContext = is_array($request->input('patient_context')) ? $request->input('patient_context') : [];

            // Rule-based emergency signs NEVER get gated by usage credits.
            $preAnalysis = $this->analyzer->analyze($input, $patientContext);
            $activeInputText = $preAnalysis['active_patient_text'] !== '' ? $preAnalysis['active_patient_text'] : $input;
            $usageGuard = app(UsageGuardService::class);
            if ($this->triage->emergencyFromText($activeInputText, LanguageDetector::resolve($lang, $input, $uiLang), $patientContext)) {
                $payload = $this->mediCore->process($input, $lang, $uiLang, $this->canViewClinical($request));
                $usageGuard->recordEvent($request->user(), 'emergency_triage', 'essential_free', 0, 'local', null);
            } else {
                $payload = $usageGuard->execute(
                    $request->user(),
                    'medicheck_route',
                    fn () => $this->mediCore->process($input, $lang, $uiLang, $this->canViewClinical($request), fn()=> $usageGuard->assertFreshFactsAvailable($request->user(),$request)),
                    $usageGuard->operationKeyFromRequest($request, 'medicheck_route'),
                    'groq',
                    'openai/gpt-oss-120b'
                );
            }
            if ($feedback = MedicalInputFeedback::code($payload)) {
                return $this->inputFeedbackResponse($request, $feedback, $payload['resolved_lang'] ?? $this->resolveLang($lang, $input, $uiLang), 'route');
            }
            if (!in_array($payload['classification'] ?? null, ['medi_facts', 'medi_check', 'medi_combo', 'emergency_alert'], true)) {
                throw new \RuntimeException('Invalid intent response.');
            }
            if (($payload['classification'] ?? null) === 'medi_facts'
                && (!is_string($payload['medical_facts_payload']['core_explanation'] ?? null)
                    || trim($payload['medical_facts_payload']['core_explanation']) === '')) {
                throw new \RuntimeException('No educational report was delivered.');
            }
            $cachedFacts=!empty($payload['_billing_cached']);
            unset($payload['_billing_cached']);
            // Charge only a fresh completed educational report, not routing, screening, or an emergency.
            if(($payload['classification']??'')==='medi_facts' && !$cachedFacts
                && ($payload['success'] ?? true) !== false
                && is_string($payload['medical_facts_payload']['core_explanation'] ?? null)
                && trim($payload['medical_facts_payload']['core_explanation']) !== ''){
                $usageGuard->chargeCompletedReport($request->user(),'medifacts_report',$usageGuard->operationKeyFromRequest($request,'medifacts_report'));
            }
            $payload['input_analysis'] = $this->summarizeAnalysis($preAnalysis);
            if (!$this->canViewClinical($request)) {
                $payload = $this->withoutClinicalBranches($payload);
            }

            AnalyticsRecorder::medicheck($request, 'route', [
                'classification' => $payload['classification'] ?? 'unknown',
                'success'        => true,
                'duration_ms'    => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            $body = ['success' => true, 'data' => $payload];
            $this->storeIdempotency($request, $body);

            return response()->json($body);

        } catch (InsufficientCreditsException $e) {
            $this->releaseIdempotency($request);
            return response()->json([
                'error' => __($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message'),
                'code' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? 'guest_trial_exhausted' : 'quota_exhausted',
                'next_url' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? route('register') : route('account.billing'),
                'required_units' => $e->requiredUnits,
                'available_units' => $e->availableUnits,
            ], 402)->header('Cache-Control', 'private, no-store');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->releaseIdempotency($request);
            return response()->json(['error' => $e->errors()], 422);
        } catch (\RuntimeException $e) {
            $this->releaseIdempotency($request);
            Log::error('MediCheck route error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'route', ['success' => false, 'error_code' => 'ai_unavailable']);
            return response()->json(['error' => 'AI service is temporarily unavailable. Please try again in a moment.'], 503);
        } catch (\Exception $e) {
            $this->releaseIdempotency($request);
            Log::error('MediCheck route unexpected error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'An unexpected error occurred. Please try again.'], 500);
        }
    }

    /**
     * Transcribe an audio recording to text (Whisper), used to seed the first
     * screening prompt from voice input. Always returns review metadata so the
     * user can verify and edit before clinical processing or emergency escalation.
     * POST /medicheck/transcribe
     */
    public function transcribe(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|mimes:webm,ogg,mp4,wav,m4a,mp3|max:20480',
            'lang'  => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru,auto',
        ]);

        try {
            $audioFile = $request->file('audio');
            if (!$audioFile->isValid()) {
                return response()->json(['error' => 'Invalid audio file.'], 422);
            }

            $usageGuard = app(UsageGuardService::class);
            $text = $usageGuard->execute(
                $request->user(),
                'medicheck_transcribe',
                fn () => $this->groq->transcribe($audioFile->getPathname(), $audioFile->getMimeType() ?: 'audio/webm'),
                $usageGuard->operationKeyFromRequest($request, 'medicheck_transcribe'),
                'groq',
                'whisper-large-v3-turbo'
            );

            if (empty(trim((string) $text))) {
                return response()->json(['error' => 'Could not transcribe audio. Please try again or type your complaint.'], 422);
            }

            $cleanText = trim((string) $text);
            $resolvedLang = $this->resolveLang($request->input('lang', 'auto'), $cleanText);
            $analysis = $this->analyzer->analyze($cleanText);
            $matches = $this->triageEngine->analyzeMatches($analysis['active_patient_text'] !== '' ? $analysis['active_patient_text'] : $cleanText);
            $findings = $this->triageEngine->ruleset()['findings'] ?? [];
            $locale = $resolvedLang === 'id' ? 'id' : 'en';
            $emergencyRuleIds = [];
            foreach ($this->triageEngine->ruleset()['rules'] ?? [] as $rule) {
                if (($rule['level'] ?? '') === 'emergency') {
                    $emergencyRuleIds = array_merge($emergencyRuleIds, $rule['all'] ?? [], $rule['any'] ?? []);
                }
            }
            $redFlagPreview = [];
            foreach (array_intersect($matches['present'], array_unique($emergencyRuleIds)) as $id) {
                $redFlagPreview[] = $findings[$id]['label'][$locale] ?? $id;
            }

            AnalyticsRecorder::medicheck($request, 'transcribe', ['success' => true]);
            return response()->json([
                'success'         => true,
                'text'            => $cleanText,
                'resolved_lang'   => $resolvedLang,
                'review_required' => true,
                'preview'         => [
                    'red_flag_phrases' => array_values($redFlagPreview),
                    'medications'      => $analysis['medications'],
                    'allergies'        => $analysis['allergies'],
                    'multiple_people'  => $analysis['patient_identity']['multiple_people_detected'],
                    'uncertainties'    => $analysis['uncertainties'],
                ],
            ]);

        } catch (InsufficientCreditsException $e) {
            return response()->json([
                'error' => __($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message'),
                'code' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? 'guest_trial_exhausted' : 'quota_exhausted',
                'next_url' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? route('register') : route('account.billing'),
                'required_units' => $e->requiredUnits,
                'available_units' => $e->availableUnits,
            ], 402)->header('Cache-Control', 'private, no-store');
        } catch (\RuntimeException $e) {
            Log::error('MediCheck transcribe error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Voice transcription is temporarily unavailable. Please type your complaint.'], 503);
        } catch (\Exception $e) {
            Log::error('MediCheck transcribe unexpected error', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'An unexpected error occurred. Please type your complaint.'], 500);
        }
    }

    /**
     * Generate tailored screening questions for the patient's first complaint.
     * The fixed role question (doctor vs patient) is appended here so its shape
     * is guaranteed regardless of the AI output.
     * POST /medicheck/screen
     */
    public function screen(Request $request)
    {
        $startedAt = microtime(true);
        $request->validate([
            'symptoms'        => 'required|string|max:2000',
            'lang'            => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru,auto',
            'ui_lang'         => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru',
            'submission_id'   => 'nullable|string|max:100',
            'patient_context' => 'nullable|array',
            'perspective'     => 'nullable|in:patient,doctor',
        ]);

        if ($cached = $this->checkIdempotency($request)) {
            return $cached;
        }

        try {
            $symptoms       = trim($request->input('symptoms'));
            $lang           = $request->input('lang', 'auto');
            $uiLang         = $request->input('ui_lang');
            $patientContext = is_array($request->input('patient_context')) ? $request->input('patient_context') : [];
            $perspective    = in_array($request->input('perspective'), ['patient', 'doctor'], true)
                                ? $request->input('perspective')
                                : 'patient';

            $resolved = $this->resolveLang($lang, $symptoms, $uiLang);
            $analysis = $this->analyzer->analyze($symptoms, $patientContext);
            $activeSymptoms = $analysis['active_patient_text'] !== '' ? $analysis['active_patient_text'] : $symptoms;

            // Emergency signs: escalate now and ask nothing (uses active patient text so third-party past history doesn't false-trigger).
            if ($alert = $this->triage->emergencyFromText($activeSymptoms, $resolved, $patientContext)) {
                app(UsageGuardService::class)->recordEvent($request->user(), 'emergency_triage', 'essential_free', 0, 'local', null);
                $body = ['success' => true, 'questions' => [], 'triage' => $alert, 'resolved_lang' => $resolved];
                $this->storeIdempotency($request, $body);
                return response()->json($body);
            }

            if ($feedback = MedicalInputFeedback::obvious($symptoms)) {
                return $this->inputFeedbackResponse($request, $feedback, $resolved, 'screen');
            }
            $adaptive = $this->intake->isActive();
            if ($adaptive) {
                $questions = $this->intake->plan($symptoms, [], $resolved, $patientContext, $perspective);
                // AI-written questions only when no complaint group covers the concern
                // (clinician fast-track skips generic AI filler on standard triage).
                if (!$this->intake->groups($activeSymptoms) && $perspective !== 'doctor') {
                    try {
                        $usageGuard = app(UsageGuardService::class);
                        $extra = $usageGuard->execute(
                            $request->user(),
                            'medicheck_screen',
                            fn () => $this->screening->generateQuestions($symptoms, $resolved, implode("\n", array_column($questions, 'question'))),
                            $usageGuard->operationKeyFromRequest($request, 'medicheck_screen'),
                            'groq',
                            ScreeningService::MODEL
                        );
                        $extra = array_map(fn ($q) => $q + ['stage' => IntakeService::STAGE_CLINICAL, 'stage_key' => 'clinical'], array_slice($extra, 0, config('intake.max_ai_questions')));
                        $questions = array_merge($questions, $extra);
                    } catch (MedicalInputFeedbackException $e) {
                        return $this->inputFeedbackResponse($request, $e->feedbackCode, $resolved, 'screen');
                    } catch (\RuntimeException $e) {
                        Log::warning('MediCheck screen: follow-up questions unavailable', ['message' => $e->getMessage()]);
                    }
                }
                $stageSummary = $this->intake->stageSummary($questions);
            } elseif ($this->triage->isActive()) {
                // The safety questions do not depend on the AI service being up.
                try {
                    $generated = $this->screening->generateQuestions($symptoms, $resolved);
                } catch (MedicalInputFeedbackException $e) {
                    return $this->inputFeedbackResponse($request, $e->feedbackCode, $resolved, 'screen');
                } catch (\RuntimeException $e) {
                    Log::warning('MediCheck screen: follow-up questions unavailable', ['message' => $e->getMessage()]);
                    $generated = [];
                }
                $questions = array_merge(
                    array_map(fn ($q) => $q + ['stage' => $q['triage_key'] === 'red_flags' ? 1 : ($q['triage_key'] === 'risk' ? 3 : 2)], $this->triage->questions($resolved)),
                    array_map(fn ($q) => $q + ['stage' => 2], $generated)
                );
                $stageSummary = $this->intake->stageSummary($questions);
            } else {
                $questions = array_map(fn ($q) => $q + ['stage' => 2], $this->screening->generateQuestions($symptoms, $resolved));
                $stageSummary = $this->intake->stageSummary($questions);
            }
            // Perspective is chosen at the start of intake (defaults safely to patient)
            // and can be switched on the results page without repeating the assessment.

            AnalyticsRecorder::medicheck($request, 'screen', [
                'questions_generated' => count($questions),
                'perspective' => $perspective,
                'success'     => true,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            $body = [
                'success'        => true,
                'questions'      => $questions,
                'resolved_lang'  => $resolved,
                'known'          => $adaptive ? $this->intake->known($symptoms, $patientContext) : [],
                'input_analysis' => $this->summarizeAnalysis($analysis, $patientContext),
                'perspective'    => $perspective,
                'stage_summary'  => $stageSummary,
            ] + ($adaptive ? ['adaptive' => true] : []);

            $this->storeIdempotency($request, $body);

            return response()->json($body);

        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->releaseIdempotency($request);
            return response()->json(['error' => $e->errors()], 422);
        } catch (MedicalInputFeedbackException $e) {
            return $this->inputFeedbackResponse($request, $e->feedbackCode, $resolved, 'screen');
        } catch (\RuntimeException $e) {
            $this->releaseIdempotency($request);
            Log::error('MediCheck screen error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'screen', ['success' => false, 'error_code' => 'ai_unavailable']);
            return response()->json(['error' => 'AI service is temporarily unavailable. Please try again in a moment.'], 503);
        } catch (\Exception $e) {
            $this->releaseIdempotency($request);
            Log::error('MediCheck screen unexpected error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'screen', ['success' => false, 'error_code' => 'unexpected']);
            return response()->json(['error' => 'An unexpected error occurred. Please try again.'], 500);
        }
    }

    /**
     * Re-plan the remaining questions after an answer. No model call.
     * POST /medicheck/next
     */
    public function next(Request $request)
    {
        abort_unless($this->intake->isActive(), 404);

        $data = $request->validate([
            'symptoms'        => 'required|string|max:2000',
            'lang'            => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru,auto',
            'ui_lang'         => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru',
            'qa'              => 'nullable|array|max:15',
            'qa.*.id'         => 'nullable|string|max:60',
            'qa.*.type'       => 'nullable|string|max:60',
            'qa.*.question'   => 'nullable|string|max:1000',
            'qa.*.answer'     => 'nullable|string|max:2000',
            'triage'          => 'nullable|array',
            'patient_context' => 'nullable|array',
            'perspective'     => 'nullable|in:patient,doctor',
        ]);

        $symptoms = trim($data['symptoms']);
        $patientContext = is_array($data['patient_context'] ?? null) ? $data['patient_context'] : [];
        $perspective    = in_array($data['perspective'] ?? 'patient', ['patient', 'doctor'], true)
                            ? ($data['perspective'] ?? 'patient')
                            : 'patient';
        $lang = $this->resolveLang($data['lang'] ?? 'auto', $symptoms, $data['ui_lang'] ?? null);
        $answers = $this->intakeAnswers($request, $symptoms, $patientContext);

        if ($alert = $this->triage->emergencyFromAnswers($symptoms, $data['qa'] ?? [], $answers, $lang, $patientContext)) {
            return response()->json(['success' => true, 'questions' => [], 'triage' => $alert]);
        }

        $plan = $this->intake->plan($symptoms, $answers, $lang, $patientContext, $perspective);
        $analysis = $this->analyzer->analyze($symptoms, $patientContext);
        return response()->json([
            'success'        => true,
            'questions'      => $plan,
            'known'          => $this->intake->known($symptoms, $patientContext),
            'input_analysis' => $this->summarizeAnalysis($analysis, $patientContext),
            'stage_summary'  => $this->intake->stageSummary($plan),
            'perspective'    => $perspective,
        ]);
    }

    private function intakeAnswers(Request $request, string $symptoms, array $patientContext = []): array
    {
        $answers = $request->input('triage');
        $answers = is_array($answers) ? $answers : [];

        return $this->intake->isActive() ? $answers + $this->intake->known($symptoms, $patientContext) : $answers;
    }

    /**
     * Produce the final conclusion from the screening transcript, branched by
     * the user's role (doctor vs patient).
     * POST /medicheck/conclude
     */
    public function conclude(Request $request)
    {
        $startedAt = microtime(true);
        $request->validate([
            'symptoms'           => 'required|string|max:2000',
            'qa'                 => 'nullable|array|max:15',
            'qa.*.id'            => 'nullable|string|max:60',
            'qa.*.type'          => 'nullable|string|max:60',
            'qa.*.question'      => 'nullable|string|max:1000',
            'qa.*.answer'        => 'nullable|string|max:2000',
            'role'               => 'nullable|in:doctor,patient',
            'perspective'        => 'nullable|in:doctor,patient',
            'lang'               => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru,auto',
            'ui_lang'            => 'nullable|in:en,id,ja,es,zh,ar,fr,de,ko,pt,ru',
            'submission_id'      => 'nullable|string|max:100',
            'patient_context'    => 'nullable|array',
            'triage'             => 'nullable|array',
            'triage.red_flags'   => 'nullable|array|max:20',
            'triage.red_flags.*' => 'string|max:40',
            'triage.age'         => 'nullable|string|max:20',
            'triage.duration'    => 'nullable|string|max:20',
            'triage.risk'        => 'nullable|array|max:5',
            'triage.risk.*'      => 'string|max:20',
            'triage.severity'    => 'nullable|string|max:20',
            'triage.associated'  => 'nullable|array|max:20',
            'triage.associated.*'=> 'string|max:40',
            'triage.patient_identity' => 'nullable|string|max:40',
            'triage.clarify'          => 'nullable|string|max:40',
            'classification'          => 'nullable|in:medi_check,medi_combo',
            'facts_data'              => 'nullable|array',
        ]);

        if ($cached = $this->checkIdempotency($request)) {
            return $cached;
        }

        try {
            $symptoms       = trim($request->input('symptoms'));
            $role           = $request->input('role') ?: $request->input('perspective') ?: 'patient';
            $lang           = $request->input('lang', 'auto');
            $uiLang         = $request->input('ui_lang');
            $qa             = $request->input('qa', []);
            $patientContext = is_array($request->input('patient_context')) ? $request->input('patient_context') : [];
            $triageInput    = is_array($request->input('triage')) ? $request->input('triage') : [];
            if (!empty($triageInput['patient_identity']) && empty($patientContext['patient_relation'])) {
                $patientContext['patient_relation'] = $triageInput['patient_identity'];
            }
            if (!empty($triageInput['age']) && empty($patientContext['age'])) {
                $patientContext['age'] = $triageInput['age'];
            }

            $resolvedLang = $this->resolveLang($lang, $symptoms, $uiLang);
            $analysis = $this->analyzer->analyze($symptoms, $patientContext);
            $intakeAnswers = $this->intakeAnswers($request, $symptoms, $patientContext);

            // Always run deterministic emergency rules. The optional semantic
            // interpreter has a bounded HTTP budget; on failure it cannot rate
            // an unclear complaint as routine (TriageEngine requires a valid
            // interpretation for routine).
            $triage = $this->triage->isActive()
                ? RequestBudget::within(6.0, 14.0, fn () => $this->triage->assess($symptoms, $qa ?? [], $intakeAnswers, $resolvedLang, $patientContext))
                : null;
            // An emergency returns at once, without waiting for the written conclusion.
            if (($triage['category'] ?? null) === 'emergency') {
                app(UsageGuardService::class)->recordEvent($request->user(), 'emergency_triage', 'essential_free', 0, 'local', null);
                AnalyticsRecorder::medicheck($request, 'conclude', ['role' => $role, 'success' => true]);

                $body = ['success' => true, 'data' => [
                    'symptoms' => $symptoms, 'lang' => $resolvedLang, 'role' => $role, 'qa' => $qa,
                    'conclusion' => ['mode' => $role, 'triage' => $triage], 'timestamp' => now()->toISOString(),
                ]];
                $this->storeIdempotency($request, $body);
                return response()->json($body);
            }

            if (empty(array_filter(array_column($qa, 'answer'), static fn ($answer) =>
                    is_string($answer) && trim($answer) !== '' && trim($answer) !== '(not answered)'))
                && !in_array($triage['category'] ?? null, ['emergency', 'urgent'], true)
                && ($feedback = MedicalInputFeedback::obvious($symptoms))) {
                return $this->inputFeedbackResponse($request, $feedback, $resolvedLang, 'conclude');
            }

            // Pre-generation evidence is best effort. Never let a provider
            // outage exhaust the time needed to produce the consultation draft.
            $grounding = RequestBudget::within(
                (float) config('evidence.grounding_budget_seconds', 5.0),
                13.0,
                fn () => $this->evidence->ground($symptoms . "\n" . implode("\n", array_filter(array_column($qa, 'answer'))))
            );
            $reference = trim($grounding['block'] . "\n\n" . $this->quality->rules($triage, $role));
            $structuredContext = $this->formatStructuredContext($analysis, $patientContext, $triageInput);
            $usageGuard = app(UsageGuardService::class);
            $conclusion = $usageGuard->execute(
                $request->user(),
                'medicheck_conclude',
                fn () => $this->screening->conclude($symptoms, $qa, $role, $resolvedLang, $reference, $structuredContext),
                $usageGuard->operationKeyFromRequest($request, 'medicheck_conclude'),
                'groq',
                ScreeningService::MODEL
            );
            $feedback = MedicalInputFeedback::code($conclusion);
            if ($feedback !== null) {
                if (!in_array($triage['category'] ?? null, ['emergency','urgent','unknown','insufficient_information'], true)) {
                    return $this->inputFeedbackResponse($request, $feedback, $resolvedLang, 'conclude');
                }
                // Clinical safety guidance remains visible even when the AI could not
                // compose a report. The rejected report must never be billed.
                $conclusion = ['mode' => $role];
            }
            if ($role === 'patient') {
                $conclusion = array_intersect_key($conclusion, array_flip(['mode', 'reassurance', 'assumed_condition', 'self_care', 'lifestyle', 'when_to_seek_care', 'which_doctor', 'what_to_ask_doctor', 'disclaimer']));
                $conclusion['mode'] = 'patient';
            }

            if ($triage) {
                $conclusion['triage'] = $triage;
                // No comforting opener unless the rules found the picture routine.
                if ($triage['category'] !== 'routine') {
                    unset($conclusion['reassurance']);
                }
            }

            // Always protect report readers from AI-generated personalized dosing.
            // This is a separate display guard, independent of quality flags.
            [$conclusion, $withheldMedAdvice] = (new MedicationAdviceGuard())->apply($conclusion, $role);

            // Cross-reference clinical drug list with the DB (doctor branch only).
            if ($role === 'doctor' && isset($conclusion['drugs']) && is_array($conclusion['drugs'])) {
                $this->crossReferenceDrugs($conclusion['drugs']);
            }

            // Wording is checked before evidence, so removed sentences are not counted as claims.
            $report = null;
            if ($this->quality->isActive()) {
                [$conclusion, $report] = RequestBudget::within(3.0, 2.0, fn () =>
                    $this->quality->apply($conclusion, $symptoms, $qa ?? [], $resolvedLang, $triage)
                );
            }

            // Kept inside the conclusion so history and exports carry the references.
            $conclusion['evidence'] = RequestBudget::within(4.0, 1.0, fn () =>
                $this->evidence->assess($conclusion, $symptoms, $resolvedLang, grounding: $grounding)
            );
            if ($withheldMedAdvice > 0) {
                $notice = trans('report.medication_notice', [], $resolvedLang);
                $conclusion['medication_safety'] = ['withheld' => $withheldMedAdvice, 'notice' => $notice];
                $report ??= [
                    'notices' => [], 'limits' => [], 'removed' => 0, 'warned' => 0,
                    'reviewed_by_model' => false, 'labels' => trans('quality.labels', [], $resolvedLang),
                ];
                $report['notices'][] = $notice;
                $report['medication_withheld'] = $withheldMedAdvice;
            }
            if ($report) {
                $conclusion['quality'] = $report;
            }
            $conclusion['disclaimer'] = trans('report.' . ($role === 'doctor' ? 'clinician_notice' : 'patient_notice'), [], $resolvedLang);

            $classification = $request->input('classification', 'medi_check');
            $factsData      = is_array($request->input('facts_data')) ? $request->input('facts_data') : null;
            $billingNotice=null;
            // Preserve the complete safety guidance even if optional report credits have run out.
            // Urgent or uncertain triage is never charged/withheld.
            $category=$triage['category']??null;
            if($feedback === null && !in_array($category,['emergency','urgent','unknown','insufficient_information'],true)){
                try{
                    $reportKey=$classification==='medi_combo'?'medicombo_report':'medicheck_report';
                    $usageGuard->chargeCompletedReport($request->user(),$reportKey,$usageGuard->operationKeyFromRequest($request,$reportKey));
                }catch(InsufficientCreditsException $e){
                    $billingNotice=__($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message');
                    // Keep safety-directed parts, not optional detailed clinical interpretation.
                    $conclusion=array_intersect_key($conclusion,array_flip(['mode','triage','when_to_seek_care','which_doctor','disclaimer','medication_safety']));
                }
            }


            $result = [
                'classification'  => $classification,
                'symptoms'        => $symptoms,
                'lang'            => $resolvedLang,
                'role'            => $role,
                'qa'              => $qa,
                'patient_context' => $this->summarizeAnalysis($analysis, $patientContext),
                'conclusion'      => $conclusion,
                'timestamp'       => now()->toISOString(),
            ];
            if ($factsData !== null) {
                $result['facts_data'] = $factsData;
            }
            if($billingNotice!==null){$result['billing_notice']=$billingNotice;$result['billing_next_url']=$request->user()?route('account.billing'):route('register');}


            if (!$this->canViewClinical($request)) {
                $result = $this->withoutClinicalBranches($result);
            }

            // ── Save to session history (max 5) ─────────────────────────────────
            $history = session('medicheck_history', []);
            array_unshift($history, [
                'id'               => (string) Str::uuid(),
                'owner_id'         => $request->user()?->getAuthIdentifier(),
                'timestamp'        => now()->format('Y-m-d H:i:s'),
                'classification'   => $classification,
                'role'             => $role,
                'urgency'          => $triage['category'] ?? null,
                'symptoms_preview' => Str::limit($symptoms, 80),
                'conditions'       => $role === 'doctor'
                    ? collect($conclusion['differential'] ?? [])->pluck('name')->take(2)->all()
                    : array_filter([$conclusion['assumed_condition']['name'] ?? null]),
                'result'           => $result,
            ]);
            $history = array_slice($history, 0, 5);
            session(['medicheck_history' => $history]);

            AnalyticsRecorder::medicheck($request, 'conclude', [
                'role'        => $role,
                'success'     => true,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            $body = ['success' => true, 'data' => $result];
            $this->storeIdempotency($request, $body);

            return response()->json($body);

        } catch (InsufficientCreditsException $e) {
            $this->releaseIdempotency($request);
            return response()->json([
                'error' => __($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message'),
                'code' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? 'guest_trial_exhausted' : 'quota_exhausted',
                'next_url' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? route('register') : route('account.billing'),
                'required_units' => $e->requiredUnits,
                'available_units' => $e->availableUnits,
            ], 402)->header('Cache-Control', 'private, no-store');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->releaseIdempotency($request);
            return response()->json(['error' => $e->errors()], 422);
        } catch (\RuntimeException $e) {
            $this->releaseIdempotency($request);
            Log::error('MediCheck conclude error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'conclude', ['success' => false, 'error_code' => 'ai_unavailable']);
            return response()->json(['error' => 'AI service is temporarily unavailable. Please try again in a moment.'], 503);
        } catch (\Exception $e) {
            $this->releaseIdempotency($request);
            Log::error('MediCheck conclude unexpected error', ['message' => $e->getMessage()]);
            AnalyticsRecorder::medicheck($request, 'conclude', ['success' => false, 'error_code' => 'unexpected']);
            return response()->json(['error' => 'An unexpected error occurred. Please try again.'], 500);
        }
    }

    /**
     * Resolve 'auto' to a known language code using the shared LanguageDetector.
     */
    private function inputFeedbackResponse(Request $request, string $code, string $lang, string $action)
    {
        $this->releaseIdempotency($request);
        AnalyticsRecorder::medicheck($request, $action, ['success' => false, 'error_code' => $code]);
        return response()->json(MedicalInputFeedback::payload($code, $lang), 422)
            ->header('Cache-Control', 'private, no-store');
    }

    private function resolveLang(string $lang, string $text, ?string $uiLang = null): string
    {
        return LanguageDetector::resolve($lang, $text, $uiLang);
    }

    /**
     * The fixed final screening question — doctor vs patient. Localized by lang.
     */
    private function roleQuestion(string $lang): array
    {
        $translations = [
            'en' => [
                'question' => 'Before we conclude, are you a healthcare professional/doctor, or a patient/member of the public?',
                'hint'     => 'Your answer determines the level of medical detail we present.',
                'choices'  => ['Healthcare professional / Doctor', 'Patient / General public'],
            ],
            'id' => [
                'question' => 'Sebelum kami simpulkan, apakah Anda seorang tenaga kesehatan/dokter, atau pasien/masyarakat umum?',
                'hint'     => 'Jawaban Anda menentukan tingkat kedetailan medis yang kami tampilkan.',
                'choices'  => ['Tenaga kesehatan / Dokter', 'Pasien / Masyarakat umum'],
            ],
            'ja' => [
                'question' => '結果を表示する前に, あなたは医療従事者・医師ですか、それとも患者・一般の方ですか？',
                'hint'     => 'ご選択いただいた立場に合わせて、最適な医療情報レベルで表示します。',
                'choices'  => ['医療従事者 / 医師', '患者 / 一般の方'],
            ],
            'es' => [
                'question' => 'Antes de concluir, ¿es usted un profesional de la salud/médico o un paciente/público general?',
                'hint'     => 'Su respuesta determina el nivel de detalle clínico que presentaremos.',
                'choices'  => ['Profesional de la salud / Médico', 'Paciente / Público general'],
            ],
            'zh' => [
                'question' => '在得出结论之前, 您是医疗专业人员/医生，还是患者/普通公众？',
                'hint'     => '您的回答将决定我们所呈现的医学细节和专业深度。',
                'choices'  => ['医务人员 / 医生', '患者 / 普通公众'],
            ],
            'ar' => [
                'question' => 'قبل أن نلخص, هل أنت ممارس صحي / طبيب أم مريض / من عامة الجمهور؟',
                'hint'     => 'تحدد إجابتك مستوى التفاصيل الطبية المعروضة.',
                'choices'  => ['ممارس صحي / طبيب', 'مريض / عامة الجمهور'],
            ],
            'fr' => [
                'question' => 'Avant de conclure, êtes-vous un professionnel de santé/médecin ou un patient/grand public ?',
                'hint'     => 'Votre réponse détermine le niveau de détail médical présenté.',
                'choices'  => ['Professionnel de santé / Médecin', 'Patient / Grand public'],
            ],
            'de' => [
                'question' => 'Bevor wir zusammenfassen, sind Sie medizinisches Fachpersonal/Arzt oder Patient/Privatperson?',
                'hint'     => 'Ihre Antwort bestimmt den Detaillierungsgrad der dargestellten medizinischen Informationen.',
                'choices'  => ['Medizinisches Fachpersonal / Arzt', 'Patient / Allgemeinheit'],
            ],
            'ko' => [
                'question' => '결과를 종합하기 전에, 귀하는 의료 전문가/의사입니까, 아니면 환자/일반인입니까?',
                'hint'     => '답변에 따라 제공되는 임상 정보의 상세 수준이 달라집니다.',
                'choices'  => ['의료 전문가 / 의사', '환자 / 일반 대중'],
            ],
            'pt' => [
                'question' => 'Antes de concluirmos, você é um profissional de saúde/médico ou um paciente/público geral?',
                'hint'     => 'Sua resposta define o nível de detalhamento médico apresentado.',
                'choices'  => ['Profissional de saúde / Médico', 'Paciente / Público geral'],
            ],
            'ru' => [
                'question' => 'Прежде чем подвести итог, вы медицинский работник/врач или пациент/пользователь?',
                'hint'     => 'Ваш ответ определяет уровень детализации медицинской информации.',
                'choices'  => ['Медицинский специалист / Врач', 'Пациент / Пользователь'],
            ],
        ];

        $t = $translations[$lang] ?? $translations['en'];

        return [
            'id'             => 'role',
            'question'       => $t['question'],
            'hint'           => $t['hint'],
            'choices'        => $t['choices'],
            'allow_multiple' => false,
            'free_text'      => false,
            'is_role'        => true,
        ];
    }

    /**
     * Attach db_url / db_found to each AI-recommended drug by matching against
     * the local Drug table, then the FDA table, then a search fallback.
     * Fails safely so a database lookup issue never blocks the clinical conclusion.
     */
    private function crossReferenceDrugs(array &$drugs): void
    {
        try {
            $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
            $op = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
        } catch (\Throwable $e) {
            $op = 'LIKE';
        }

        foreach ($drugs as &$drug) {
            $name = $drug['name'] ?? '';
            $generic = $drug['generic'] ?? '';

            if (empty($name) && empty($generic)) continue;

            try {
                // 1. Try local DB
                $localMatch = Drug::where('name', $op, "%{$name}%")
                    ->when($generic !== '', fn ($q) => $q->orWhere('generic_name', $op, "%{$generic}%"))
                    ->first();

                if ($localMatch) {
                    $drug['db_url'] = route('drugs.show', $localMatch->id);
                    $drug['db_found'] = true;
                    continue;
                }

                // 2. Try FDA DB (if exists)
                if (class_exists(FdaDrug::class)) {
                    $fdaMatch = FdaDrug::where('brand_name', $op, "%{$name}%")
                        ->when($generic !== '', fn ($q) => $q->orWhere('generic_name', $op, "%{$generic}%"))
                        ->first();

                    if ($fdaMatch) {
                        $drug['db_url'] = route('drugs.show_fda', $fdaMatch->slug);
                        $drug['db_found'] = true;
                        continue;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('MediCheck crossReferenceDrugs unavailable', ['message' => $e->getMessage()]);
            }

            // 3. Fallback search URL
            $drug['db_url'] = \Illuminate\Support\Facades\Route::has('drugs.search')
                ? route('drugs.search', ['q' => $name ?: $generic])
                : '/search?q=' . urlencode($name ?: $generic);
            $drug['db_found'] = false;
        }
    }

    /**
     * Get session history.
     * GET /medicheck/history
     */
    public function history(Request $request)
    {
        AnalyticsRecorder::medicheck($request, 'history_list');
        $history = $this->visibleHistory($request);
        // Strip full result from list for performance
        $list = array_map(fn($h) => [
            'id'               => $h['id'],
            'timestamp'        => $h['timestamp'],
            'classification'   => $h['classification'] ?? ($h['result']['classification'] ?? 'medi_check'),
            'role'             => $h['role'] ?? ($h['result']['role'] ?? 'patient'),
            'urgency'          => $h['urgency'] ?? ($h['result']['conclusion']['triage']['category'] ?? null),
            'symptoms_preview' => $h['symptoms_preview'],
            'conditions'       => $h['conditions'],
        ], $history);

        return response()->json(['history' => $list]);
    }

    /**
     * Get a single history item with full result.
     * GET /medicheck/history/{id}
     */
    public function historyItem(Request $request, string $id)
    {
        AnalyticsRecorder::medicheck($request, 'history_view');
        $history = $this->visibleHistory($request);
        foreach ($history as $item) {
            if ($item['id'] === $id) {
                return response()->json(['data' => $this->canViewClinical($request) ? $item['result'] : $this->withoutClinicalBranches($item['result'])]);
            }
        }
        return response()->json(['error' => 'History item not found.'], 404);
    }

    // ── Clinical Safety, Attribution & Idempotency Helpers ─────────────────────

    private function canViewClinical(Request $request): bool
    {
        return $request->user()?->canViewClinicianReports() ?? false;
    }

    private function visibleHistory(Request $request): array
    {
        $owner = $request->user()?->getAuthIdentifier();
        return array_values(array_filter(session('medicheck_history', []), function ($item) use ($owner, $request) {
            if (!is_array($item) || !array_key_exists('owner_id', $item) || $item['owner_id'] !== $owner) {
                return false; // Existing unowned records cannot be attributed safely.
            }
            $role = $item['role'] ?? ($item['result']['role'] ?? null);
            return $role === 'patient' || ($role === 'doctor' && $this->canViewClinical($request));
        }));
    }

    private function withoutClinicalBranches(array $data): array
    {
        $restricted = ['clinician_mode', 'doctor_mode', 'differential', 'differential_diagnoses', 'clinical_summary',
            'icd10', 'icd_10', 'recommended_workup', 'drug_regimen_considerations'];
        foreach ($data as $key => $value) {
            if (in_array($key, $restricted, true)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = $this->withoutClinicalBranches($value);
            }
        }
        return $data;
    }

    private function idempotencyCacheKey(Request $request): ?string
    {
        $key = $request->header('X-Idempotency-Key') ?: $request->input('submission_id');
        if (!is_string($key) || trim($key) === '') {
            return null;
        }
        $session = $request->hasSession() ? $request->session()->getId() : '';

        $actor = $request->user()?->getAuthIdentifier() ?? 'guest';
        $access = $this->canViewClinical($request) ? 'clinical' : 'patient';
        $perspective = $request->input('role') ?: $request->input('perspective') ?: 'patient';
        return 'medicheck:idem:v2:' . sha1($request->path() . '|' . $session . '|' . $actor . '|' . $access . '|' . $perspective . '|' . trim($key));
    }

    private function checkIdempotency(Request $request)
    {
        $cacheKey = $this->idempotencyCacheKey($request);
        if (!$cacheKey) {
            return null;
        }

        $existing = Cache::get($cacheKey);
        if (is_array($existing)) {
            if (($existing['_state'] ?? null) === 'in_flight') {
                return response()->json([
                    'error'     => 'Your request is already being processed. Please wait.',
                    'duplicate' => true,
                ], 409);
            }
            return response()->json($existing['body']);
        }

        // Atomically reserve in-flight slot if not yet present
        if (!Cache::add($cacheKey, ['_state' => 'in_flight'], now()->addSeconds(90))) {
            $retry = Cache::get($cacheKey);
            if (is_array($retry) && ($retry['_state'] ?? null) !== 'in_flight') {
                return response()->json($retry['body']);
            }
            return response()->json([
                'error'     => 'Your request is already being processed. Please wait.',
                'duplicate' => true,
            ], 409);
        }

        return null;
    }

    private function storeIdempotency(Request $request, array $body): void
    {
        $cacheKey = $this->idempotencyCacheKey($request);
        if ($cacheKey) {
            Cache::put($cacheKey, ['_state' => 'done', 'body' => $body], now()->addMinutes(10));
        }
    }

    private function releaseIdempotency(Request $request): void
    {
        $cacheKey = $this->idempotencyCacheKey($request);
        if ($cacheKey) {
            Cache::forget($cacheKey);
        }
    }

    private function summarizeAnalysis(array $analysis, array $patientContext = []): array
    {
        return [
            'patient_identity'  => $analysis['patient_identity'],
            'patient_age_group' => $analysis['patient_age_group'],
            'non_patient_notes' => $analysis['non_patient_notes'],
            'historical_notes'  => $analysis['historical_notes'],
            'uncertainties'     => $analysis['uncertainties'],
            'contradictions'    => $analysis['contradictions'],
            'medications'       => $analysis['medications'],
            'allergies'         => $analysis['allergies'],
            'allergies_status'  => $patientContext['allergies_status'] ?? (!empty($analysis['allergies']) ? 'reported' : 'not_reported'),
            'conditions'        => $patientContext['conditions'] ?? null,
        ];
    }

    private function formatStructuredContext(array $analysis, array $patientContext, array $triageInput): string
    {
        $lines = ['STRUCTURED CLINICAL CONTEXT (preserve attribution, negation, uncertainty, and verification state):'];
        $identity = $analysis['patient_identity'];
        $lines[] = '- Patient subject: ' . ($identity['subject'] ?? 'unknown')
            . ' (submitter is patient: ' . ($identity['submitter_is_patient'] === true ? 'yes' : ($identity['submitter_is_patient'] === false ? 'no / caregiver' : 'unknown')) . ')';

        $age = $triageInput['age'] ?? $patientContext['age'] ?? $analysis['patient_age_group'] ?? null;
        $lines[] = '- Patient age group: ' . ($age ?: 'Not provided (do NOT assume)');

        if (!empty($analysis['medications'])) {
            $medStr = array_map(function ($m) {
                $tag = $m['verified'] ? 'verified catalog match' : 'manual/unverified — confirm with patient';
                $dose = !empty($m['dose']) ? " {$m['dose']}" : '';
                return "{$m['name']}{$dose} [{$m['status']}; {$tag}]";
            }, $analysis['medications']);
            $lines[] = '- Medications: ' . implode('; ', $medStr);
        } else {
            $lines[] = '- Medications: Not reported (do NOT assume none)';
        }

        $allergyStatus = $patientContext['allergies_status'] ?? null;
        if (!empty($analysis['allergies'])) {
            $alStr = array_map(fn ($a) => $a['allergen'] . (!empty($a['reaction']) ? " ({$a['reaction']})" : '') . ($a['verified'] ? ' [catalog]' : ' [manual/unverified]'), $analysis['allergies']);
            $lines[] = '- Allergies: ' . implode('; ', $alStr);
        } elseif ($allergyStatus === 'none_known') {
            $lines[] = '- Allergies: Explicitly reported as No Known Allergies';
        } else {
            $lines[] = '- Allergies: Not reported / Unknown (do NOT assume no allergies)';
        }

        if (!empty($patientContext['conditions'])) {
            $cond = is_array($patientContext['conditions']) ? implode(', ', $patientContext['conditions']) : (string) $patientContext['conditions'];
            $lines[] = '- Patient health history: ' . $cond;
        }
        if (!empty($analysis['non_patient_notes'])) {
            $lines[] = '- NON-PATIENT / OTHER PERSON CONTEXT (do NOT attribute to patient): ' . implode(' | ', $analysis['non_patient_notes']);
        }
        if (!empty($analysis['historical_notes'])) {
            $lines[] = '- PAST RESOLVED HISTORY (not active symptoms): ' . implode(' | ', $analysis['historical_notes']);
        }
        if (!empty($analysis['uncertainties'])) {
            $lines[] = '- Uncertainties expressed: ' . implode(' | ', $analysis['uncertainties']);
        }
        if (!empty($analysis['contradictions'])) {
            $lines[] = '- Contradictions detected (note carefully): ' . implode(' | ', array_column($analysis['contradictions'], 'detail'));
        }

        return implode("\n", $lines);
    }
}
