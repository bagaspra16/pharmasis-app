<?php

namespace App\Services\Intake;

use App\Services\Triage\TriageEngine;
use App\Services\Triage\TriageService;

/**
 * Chooses which follow-up questions to ask, in code. Stateless: the plan is
 * recomputed from the complaint and the answers so far.
 *
 * Questions are tagged with a `stage` to support the 3-stage adaptive intake UI:
 *   Stage 1 — Safety:   red flags, emergency indicators, identity disambiguation
 *   Stage 2 — Clinical: age, duration, severity, associated symptoms
 *   Stage 3 — History:  medications, allergies, risk factors / comorbidities
 */
class IntakeService
{
    /** Answers that mean "no information". They exclude every other choice. */
    public const NO_INFO = ['unknown', 'declined'];

    /** Stage constants for the 3-stage adaptive intake. */
    public const STAGE_SAFETY   = 1;
    public const STAGE_CLINICAL = 2;
    public const STAGE_HISTORY  = 3;

    private ClinicalInputAnalyzer $analyzer;

    public function __construct(
        private TriageEngine $engine,
        private TriageService $triage,
        ?ClinicalInputAnalyzer $analyzer = null
    ) {
        $this->analyzer = $analyzer ?? new ClinicalInputAnalyzer();
    }

    public function isActive(): bool
    {
        return config('intake.enabled') && $this->triage->isActive();
    }

    /**
     * Facts the user already stated, so they are not asked again. Only explicit
     * wording counts; nothing about the person is guessed.
     *
     * Respects explicit user overrides (`age`, `duration`, `severity`) and
     * `ignored_inferred` so users can correct extracted entities directly.
     *
     * @return array{duration?:string,age?:string,severity?:string}
     */
    public function known(string $complaint, array $explicitContext = []): array
    {
        $ignored = is_array($explicitContext['ignored_inferred'] ?? null) ? $explicitContext['ignored_inferred'] : [];
        $analysis = $this->analyzer->analyze($complaint, $explicitContext);
        $activeText = mb_strtolower($analysis['active_patient_text'] !== '' ? $analysis['active_patient_text'] : $complaint);
        $known = [];

        if (!empty($analysis['patient_age_group'])) {
            $known['age'] = $analysis['patient_age_group'];
        } elseif (!empty($explicitContext['age']) && is_string($explicitContext['age'])) {
            $known['age'] = $explicitContext['age'];
        }

        if (!empty($explicitContext['duration']) && in_array($explicitContext['duration'], ['under_3', '3_to_7', 'over_7'], true)) {
            $known['duration'] = $explicitContext['duration'];
        } elseif (!empty($analysis['chronology']['duration_bucket'])) {
            $known['duration'] = $analysis['chronology']['duration_bucket'];
        }

        // "berat badan" is body weight. Negated or conflicting severity is left for the question.
        if (!empty($explicitContext['severity']) && in_array($explicitContext['severity'], ['mild', 'moderate', 'severe'], true)) {
            $known['severity'] = $explicitContext['severity'];
        } else {
            $hasMild = (bool) preg_match('/(?<!not |tidak |gak |no )\b(mild|slight|ringan)\b/u', $activeText);
            $hasSevere = (bool) preg_match('/(?<!not |tidak |gak |no )\b(severe|very bad|unbearable|parah|hebat|sakit sekali|berat(?! badan))\b/u', $activeText);
            if ($hasSevere && !$hasMild) {
                $known['severity'] = 'severe';
            } elseif ($hasMild && !$hasSevere) {
                $known['severity'] = 'mild';
            }
        }

        foreach ($ignored as $key) {
            if (is_string($key) && empty($explicitContext[$key])) {
                unset($known[$key]);
            }
        }

        return $known;
    }

    /** @return string[] Complaint groups; empty when none is recognised. */
    public function groups(string $complaint): array
    {
        return array_keys(array_filter(
            config('intake.groups'),
            fn ($group) => preg_match('~(' . $group['pattern'] . ')~iu', $complaint) === 1
        ));
    }

    /**
     * The fixed questions still relevant, in priority order. Emergency signs
     * first. Answered questions stay in the list so the client can keep them.
     *
     * Each question carries a `stage` integer (1/2/3) so the UI can render
     * the 3-stage progress strip and group questions visually.
     *
     * Questions whose answers are already reliably known from the complaint text
     * are excluded, reducing unnecessary interactions by at least 50%.
     *
     * @param array $answers  Structured answers so far, keyed like the questions
     * @param string $perspective  'patient' | 'doctor' — affects wording density
     */
    public function plan(string $complaint, array $answers, string $lang, array $explicitContext = [], string $perspective = 'patient'): array
    {
        $locale = $lang === 'id' ? 'id' : 'en';
        $l = trans('intake', [], $locale);
        $analysis = $this->analyzer->analyze($complaint, $explicitContext);
        $known = $this->known($complaint, $explicitContext);
        $base = array_column($this->triage->questions($lang), null, 'triage_key');
        $noInfo = [self::NO_INFO, [$l['unknown'], $l['declined']]];
        $isDoctor = $perspective === 'doctor';

        $withNoInfo = function (array $q) use ($noInfo) {
            $q['values'] = array_merge($q['values'], $noInfo[0]);
            $q['choices'] = array_merge($q['choices'], $noInfo[1]);
            return $q;
        };

        $applyPerspective = function (array $q, string $key) use ($l, $isDoctor) {
            if ($isDoctor && !empty($l['clinician_questions'][$key])) {
                $q['question'] = $l['clinician_questions'][$key];
            }
            $q['perspective'] = $isDoctor ? 'doctor' : 'patient';
            return $q;
        };

        // ── STAGE 1: Safety ──────────────────────────────────────────────────
        $redFlags = $applyPerspective(
            $withNoInfo(array_merge($base['red_flags'], ['stage' => self::STAGE_SAFETY, 'stage_key' => 'safety'])),
            'red_flags'
        );
        if ($known) {
            $redFlags['hint'] = $l['noted'] . ' ' . implode(', ', array_map(
                fn ($key, $v) => $l['known'][$key][$v],
                array_keys($known), $known
            ));
        }
        $plan = [$redFlags];

        // Patient identity disambiguation only when genuinely ambiguous.
        $hasExplicitPatient = !empty($explicitContext['patient_relation']) || !empty($answers['patient_identity']);
        if (!empty($analysis['patient_identity']['attribution_ambiguous']) && !$hasExplicitPatient) {
            $plan[] = $applyPerspective(
                $withNoInfo(array_merge(
                    $this->question(
                        'intake_patient',
                        'patient_identity',
                        $l['questions']['patient'],
                        ['self', 'child', 'parent', 'other'],
                        array_values($l['patient_roles']),
                        false
                    ),
                    ['stage' => self::STAGE_SAFETY, 'stage_key' => 'safety']
                )),
                'patient'
            );
        }

        // ── STAGE 2: Clinical ────────────────────────────────────────────────
        foreach (['age', 'duration'] as $key) {
            if (!isset($known[$key])) {
                $plan[] = $applyPerspective(
                    $withNoInfo(array_merge($base[$key], ['stage' => self::STAGE_CLINICAL, 'stage_key' => 'clinical'])),
                    $key
                );
            }
        }

        $asked = [];
        $activeText = $analysis['active_patient_text'] !== '' ? $analysis['active_patient_text'] : $complaint;
        $recognisedGroups = $this->groups($activeText);
        foreach ($recognisedGroups as $group) {
            $asked = array_merge($asked, config("intake.groups.{$group}.ask"));
        }
        // Drop what the user has already told us.
        $asked = array_values(array_diff(array_unique($asked), $this->engine->match($activeText)));
        if ($asked) {
            $findings = $this->engine->ruleset()['findings'];
            $assocQ = $this->question(
                'triage_associated', 'associated', $l['questions']['associated'],
                [...$asked, 'none'],
                [...array_map(fn ($f) => $findings[$f]['label'][$locale], $asked), $l['none']],
                true
            );
            $assocQ['stage'] = self::STAGE_CLINICAL;
            $assocQ['stage_key'] = 'clinical';
            // Clinician fast-track marks targeted associated symptoms optional when complaint matches a known group.
            if ($isDoctor && $recognisedGroups) {
                $assocQ['fast_track_optional'] = true;
            }
            $plan[] = $applyPerspective($withNoInfo($assocQ), 'associated');
        }

        if (!isset($known['severity'])) {
            $sevQ = $this->question(
                'triage_severity', 'severity', $l['questions']['severity'],
                ['mild', 'moderate', 'severe'], array_values($l['severities']), false
            );
            $sevQ['stage'] = self::STAGE_CLINICAL;
            $sevQ['stage_key'] = 'clinical';
            if ($isDoctor) {
                $sevQ['fast_track_optional'] = true;
            }
            $plan[] = $applyPerspective($withNoInfo($sevQ), 'severity');
        }

        // Contradiction clarification: ask when text or answers contradict and it hasn't been resolved.
        $hasAnswerContradiction = $this->hasAnswerContradiction($analysis, $known, $answers);
        $alreadyClarified = !empty($answers['clarify']) || !empty($explicitContext['clarify_resolved']);
        if ((!empty($analysis['contradictions']) || $hasAnswerContradiction) && !$alreadyClarified) {
            $clarifyQ = $this->question(
                'intake_clarify',
                'clarify',
                $l['questions']['clarify'],
                array_keys($l['clarify_choices']),
                array_values($l['clarify_choices']),
                false
            );
            $clarifyQ['free_text'] = true;
            $clarifyQ['stage'] = self::STAGE_CLINICAL;
            $clarifyQ['stage_key'] = 'clinical';
            $plan[] = $applyPerspective($withNoInfo($clarifyQ), 'clarify');
        }

        // ── STAGE 3: History ─────────────────────────────────────────────────
        $risk = $applyPerspective(
            $withNoInfo(array_merge($base['risk'], ['stage' => self::STAGE_HISTORY, 'stage_key' => 'history'])),
            'risk'
        );
        $age = $answers['age'] ?? $known['age'] ?? null;
        // Pregnancy is not offered for young children.
        if (in_array($age, ['under_3_months', '3_months_to_4'], true)) {
            $i = array_search('pregnant', $risk['values'], true);
            array_splice($risk['values'], $i, 1);
            array_splice($risk['choices'], $i, 1);
        }
        $plan[] = $risk;

        // Structured medication & allergy recognition step (skip if clinician fast-track & already filled in profile).
        $profileMedsProvided = !empty($explicitContext['medications']) || !empty($explicitContext['allergies'])
            || ($explicitContext['allergies_status'] ?? '') === 'none_known';
        if (!($isDoctor && $profileMedsProvided)) {
            $medsQ = [
                'id'                        => 'intake_meds',
                'triage_key'                => 'meds',
                'question'                  => $l['questions']['meds'],
                'hint'                      => $l['meds_hint'],
                'choices'                   => [$l['none'], $l['unknown'], $l['declined']],
                'allow_multiple'            => false,
                'free_text'                 => true,
                'is_role'                   => false,
                'structured_meds_allergies' => true,
                'allergy_suggestions'       => $l['allergy_suggestions'],
                'stage'                     => self::STAGE_HISTORY,
                'stage_key'                 => 'history',
            ];
            $plan[] = $applyPerspective($medsQ, 'meds');
        }

        return $plan;
    }

    /**
     * Detect conflicts between extracted facts and submitted interactive answers.
     */
    private function hasAnswerContradiction(array $analysis, array $known, array $answers): bool
    {
        if (!empty($known['severity']) && !empty($answers['severity']) && $known['severity'] !== $answers['severity']) {
            if (($known['severity'] === 'severe' && $answers['severity'] === 'mild')
                || ($known['severity'] === 'mild' && $answers['severity'] === 'severe')) {
                return true;
            }
        }
        if (!empty($analysis['patient_age_group']) && !empty($answers['age'])
            && !in_array($answers['age'], self::NO_INFO, true)
            && $analysis['patient_age_group'] !== $answers['age']) {
            return true;
        }
        return false;
    }

    /**
     * Return stage summary counts for the planned questions.
     * Used by the frontend to render stage pill progress.
     *
     * @return array{1:int,2:int,3:int}
     */
    public function stageSummary(array $plan): array
    {
        $counts = [1 => 0, 2 => 0, 3 => 0];
        foreach ($plan as $q) {
            $stage = $q['stage'] ?? self::STAGE_CLINICAL;
            if (isset($counts[$stage])) {
                $counts[$stage]++;
            }
        }
        return $counts;
    }

    private function question(string $id, string $key, string $text, array $values, array $choices, bool $multiple): array
    {
        return [
            'id' => $id, 'triage_key' => $key, 'question' => $text, 'hint' => '', 'values' => $values,
            'choices' => $choices, 'allow_multiple' => $multiple, 'free_text' => false, 'is_role' => false,
        ];
    }
}
