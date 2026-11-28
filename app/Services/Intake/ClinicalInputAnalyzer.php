<?php

namespace App\Services\Intake;

/**
 * Deterministic clinical input parser.
 *
 * Separates the actual patient from the person submitting the assessment,
 * prevents third-party historical mentions from contaminating active patient
 * findings, and preserves negation, uncertainty, chronology, contradictions,
 * and unverified medication/allergy mentions.
 */
class ClinicalInputAnalyzer
{
    private const NUMBERS = [
        'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7,
        'eight' => 8, 'nine' => 9, 'ten' => 10,
        'satu' => 1, 'dua' => 2, 'tiga' => 3, 'empat' => 4, 'lima' => 5, 'enam' => 6, 'tujuh' => 7,
        'delapan' => 8, 'sembilan' => 9, 'sepuluh' => 10,
    ];

    /** Third-party relation patterns (ordered by specificity). */
    private const CAREGIVER_FOR_MAP = [
        'child'    => '/\b(?:for|asking for|about|my|untuk|buat|mengenai|tentang)\s+(?:my\s+)?(?:baby|infant|toddler|newborn|son|daughter|child|kid|anak(?:\s+saya)?|bayi(?:\s+saya)?|balita(?:\s+saya)?)\b/iu',
        'parent'   => '/\b(?:for|asking for|about|untuk|buat|mengenai|tentang)\s+(?:my\s+)?(?:mom|mother|dad|father|ibu(?:\s+saya)?|ayah(?:\s+saya)?|bapak(?:\s+saya)?|mama(?:\s+saya)?|papa(?:\s+saya)?)\b/iu',
        'spouse'   => '/\b(?:for|asking for|about|untuk|buat|mengenai|tentang)\s+(?:my\s+)?(?:wife|husband|partner|spouse|istri(?:\s+saya)?|suami(?:\s+saya)?|pasangan(?:\s+saya)?)\b/iu',
        'relative' => '/\b(?:for|asking for|about|untuk|buat|mengenai|tentang)\s+(?:my\s+)?(?:grandmother|grandfather|grandma|grandpa|brother|sister|sibling|friend|relative|nenek|kakek|kakak|adik|saudara|teman)\b/iu',
        'patient'  => '/\b(?:my\s+patient|a\s+patient|pasien\s+saya|seorang\s+pasien)\b/iu',
    ];

    private const THIRD_PARTY_SUBJECT_REGEX = '/\b(?:my\s+)?(?:father|dad|mother|mom|parent|parents|grandmother|grandfather|grandma|grandpa|brother|sister|husband|wife|spouse|partner|son|daughter|child|kid|baby|infant|toddler|friend|neighbor|colleague|relative|ayah|bapak|ibu|mama|papa|orang\s*tua|nenek|kakek|kakak|adik|suami|istri|pasangan|anak|bayi|teman|saudara|keluarga)\b(?:\s+saya)?/iu';

    private const SELF_SUBJECT_REGEX = '/\b(?:i|i\'m|i\s+am|my|me|myself|saya|aku|diri\s+saya)\b/iu';

    private const PAST_ONLY_REGEX = '/\b(?:last\s+(?:year|month|week)|years?\s+ago|months?\s+ago|previously|in\s+the\s+past|history\s+of|used\s+to\s+have|had\s+a\s+history|dulu|tahun\s+lalu|bulan\s+lalu|minggu\s+lalu|beberapa\s+tahun\s+lalu|riwayat|pernah\s+mengalami|sudah\s+sembuh)\b/iu';

    private const CURRENT_URGENT_REGEX = '/\b(?:right\s+now|currently|today|this\s+morning|tonight|just\s+now|suddenly|won\'t\s+wake|not\s+waking|collapsed|kejang|pingsan|sekarang|barusan|tiba-tiba|mendadak|hari\s+ini|tadi\s+pagi)\b/iu';

    private const UNCERTAINTY_REGEX = '/\b(?:not\s+sure\s+(?:if|whether|about)|unsure\s+(?:if|whether|about)|don\'t\s+know\s+(?:if|whether)|do\s+not\s+know\s+(?:if|whether)|maybe|perhaps|possibly|could\s+it\s+be|might\s+be|i\s+wonder\s+if|tidak\s+(?:tahu|yakin)\s+(?:apakah|kalau)|kurang\s+(?:tahu|yakin)|belum\s+(?:tahu|yakin)|mungkin|barangkali|ragu)\b/iu';

    /**
     * Analyze free-form clinical text + optional explicit patient profile/context.
     *
     * @param  array<string,mixed> $explicitContext  e.g. ['patient_relation' => 'child', 'age' => '3_months_to_4', ...]
     * @return array<string,mixed>
     */
    public function analyze(string $text, array $explicitContext = []): array
    {
        $raw = trim($text);
        $clauses = $this->splitClauses($raw);

        $identity = $this->detectIdentity($raw, $clauses, $explicitContext);
        $segmented = $this->segmentClauses($clauses, $identity);
        $peopleAges = $this->extractAges($raw, $clauses);
        $patientAge = $this->resolvePatientAge($peopleAges, $identity, $explicitContext);
        $chronology = $this->extractChronology($segmented['active_patient_text'], $clauses);
        $uncertainties = $this->extractUncertainties($clauses);
        $contradictions = $this->detectContradictions($segmented['active_patient_text'], $chronology);
        $medications = $this->extractMedications($raw, $explicitContext);
        $allergies = $this->extractAllergies($raw, $explicitContext);

        return [
            'patient_identity'    => $identity,
            'active_patient_text' => $segmented['active_patient_text'],
            'non_patient_notes'   => $segmented['non_patient_notes'],
            'historical_notes'    => $segmented['historical_notes'],
            'patient_age_group'   => $patientAge,
            'ages_detected'       => $peopleAges,
            'chronology'          => $chronology,
            'uncertainties'       => $uncertainties,
            'contradictions'      => $contradictions,
            'medications'         => $medications,
            'allergies'           => $allergies,
        ];
    }

    /** @return string[] */
    private function splitClauses(string $text): array
    {
        if ($text === '') {
            return [];
        }
        $parts = preg_split('/(?<=[.!?;])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_filter(array_map('trim', $parts ?: [$text]), fn ($c) => $c !== ''));
    }

    private function detectIdentity(string $raw, array $clauses, array $explicitContext): array
    {
        $explicitRelation = $explicitContext['patient_relation'] ?? null;
        $explicitRelation = is_string($explicitRelation) ? strtolower(trim($explicitRelation)) : null;

        $explicitSelf = (bool) preg_match('/\b(?:for\s+myself|asking\s+for\s+myself|untuk\s+(?:diri\s+)?saya\s+sendiri|saya\s+sendiri\s+yang\s+sakit)\b/iu', $raw);
        $caregiverFor = null;
        foreach (self::CAREGIVER_FOR_MAP as $role => $pattern) {
            if (preg_match($pattern, $raw)) {
                $caregiverFor = $role;
                break;
            }
        }

        $hasSelf = (bool) preg_match(self::SELF_SUBJECT_REGEX, $raw);
        preg_match_all(self::THIRD_PARTY_SUBJECT_REGEX, $raw, $thirdPartyMatches);
        $thirdParties = array_values(array_unique(array_map('mb_strtolower', $thirdPartyMatches[0] ?? [])));

        $multiplePeople = count($thirdParties) > 1 || ($hasSelf && count($thirdParties) >= 1);

        // Determine primary patient subject
        if ($explicitRelation && in_array($explicitRelation, ['self', 'child', 'parent', 'spouse', 'relative', 'patient', 'other'], true)) {
            $subject = $explicitRelation;
            $submitterIsPatient = $explicitRelation === 'self';
            $ambiguous = false;
        } elseif ($caregiverFor) {
            $subject = $caregiverFor;
            $submitterIsPatient = false;
            $ambiguous = false;
        } elseif ($explicitSelf) {
            $subject = 'self';
            $submitterIsPatient = true;
            $ambiguous = false;
        } elseif (!$hasSelf && count($thirdParties) === 1) {
            // e.g. "Anak saya kejang", "She passed out", "My dad's face is drooping"
            $subject = $this->classifyRelationToken($thirdParties[0]);
            $submitterIsPatient = false;
            $ambiguous = false;
        } elseif ($hasSelf && count($thirdParties) >= 1) {
            // Multiple people mentioned without explicit "asking for X" framing.
            // Check if third party only appears in past-history or non-symptom context vs active symptom conflict.
            $selfHasSymptom = $this->selfHasSymptom($clauses);
            $thirdHasActiveSymptom = $this->thirdPartyHasActiveSymptom($clauses);

            if ($selfHasSymptom && !$thirdHasActiveSymptom) {
                $subject = 'self';
                $submitterIsPatient = true;
                $ambiguous = false;
            } elseif (!$selfHasSymptom && $thirdHasActiveSymptom && count($thirdParties) === 1) {
                $subject = $this->classifyRelationToken($thirdParties[0]);
                $submitterIsPatient = false;
                $ambiguous = false;
            } else {
                // Both have active complaints/ages or multiple dependents mentioned
                $subject = 'unknown';
                $submitterIsPatient = null;
                $ambiguous = true;
            }
        } elseif (count($thirdParties) > 1) {
            $subject = 'unknown';
            $submitterIsPatient = false;
            $ambiguous = true;
        } else {
            $subject = $hasSelf ? 'self' : 'unknown';
            $submitterIsPatient = $hasSelf ? true : null;
            $ambiguous = false;
        }

        return [
            'subject'                  => $subject,
            'submitter_is_patient'     => $submitterIsPatient,
            'multiple_people_detected' => $multiplePeople,
            'attribution_ambiguous'    => $ambiguous,
            'third_parties'            => $thirdParties,
        ];
    }

    private function classifyRelationToken(string $token): string
    {
        if (preg_match('/baby|infant|toddler|newborn|son|daughter|child|kid|anak|bayi|balita/iu', $token)) {
            return 'child';
        }
        if (preg_match('/mom|mother|dad|father|ibu|ayah|bapak|mama|papa|orang\s*tua/iu', $token)) {
            return 'parent';
        }
        if (preg_match('/wife|husband|spouse|partner|istri|suami|pasangan/iu', $token)) {
            return 'spouse';
        }
        return 'relative';
    }

    private function selfHasSymptom(array $clauses): bool
    {
        foreach ($clauses as $c) {
            if (preg_match('/\b(?:i|i\'m|i\s+am|my\s+(?:head|chest|stomach|throat|back|leg|arm|eye|skin)|saya|aku)\b/iu', $c)
                && !preg_match(self::THIRD_PARTY_SUBJECT_REGEX, $c)
                && preg_match('/\b(?:pain|ache|fever|cough|sick|hurts?|nausea|vomit|diarrh|rash|dizzy|demam|batuk|nyeri|sakit|mual|pusing|pilek|sesak|muntah|diare|gatal|lemas)\b/iu', $c)) {
                return true;
            }
        }
        return false;
    }

    private function thirdPartyHasActiveSymptom(array $clauses): bool
    {
        foreach ($clauses as $c) {
            if (preg_match(self::THIRD_PARTY_SUBJECT_REGEX, $c)
                && !preg_match(self::PAST_ONLY_REGEX, $c)
                && preg_match('/\b(?:pain|ache|fever|cough|sick|hurts?|nausea|vomit|diarrh|rash|dizzy|seizure|collapsed|drooping|bleeding|swelling|demam|batuk|nyeri|sakit|mual|pusing|pilek|sesak|kejang|pingsan|pelo|berdarah)\b/iu', $c)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Separate clauses belonging to the active patient vs non-patient / past-resolved context.
     * Fail-safe: acute emergencies happening right now or ambiguous clauses remain in active_patient_text.
     */
    private function segmentClauses(array $clauses, array $identity): array
    {
        if (!$clauses) {
            return ['active_patient_text' => '', 'non_patient_notes' => [], 'historical_notes' => []];
        }

        $active = [];
        $nonPatient = [];
        $historical = [];

        $subject = $identity['subject'];

        foreach ($clauses as $clause) {
            $hasThird = (bool) preg_match(self::THIRD_PARTY_SUBJECT_REGEX, $clause);
            $hasSelf = (bool) preg_match('/\b(?:i|i\'m|i\s+am|me|myself|my\s+(?:head|chest|stomach|throat|back|arm|leg|eye|skin)|saya(?!\s+(?:bertanya|tanya))|aku)\b/iu', $clause);
            $isPastOnly = (bool) preg_match(self::PAST_ONLY_REGEX, $clause) && !preg_match(self::CURRENT_URGENT_REGEX, $clause);

            // Submitter asking for a dependent, clause talks strictly about submitter's own age/meds/history
            if ($identity['submitter_is_patient'] === false && $subject !== 'unknown' && $hasSelf && !$hasThird) {
                if (preg_match('/\b(?:i\s+am\s+\d+|umur\s+saya|saya\s+(?:sendiri\s+)?(?:sehat|tidak\s+sakit|punya|minum)|i\s+(?:take|have\s+diabetes|am\s+fine|am\s+healthy))\b/iu', $clause)) {
                    $nonPatient[] = $clause;
                    continue;
                }
            }

            // Patient is explicitly self, clause is strictly about a third party (family history or non-urgent relative)
            if ($subject === 'self' && $hasThird && !$hasSelf) {
                $isUrgentNow = (bool) preg_match(self::CURRENT_URGENT_REGEX, $clause);
                if ($isPastOnly || !$isUrgentNow) {
                    $nonPatient[] = $clause;
                    continue;
                }
            }

            // Clearly resolved past history for the patient (e.g., "had chest pain 5 years ago, already recovered")
            if ($isPastOnly && preg_match('/\b(?:years?\s+ago|last\s+year|tahun\s+lalu|dulu|sudah\s+sembuh|resolved)\b/iu', $clause)) {
                $historical[] = $clause;
                continue;
            }

            $active[] = $clause;
        }

        // Fail-safe: never leave active_patient_text completely empty if user actually wrote something
        if (!$active && ($nonPatient || $historical)) {
            $active = $clauses;
        }

        return [
            'active_patient_text' => implode(' ', $active),
            'non_patient_notes'   => $nonPatient,
            'historical_notes'    => $historical,
        ];
    }

    /** @return array<int,array{group:string,months:int,subject:string,raw:string}> */
    private function extractAges(string $text, array $clauses): array
    {
        $number = '(\d{1,3}|' . implode('|', array_keys(self::NUMBERS)) . ')';
        $value = fn (string $n) => self::NUMBERS[mb_strtolower($n)] ?? (int) $n;
        $found = [];

        foreach ($clauses as $clause) {
            $lower = mb_strtolower($clause);
            $clauseSubject = preg_match(self::THIRD_PARTY_SUBJECT_REGEX, $lower)
                ? 'third_party'
                : (preg_match('/\b(?:i\s+am|i\'m|umur\s+saya|usia\s+saya|saya\s+\d+)\b/iu', $lower) ? 'self' : 'unspecified');

            preg_match_all("/\\b{$number}[ -](year|month)s?[ -]old\\b/u", $lower, $en, PREG_SET_ORDER);
            preg_match_all("/\\b(?:umur|usia|berumur|berusia)(?:\\s+(?:saya|anak\\s+saya|ibu\\s+saya|ayah\\s+saya|dia|bayi))?\\s+{$number}\\s+(tahun|bulan)\\b/u", $lower, $id, PREG_SET_ORDER);
            preg_match_all("/\\b(?:my\\s+)?(?:son|daughter|child|baby|infant|toddler|anak|bayi)\\s+(?:is|aged|umur)?\\s*{$number}\\s+(years?|months?)\\b/u", $lower, $rel, PREG_SET_ORDER);

            foreach (array_merge($en, $id, $rel) as $m) {
                $numToken = $m[1];
                $unitToken = $m[2];
                $months = $value($numToken) * (str_starts_with($unitToken, 'year') || $unitToken === 'tahun' ? 12 : 1);
                $group = match (true) {
                    $months < 3   => 'under_3_months',
                    $months < 60  => '3_months_to_4',
                    $months < 216 => '5_to_17',
                    $months < 780 => '18_to_64',
                    default       => '65_plus',
                };
                $found[] = [
                    'group'   => $group,
                    'months'  => $months,
                    'subject' => $clauseSubject,
                    'raw'     => $m[0],
                ];
            }
        }

        return $found;
    }

    private function resolvePatientAge(array $ages, array $identity, array $explicitContext): ?string
    {
        if (!empty($explicitContext['age']) && is_string($explicitContext['age'])) {
            return $explicitContext['age'];
        }
        if ($identity['attribution_ambiguous'] || !$ages) {
            return null;
        }

        if ($identity['subject'] === 'self') {
            $selfAges = array_values(array_filter($ages, fn ($a) => $a['subject'] !== 'third_party'));
            $groups = array_unique(array_column($selfAges, 'group'));
            return count($groups) === 1 ? $groups[0] : null;
        }

        if ($identity['submitter_is_patient'] === false && $identity['subject'] !== 'unknown') {
            $depAges = array_values(array_filter($ages, fn ($a) => $a['subject'] === 'third_party'));
            if ($depAges) {
                $groups = array_unique(array_column($depAges, 'group'));
                return count($groups) === 1 ? $groups[0] : null;
            }
        }

        $groups = array_unique(array_column($ages, 'group'));
        return count($groups) === 1 ? $groups[0] : null;
    }

    private function extractChronology(string $activeText, array $clauses): array
    {
        $text = mb_strtolower($activeText);
        $number = '(\d{1,3}|' . implode('|', array_keys(self::NUMBERS)) . ')';
        $value = fn (string $n) => self::NUMBERS[$n] ?? (int) $n;

        // Strip age strings so "for 2 years" vs "2 years old" never collide
        $withoutAges = preg_replace("/\\b{$number}[ -](?:year|month)s?[ -]old\\b/u", ' ', $text);
        $withoutAges = preg_replace("/\\b(?:umur|usia|berumur|berusia)(?:\\s+(?:saya|anak\\s+saya))?\\s+{$number}\\s+(?:tahun|bulan)\\b/u", ' ', $withoutAges);

        $unit = '(day|days|hari|week|weeks|minggu|month|months|bulan|year|years|tahun)';
        preg_match_all("/\\b(?:for|since|past|last|sudah|udah|selama|sejak)\\s+{$number}\\s+{$unit}\\b/u", $withoutAges, $spans, PREG_SET_ORDER);

        $days = [];
        foreach ($spans as $m) {
            $days[] = $value($m[1]) * match (true) {
                in_array($m[2], ['day', 'days', 'hari'], true) => 1,
                in_array($m[2], ['week', 'weeks', 'minggu'], true) => 7,
                default => 30,
            };
        }

        if (!$days && preg_match('/\b(since yesterday|since this morning|since today|sejak kemarin|sejak tadi|sejak pagi|sejak hari ini)\b/u', $text)) {
            $days[] = 1;
        }

        $rest = str_replace(array_column($spans, 0), ' ', $withoutAges);
        $hasVaguePeriod = (bool) preg_match('/\b(weeks?|months?|years?|minggu|seminggu|berminggu|bulan|sebulan|berbulan|tahun|setahun|bertahun|lama)\b/u', $rest);
        if ($hasVaguePeriod) {
            $days = [];
        }

        $buckets = array_unique(array_map(fn ($d) => $d < 3 ? 'under_3' : ($d <= 7 ? '3_to_7' : 'over_7'), $days));

        return [
            'days'               => $days,
            'duration_bucket'    => count($buckets) === 1 ? $buckets[0] : null,
            'has_duration_conflict' => count($buckets) > 1,
            'has_vague_period'   => $hasVaguePeriod,
        ];
    }

    /** @return string[] */
    private function extractUncertainties(array $clauses): array
    {
        $out = [];
        foreach ($clauses as $c) {
            if (preg_match(self::UNCERTAINTY_REGEX, $c)) {
                $out[] = $c;
            }
        }
        return $out;
    }

    /** @return array<int,array{type:string,detail:string}> */
    private function detectContradictions(string $activeText, array $chronology): array
    {
        $contradictions = [];
        $lower = mb_strtolower($activeText);

        if (!empty($chronology['has_duration_conflict'])) {
            $contradictions[] = [
                'type'   => 'duration',
                'detail' => 'Conflicting symptom durations mentioned (' . implode(' vs ', $chronology['days']) . ' days).',
            ];
        }

        $hasMild = (bool) preg_match('/(?<!not |tidak |gak |no )\b(mild|slight|ringan)\b/u', $lower);
        $hasSevere = (bool) preg_match('/(?<!not |tidak |gak |no )\b(severe|very bad|unbearable|parah|hebat|sakit sekali|berat(?! badan))\b/u', $lower);
        if ($hasMild && $hasSevere) {
            $contradictions[] = [
                'type'   => 'severity',
                'detail' => 'Both mild and severe symptom descriptions appear in the same input.',
            ];
        }

        // Check simple negated vs asserted core symptoms (fever, cough, headache, chest pain)
        $pairs = [
            'fever'      => ['neg' => '/\b(no|not|without|tidak|gak|nggak|tanpa)\s+(ada\s+)?(fever|demam)\b/u', 'pos' => '/(?<!no )(?<!not )(?<!without )(?<!tidak )(?<!tidak ada )(?<!gak )(?<!nggak )(?<!tanpa )\b(high fever|fever|demam tinggi|demam)\b/u'],
            'chest_pain' => ['neg' => '/\b(no|not|without|tidak|gak|nggak|tanpa)\s+(ada\s+)?(chest pain|nyeri dada|sakit dada)\b/u', 'pos' => '/(?<!no )(?<!not )(?<!without )(?<!tidak )(?<!tidak ada )(?<!gak )(?<!nggak )(?<!tanpa )\b(chest pain|nyeri dada|sakit dada)\b/u'],
        ];
        foreach ($pairs as $symptom => $rx) {
            if (preg_match($rx['neg'], $lower) && preg_match($rx['pos'], $lower)) {
                $contradictions[] = [
                    'type'   => 'symptom_polarity',
                    'detail' => "Contradictory statements detected for {$symptom}.",
                ];
            }
        }

        return $contradictions;
    }

    /** @return array<int,array{raw:string,name:string,dose:?string,status:string,verified:bool}> */
    private function extractMedications(string $text, array $explicitContext): array
    {
        $items = [];

        if (!empty($explicitContext['medications']) && is_array($explicitContext['medications'])) {
            foreach ($explicitContext['medications'] as $m) {
                if (is_array($m) && !empty($m['name'])) {
                    $items[] = [
                        'raw'      => trim((string) $m['name']),
                        'name'     => trim((string) $m['name']),
                        'dose'     => isset($m['dose']) ? trim((string) $m['dose']) : null,
                        'status'   => in_array($m['status'] ?? '', ['current', 'past', 'uncertain'], true) ? $m['status'] : 'current',
                        'verified' => ($m['verification'] ?? '') === 'catalog_matched',
                    ];
                }
            }
        }

        // Also detect medication mentions with dose in free text (marked unverified)
        if (preg_match_all('/\b([a-zA-Z][a-zA-Z0-9\-]{2,30})\s+(\d+(?:\.\d+)?\s*(?:mg|mcg|g|ml|iu))\b/iu', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $name = trim($m[1]);
                if (in_array(mb_strtolower($name), ['for', 'since', 'about', 'only', 'take', 'taking', 'minum', 'obat', 'dosis'], true)) {
                    continue;
                }
                $items[] = [
                    'raw'      => $m[0],
                    'name'     => $name,
                    'dose'     => trim($m[2]),
                    'status'   => 'uncertain',
                    'verified' => false,
                ];
            }
        }

        return $items;
    }

    /** @return array<int,array{raw:string,allergen:string,reaction:?string,status:string,verified:bool}> */
    private function extractAllergies(string $text, array $explicitContext): array
    {
        $items = [];

        if (!empty($explicitContext['allergies']) && is_array($explicitContext['allergies'])) {
            foreach ($explicitContext['allergies'] as $a) {
                if (is_array($a) && !empty($a['name'])) {
                    $items[] = [
                        'raw'      => trim((string) $a['name']),
                        'allergen' => trim((string) $a['name']),
                        'reaction' => isset($a['reaction']) ? trim((string) $a['reaction']) : null,
                        'status'   => in_array($a['status'] ?? '', ['reported', 'uncertain'], true) ? $a['status'] : 'reported',
                        'verified' => ($a['verification'] ?? '') === 'catalog_matched',
                    ];
                }
            }
        }

        if (preg_match_all('/\b(?:allergic\s+to|allergy\s+to|alergi(?:\s+obat)?)\s+([a-zA-Z][a-zA-Z0-9\s\-]{2,35})(?=[.,;!?]|$|\s+(?:and|dan|with|dengan))/iu', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $allergen = trim($m[1]);
                if (!preg_match('/^(none|no|nothing|tidak|tidak ada|unknown|not sure)$/iu', $allergen)) {
                    $items[] = [
                        'raw'      => $m[0],
                        'allergen' => $allergen,
                        'reaction' => null,
                        'status'   => 'reported',
                        'verified' => false,
                    ];
                }
            }
        }

        return $items;
    }
}
