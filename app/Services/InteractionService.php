<?php

namespace App\Services;

use App\Models\Drug;
use App\Services\Evidence\EvidenceService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class InteractionService
{
    private AiInteractionService $aiService;
    private OpenFdaService $openFdaService;

    private EvidenceService $evidence;

    public function __construct(AiInteractionService $aiService, OpenFdaService $openFdaService, EvidenceService $evidence)
    {
        $this->evidence = $evidence;
        $this->aiService = $aiService;
        $this->openFdaService = $openFdaService;
    }

    /**
     * Check interactions between 2 to 10 drugs.
     * Supports both local DB UUIDs and "fda-..." IDs from OpenFDA.
     */
    public function check(array $drugIds, array $metaById = []): array
    {
        $drugs = collect();
        $dbOffline = false;

        // 1. Deduplicate IDs and resolve drugs (Local DB or OpenFDA)
        $seenIds = [];
        foreach ($drugIds as $rawId) {
            $id = trim((string) $rawId);
            if ($id === '' || isset($seenIds[strtolower($id)])) {
                continue;
            }
            $seenIds[strtolower($id)] = true;

            if (Str::startsWith($id, 'fda-')) {
                // Remove 'fda-' prefix to get the slug
                $slug = substr($id, 4);
                $fdaData = $this->openFdaService->getBySlug($slug);
                if ($fdaData) {
                    $drugs->push($this->makeSimulatedDrug($fdaData));
                }
            }
            else {
                // Local DB fallback
                try {
                    $dbDrug = Drug::find($id);
                    if ($dbDrug) {
                        $drugs->push($dbDrug);
                        continue;
                    }
                }
                catch (\Throwable $e) {
                    // DB connection/query error → degrade gracefully and try OpenFDA below
                    $dbOffline = true;
                }

                // If DB is unavailable (or ID not found) and UI provided metadata, try OpenFDA
                $meta = $metaById[$id] ?? null;
                $fallbackSlug = $meta['slug'] ?? null;
                if (!$fallbackSlug) {
                    $name = $meta['name'] ?? null;
                    if ($name) {
                        $fallbackSlug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim($name)));
                        $fallbackSlug = trim($fallbackSlug, '-');
                    }
                }

                if ($fallbackSlug) {
                    $fdaData = $this->openFdaService->getBySlug($fallbackSlug);
                    if ($fdaData) {
                        $drugs->push($this->makeSimulatedDrug($fdaData));
                    }
                }
            }
        }

        // Detect duplicate active ingredients (same canonical generic/name selected twice)
        $duplicateIngredients = $this->detectDuplicateIngredients($drugs);

        // Must have at least 2 resolved drugs to compare
        if ($drugs->count() < 2) {
            return [
                'pairs' => [],
                'overall_risk' => 'unknown',
                'coverage_status' => 'none',
                'disclaimer_required' => true,
                'duplicate_ingredients' => $duplicateIngredients,
                'error' => 'Not enough valid drugs found to check interactions.'
            ];
        }

        $pairs = $this->generatePairs($drugs);

        $results = [];
        $coverageCount = 0;
        $maxRiskValue = 0;

        $riskScores = [
            'unknown' => 0,
            'minor' => 1,
            'moderate' => 2,
            'major' => 3
        ];

        foreach ($pairs as $pair) {
            $drugA = $pair[0];
            $drugB = $pair[1];

            // Database/OpenFDA text lookup
            $foundInteractions = $this->lookupInteractions($drugA, $drugB);

            if ($foundInteractions) {
                // Mode 1: Summarize existing FDA interaction text
                $aiResult = $this->aiService->summarize($drugA, $drugB, $foundInteractions);
                $coverage = 'database';
                $confidence = 'high';
                $coverageCount++;
            }
            else {
                // Mode 2: Inference Fallback by drug class
                $aiResult = $this->aiService->infer($drugA, $drugB);
                $coverage = 'ai_inferred';
                $confidence = 'low';
            }

            $riskLevel = $aiResult['risk_level'] ?? 'unknown';
            $maxRiskValue = max($maxRiskValue, $riskScores[$riskLevel] ?? 0);

            $results[] = [
                'drug_a' => $drugA->name,
                'drug_b' => $drugB->name,
                'coverage' => $coverage,
                'risk_level' => $riskLevel,
                'summary' => $aiResult['summary'] ?? 'Unable to generate summary.',
                'confidence' => $confidence,
                'failed' => !empty($aiResult['failed']),
            ];
        }

        // Determine overall metrics
        $overallRisk = array_search($maxRiskValue, $riskScores) ?: 'unknown';

        $coverageStatus = 'none';
        if ($coverageCount > 0) {
            $coverageStatus = $coverageCount === count($pairs) ? 'full' : 'partial';
        }

        return [
            'pairs' => $results,
            'pair_count' => count($pairs),
            'duplicate_ingredients' => $duplicateIngredients,
            'overall_risk' => $overallRisk,
            'coverage_status' => $coverageStatus,
            'disclaimer_required' => true,
            'data_source' => $coverageCount > 0 ? 'label_text' : 'ai_inferred',
            'db_offline' => $dbOffline,
            'evidence' => $this->assessEvidence($drugs, $results),
        ];
    }

    /**
     * Build a simulated Drug model for OpenFDA records.
     * Sets the raw `interactions` attribute so Drug::getCleanInteractionsAttribute()
     * returns the label text instead of null.
     */
    private function makeSimulatedDrug(array $fdaData): Drug
    {
        $drug = new Drug([
            'id' => $fdaData['id'],
            'name' => $fdaData['name'],
            'generic_name' => $fdaData['generic_name'],
            'drug_class' => $fdaData['drug_class'],
        ]);
        $drug->setAttribute('uses', $fdaData['uses'] ?? null);
        $drug->setAttribute('warnings', $fdaData['warnings'] ?? null);
        $drug->setAttribute('side_effects', $fdaData['side_effects'] ?? null);
        $drug->setAttribute('interactions', $fdaData['interactions'] ?? '');

        return $drug;
    }

    /**
     * Normalize ingredient key using known INN/USAN synonyms and identify duplicates.
     */
    private function detectDuplicateIngredients(Collection $drugs): array
    {
        $synonyms = config('evidence.drug_synonyms', []);
        $byIngredient = [];

        foreach ($drugs as $drug) {
            $raw = strtolower(trim((string) ($drug->generic_name ?: $drug->name ?: '')));
            if ($raw === '') {
                continue;
            }
            $canonical = $synonyms[$raw] ?? $raw;
            $byIngredient[$canonical][] = (string) ($drug->name ?: $raw);
        }

        $duplicates = [];
        foreach ($byIngredient as $ingredient => $names) {
            if (count($names) > 1) {
                $duplicates[] = [
                    'ingredient' => $ingredient,
                    'drugs' => array_values($names),
                ];
            }
        }

        return $duplicates;
    }

    private function assessEvidence(Collection $drugs, array $results): array
    {
        $names = $drugs->map(fn ($d) => strtolower($d->generic_name ?: $d->name))->values()->all();

        return $this->evidence->assess(
            ['interactions' => array_map(fn ($r) => [
                'drug_a' => $r['drug_a'], 'drug_b' => $r['drug_b'], 'effect' => $r['summary'], 'coverage' => $r['coverage'],
            ], array_values(array_filter($results, fn ($r) => !$r['failed'])))],
            '',
            'en',
            ['drugs' => $names, 'keywords' => array_merge($names, ['interaction', 'concomitant', 'coadministration'])]
        );
    }

    /**
     * Generate combinatorial pairs (e.g. A,B,C -> AB, AC, BC)
     */
    private function generatePairs(Collection $drugs): array
    {
        $pairs = [];
        $drugArray = $drugs->values()->all();
        $count = count($drugArray);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $pairs[] = [$drugArray[$i], $drugArray[$j]];
            }
        }

        return $pairs;
    }

    /**
     * Find mentions of B in A's interactions, and A in B's interactions.
     * Uses case-insensitive regex matching.
     */
    private function lookupInteractions(Drug $drugA, Drug $drugB): ?string
    {
        $combinedText = '';

        $aInteractions = strip_tags($drugA->clean_interactions ?? '');
        $bInteractions = strip_tags($drugB->clean_interactions ?? '');

        // Safe regex quote handles potential nulls and weird characters
        $termsA = array_filter([
            strtolower(trim((string) ($drugA->name ?? ''))),
            strtolower(trim((string) ($drugA->generic_name ?? ''))),
        ]);
        $termsB = array_filter([
            strtolower(trim((string) ($drugB->name ?? ''))),
            strtolower(trim((string) ($drugB->generic_name ?? ''))),
        ]);

        if (!empty($aInteractions) && !empty($termsB)) {
            $patternA = '/\b(' . implode('|', array_map(fn ($t) => preg_quote($t, '/'), array_unique($termsB))) . ')\b/i';
            if (preg_match($patternA, $aInteractions)) {
                $combinedText .= "Interactions on {$drugA->name} label: " . $this->extractContext($aInteractions, $patternA) . "\n";
            }
        }

        if (!empty($bInteractions) && !empty($termsA)) {
            $patternB = '/\b(' . implode('|', array_map(fn ($t) => preg_quote($t, '/'), array_unique($termsA))) . ')\b/i';
            if (preg_match($patternB, $bInteractions)) {
                $combinedText .= "Interactions on {$drugB->name} label: " . $this->extractContext($bInteractions, $patternB) . "\n";
            }
        }

        return empty($combinedText) ? null : trim($combinedText);
    }

    /**
     * Extract surrounding sentence context for a regex match to avoid sending massive texts.
     */
    private function extractContext(string $text, string $pattern): string
    {
        // Split text into sentences roughly
        $sentences = preg_split('/(?<=[.!?])\s+/', $text) ?: [$text];

        $matchedContexts = [];
        foreach ($sentences as $sentence) {
            if (preg_match($pattern, $sentence)) {
                $matchedContexts[] = trim($sentence);
            }
        }

        return implode(" ", array_slice($matchedContexts, 0, 3)); // Return up to 3 relevant sentences
    }
}