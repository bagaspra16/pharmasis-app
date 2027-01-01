<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Services\AiSimplifierService;
use App\Services\AnalyticsRecorder;
use App\Services\Billing\InsufficientCreditsException;
use App\Services\Billing\UsageGuardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function __construct(private AiSimplifierService $aiService)
    {
    }

    /**
     * POST /api/v1/ai/simplify
     * Body: { drug_id, field, text, language }
     */
    public function simplify(Request $request): JsonResponse
    {
        $startedAt = microtime(true);

        $request->validate([
            'drug_id' => 'required|string',
            'field' => 'required|string|in:uses,warnings,before_taking,dosage,side_effects,interactions',
            'text' => 'required|string|min:10',
            'language' => 'nullable|string|max:50',
        ]);

        try {
            $usageGuard = app(UsageGuardService::class);
            $result = $usageGuard->execute(
                $request->user(),
                'ai_simplify',
                fn () => $this->aiService->simplify(
                    $request->string('drug_id'),
                    $request->string('field'),
                    $request->string('text'),
                    $request->string('language')->value() ?: 'English'
                ),
                $usageGuard->operationKeyFromRequest($request, 'ai_simplify'),
                'groq',
                (string) config('services.groq.model', 'openai/gpt-oss-120b')
            );
        } catch (InsufficientCreditsException $e) {
            return response()->json([
                'success' => false,
                'code' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? 'guest_trial_exhausted' : 'quota_exhausted',
                'next_url' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? route('register') : route('account.billing'),
                'error' => __($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message'),
            ], 402)->header('Cache-Control', 'private, no-store');
        }

        AnalyticsRecorder::simplifier($request, [
            'output_length' => isset($result['simplified']) && is_string($result['simplified'])
                ? mb_strlen($result['simplified'])
                : (isset($result['text']) && is_string($result['text']) ? mb_strlen($result['text']) : null),
            'cache_hit'   => (bool) ($result['cache_hit'] ?? $result['cached'] ?? false),
            'success'     => (bool) ($result['success'] ?? false),
            'error_code'  => empty($result['success']) ? substr((string) ($result['error'] ?? 'unknown'), 0, 64) : null,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        return response()->json($result, $result['success'] ? 200 : 503);
    }

    /**
     * POST /api/v1/ai/humanize-drug
     * Humanizes and translates ALL drug sections in one AI call.
     * Body: { drug_id, drug_name, language_code, language_name, sections: { uses, warnings, dosage, side_effects, interactions } }
     */
    public function humanizeDrug(Request $request): JsonResponse
    {
        $request->validate([
            'drug_id'       => 'required|string',
            'drug_name'     => 'required|string|max:200',
            'language_code' => 'nullable|string|max:10',
            'language_name' => 'nullable|string|max:50',
            'sections'      => 'required|array',
            'sections.uses'         => 'nullable|string',
            'sections.warnings'     => 'nullable|string',
            'sections.dosage'       => 'nullable|string',
            'sections.side_effects' => 'nullable|string',
            'sections.interactions' => 'nullable|string',
            'sections.before_taking' => 'nullable|array|max:100',
            'sections.before_taking.*' => 'required|string|max:6000',
        ]);

        $language = $request->string('language_name')->value() ?: 'English';

        try {
            $usageGuard = app(UsageGuardService::class);
            $result = $usageGuard->execute(
                $request->user(),
                'ai_humanize_drug',
                fn () => $this->aiService->humanizeDrug(
                    $request->string('drug_id'),
                    $request->string('drug_name'),
                    $request->input('sections', []),
                    $language
                ),
                $usageGuard->operationKeyFromRequest($request, 'ai_humanize_drug'),
                'groq',
                (string) config('services.groq.model', 'openai/gpt-oss-120b')
            );
        } catch (InsufficientCreditsException $e) {
            return response()->json([
                'success' => false,
                'code' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? 'guest_trial_exhausted' : 'quota_exhausted',
                'next_url' => $e instanceof \App\Services\Billing\GuestTrialExhaustedException ? route('register') : route('account.billing'),
                'error' => __($e instanceof \App\Services\Billing\GuestTrialExhaustedException?'billing.guest_trial_exhausted':'billing.quota_exhausted_message'),
            ], 402)->header('Cache-Control', 'private, no-store');
        }

        return response()->json($result, $result['success'] ? 200 : 503);
    }
}