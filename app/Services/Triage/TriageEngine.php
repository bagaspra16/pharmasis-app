<?php

namespace App\Services\Triage;

/**
 * The clinical safety decision. Deterministic: no network, no model.
 *
 * Findings can only raise the category. "Routine" is reached only when every
 * requirement is positively met; anything missing gives "unable_to_assess".
 */
class TriageEngine
{
    private array $rules;

    private string $hash;

    public function __construct()
    {
        $json = str_replace("\r\n", "\n", file_get_contents(config('triage.rules_path')));
        $this->rules = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $this->hash = substr(hash('sha256', $json), 0, 16);
    }

    public function ruleset(): array
    {
        return $this->rules;
    }

    public function hash(): string
    {
        return $this->hash;
    }

    public function isApproved(): bool
    {
        $approval = config('triage.approval');

        return !empty($approval['reviewer']) && !empty($approval['qualification'])
            && !empty($approval['date']) && ($approval['ruleset_hash'] ?? null) === $this->hash;
    }

    /** Whether the assessment may be shown to users. */
    public function isActive(): bool
    {
        return config('triage.enabled') && ($this->isApproved() || config('triage.allow_unreviewed'));
    }

    /** @return string[] Ids of findings whose patterns appear, without negation or uncertainty, in the text. */
    public function match(string $text): array
    {
        return $this->analyzeMatches($text)['present'];
    }

    /**
     * Detailed match breakdown distinguishing affirmative findings from negated
     * and uncertain mentions.
     *
     * @return array{present:string[],negated:string[],uncertain:string[]}
     */
    public function analyzeMatches(string $text): array
    {
        $text = mb_strtolower(str_replace(['’', '‘'], "'", $text));
        $present = [];
        $negated = [];
        $uncertain = [];

        foreach ($this->rules['findings'] as $id => $finding) {
            foreach ($finding['patterns'] as $pattern) {
                preg_match_all('~' . $pattern . '~u', $text, $matches, PREG_OFFSET_CAPTURE);
                foreach ($matches[0] as [$matchedText, $offset]) {
                    $before = substr($text, 0, $offset);
                    $after  = substr($text, $offset + strlen($matchedText));

                    $selfNegating = (bool) preg_match('/^(tidak|tak|gak|ga|nggak|enggak|can\'?t|cannot|do not|don\'t|won\'t)\b/u', trim($matchedText));

                    if ($this->isUncertain($before, $after)) {
                        $uncertain[$id] = $id;
                        continue;
                    }

                    if ($selfNegating) {
                        // Self-negating phrases like "tidak bisa bernapas" or "can't breathe" are affirmative
                        // emergency descriptions unless explicitly negated/framed outside (e.g. "tidak ada keluhan ...").
                        if ($this->hasOuterNegation($before)) {
                            $negated[$id] = $id;
                            continue;
                        }
                        $present[$id] = $id;
                        unset($negated[$id], $uncertain[$id]);
                        break 2;
                    }

                    if ($this->isNegated($before) || $this->isPostNegated($after)) {
                        $negated[$id] = $id;
                        continue;
                    }

                    $present[$id] = $id;
                    unset($negated[$id], $uncertain[$id]);
                    break 2;
                }
            }
        }

        return [
            'present'   => array_values($present),
            'negated'   => array_values(array_diff($negated, $present)),
            'uncertain' => array_values(array_diff($uncertain, $present)),
        ];
    }

    /**
     * @param string[]    $findings      Finding ids present
     * @param array       $context       age, duration, risk[], denied_warning_signs, uncertain_warning_signs, contradictions
     * @param bool|null   $otherSymptoms null when nothing could tell
     * @return array{category:string,rules:array,findings:string[],missing:string[]}
     */
    public function assess(array $findings, array $context = [], ?bool $otherSymptoms = null): array
    {
        $age = $context['age'] ?? null;
        $risk = $context['risk'] ?? null;
        if ($age === 'under_3_months') {
            $findings[] = 'infant_young';
        }
        $findings = array_values(array_unique(array_intersect($findings, array_keys($this->rules['findings']))));

        $matched = array_values(array_filter(
            $this->rules['rules'],
            fn ($rule) => $this->applies($rule, $findings, $context)
        ));

        foreach (['emergency', 'urgent'] as $level) {
            $hits = array_values(array_filter($matched, fn ($r) => $r['level'] === $level));
            if ($hits) {
                return $this->result($level, $hits, $findings);
            }
        }

        $missing = [];
        if (!$age) {
            $missing[] = 'age';
        }
        if (empty($context['duration'])) {
            $missing[] = 'duration';
        }
        if ($risk === null) {
            $missing[] = 'risk';
        }
        if (empty($context['denied_warning_signs']) || !empty($context['uncertain_warning_signs'])) {
            $missing[] = 'warning_signs';
        }
        if (!empty($context['contradictions'])) {
            $missing[] = 'contradictory_answers';
        }

        $routine = array_values(array_filter(
            $this->rules['routine'],
            fn ($r) => in_array($r['finding'], $findings, true)
        ));
        // A finding outside the routine list means this is not a routine picture.
        $unexplained = array_diff($findings, array_column($this->rules['routine'], 'finding'));

        if (!$routine || $unexplained || $otherSymptoms !== false) {
            $missing[] = 'recognised_complaint';
        }
        if ($age && !in_array($age, ['5_to_17', '18_to_64'], true)) {
            $missing[] = 'age_group_not_covered';
        }
        if ($risk) {
            $missing[] = 'risk_condition';
        }
        if (($context['severity'] ?? null) === 'severe') {
            $missing[] = 'severe_symptoms';
        }

        return $missing
            ? $this->result('unable_to_assess', [], $findings, $missing)
            : $this->result('routine', $routine, $findings);
    }

    private function applies(array $rule, array $findings, array $context): bool
    {
        if (!empty($rule['all']) && array_diff($rule['all'], $findings)) {
            return false;
        }
        if (!empty($rule['any']) && !array_intersect($rule['any'], $findings)) {
            return false;
        }
        if (!empty($rule['duration']) && !in_array($context['duration'] ?? null, $rule['duration'], true)) {
            return false;
        }
        if (!empty($rule['risk']) && !array_intersect($rule['risk'], $context['risk'] ?? [])) {
            return false;
        }

        return true;
    }

    private function currentClause(string $before): string
    {
        $clauses = preg_split('/[.;!?\n]|\b(but|however|yet|although|tapi|tetapi|namun|melainkan|sedangkan)\b/u', $before);

        return (string) end($clauses);
    }

    private function isNegated(string $before): bool
    {
        $clause = $this->currentClause($before);

        // 1. Direct negator before the phrase (allowing short filler words like "any", "keluhan", "signs of")
        if (preg_match(
            "/\\b(no|not|without|never|none|neither|nor|don't have|do not have|doesn't have|does not have|didn't have|did not have|haven't had|have not had|had no|denies|denied|deny|free of|absence of|ruled out|tidak|tak|tanpa|bukan|gak|ga|nggak|enggak|belum|tiada|menyangkal|bebas dari)\\s+((any|ada|a|an|merasakan|mengalami|punya|keluhan|gejala|riwayat|tanda|signs? of|history of|symptoms? of|feeling|having)\\s+){0,3}$/u",
            $clause
        )) {
            return true;
        }

        // 2. Coordinate list negation in the same clause: "no fever, chest pain, or cough" / "tidak ada demam atau nyeri dada"
        // Breaks scope if a positive assertion verb appears after the negator (e.g. "no fever, I have chest pain").
        if (preg_match(
            "/\\b(no|without|neither|denies|denied|tidak ada|tanpa|tidak mengalami|tidak merasakan|gak ada|nggak ada)\\s+[^,.;!?\\n]{1,60}(?:,|\\bor\\b|\\bnor\\b|\\batau\\b|\\bmaupun\\b)\\s*(?:(?:any|ada)\\s+)?$/u",
            $clause
        )) {
            if (!preg_match("/\\b(i have|i've got|i feel|now|suddenly|started|saya punya|saya merasakan|mengalami|mulai|tiba-tiba)\\b/u", $clause)) {
                return true;
            }
        }

        return false;
    }

    private function hasOuterNegation(string $before): bool
    {
        $clause = $this->currentClause($before);

        return (bool) preg_match(
            "/\\b(no|without|denies|denied|tidak ada|tanpa|bukan|gak ada|nggak ada)\\s+((keluhan|gejala|riwayat|tanda|signs? of|symptoms? of)\\s+){1,2}$/u",
            $clause
        );
    }

    private function isPostNegated(string $after): bool
    {
        // Only check within the same line/clause (never cross newlines or sentence boundaries).
        $sameLine = explode("\n", $after, 2)[0];
        $head = substr($sameLine, 0, 40);

        return (bool) preg_match(
            "/^[ \\t]*(?:[:\\-\\?][ \\t]*(?:no|none|absent|negative|denied|tidak ada|tidak|gak ada|nggak ada|nihil|negatif)|(?:tidak ada|gak ada|nggak ada|nihil|absent))\\b/u",
            $head
        );
    }

    private function isUncertain(string $before, string $after): bool
    {
        $clause = $this->currentClause($before);

        if (preg_match(
            "/\\b(not sure (?:if|whether|about)|unsure (?:if|whether|about)|don't know (?:if|whether)|do not know (?:if|whether)|cannot tell (?:if|whether)|can't tell (?:if|whether)|wonder(?:ing)? if|could .{0,25} cause|can .{0,25} cause|does .{0,25} cause|is .{0,25} dangerous|is .{0,25} serious|what if|tidak (?:tahu|yakin) (?:apakah|kalau)|kurang (?:tahu|yakin)|belum (?:tahu|yakin)|apakah .{0,25} (?:menyebabkan|berbahaya|serius))\\s*(?:i |he |she |they |we |there is |it is |ada |mengalami |punya )?$/u",
            $clause
        )) {
            return true;
        }

        $afterHead = substr($after, 0, 25);
        if (preg_match('/^\s*(?:\?|or not\b|atau tidak\b)/u', $afterHead) && preg_match('/\b(is|does|can|could|apakah|mungkin|not sure|unsure)\b/u', $clause)) {
            return true;
        }

        return false;
    }

    private function result(string $category, array $rules, array $findings, array $missing = []): array
    {
        return compact('category', 'rules', 'findings', 'missing') + [
            'ruleset_version' => $this->rules['version'],
            'ruleset_hash'    => $this->hash,
        ];
    }
}
