<?php

namespace App\Services\Quality;

/**
 * Always-on fail-closed MediCheck presentation guard. A source match does not
 * establish that medication, dosing, route or regimen is suitable for a person.
 * Reported medication history, emergency rules and directory source labels
 * are separate from generated recommendations and are never changed here.
 */
final class MedicationAdviceGuard
{
    private const DOSE = '~\p{N}+(?:[.,]\p{N}+)?\s*(?:mg|mcg|µg|μg|ug|g|ml|iu|units?|tablets?|capsules?|pills?|drops?|tetes|tablet|kapsul|миллиграмм\w*|мг|мкг|мл|таблет\w*|毫克|微克|毫升|片|粒|錠|カプセル|ミリグラム|ミリリットル|밀리그램|마이크로그램|밀리리터|정|캡슐|ملغ|مغ|ميكروغرام|مل|أقراص|كبسول\p{L}*)(?![A-Za-z])|\b(?:q\d+h|qhs|bid|tid|qid|\d+\s?[x×]\s?(?:daily|a day|sehari))\b~iu';

    private const MEDICINE = '~\b(?:paracetamol|parasetamol|acetaminophen|ibuprofen|aspirin|antibiotic\w*|antibiotik\w*|antihistamin\w*|analgesic\w*|corticosteroid\w*|steroid\w*|medicine\w*|medication\w*|drug\w*|tablet\w*|capsule\w*|dose\w*|dosage\w*|dosing|obat\w*|dosis|kapsul\w*|medicament\w*|médicament\w*|medicamento\w*|remédio\w*|arzneimittel\w*|medikament\w*|dosierung\w*|dosis\w*|лекарств\w*|препарат\w*|дозиров\w*)\b|药物|用药|剂量|处方|服药|医薬品|薬剤|薬を|服薬|用量|약물|의약품|약을|용량|دواء|دوائية|أدوية|جرعة|وصفة~iu';

    private const ACTION = '~\b(?:take|minum|konsumsi|gunakan|pakai|oleskan|berikan|berhenti|hentikan|tambahkan|kurangi|mulai|prescribe|administer|give|use|apply|start|stop|increase|decrease|switch|inject|tome|toma|tomar|administre|aplique|aplicar|use|prenez|prendre|prendrez|administrez|appliquez|utilisez|nehmen|einnehmen|verabreichen|anwenden|nehmen sie|usar|aplicar|administre|принимать|принимайте|выпейте|назначить|введите)\b|服用|口服|用藥|用药|停药|加量|减量|内服|服薬|投与|増量|減量|복용|투여|증량|감량|تناول|استخدم|أعط|حقن|أوقف~iu';

    // Broad imperative fallback catches unrecognized drug names, while
    // common clearly non-drug self-care instructions are allowed.
    private const IMPERATIVE = '~(?:^|\b(?:you (?:can|should|may)|anda (?:dapat|bisa|sebaiknya)|kamu (?:dapat|bisa|sebaiknya))\s+)(?:take|minum|konsumsi|tome|prenez|nehmen sie|принимайте)\s+(?!(?:a break|a rest|a deep breath|breaks|rest|water|fluids|air(?: putih| hangat)?|water|água|agua|eau|wasser|вод[уы]|makanan|food|meals|your temperature|suhu)\b)\S+~iu';

    private const WARNING_FIELDS = ['when_to_seek_care', 'red_flags', 'warning_signs'];
    private const ADVICE_FIELDS = ['self_care', 'lifestyle', 'management', 'workup', 'recommended_workup', 'self_care_tips', 'lifestyle_tips', 'drug_regimen_considerations', 'when_to_seek_care', 'red_flags', 'warning_signs', 'notes', 'mechanism', 'effect', 'contraindications', 'what_to_ask_doctor'];
    private const ESCALATION = '~\b(?:seek|call|go to|consult|contact|urgent|emergency|hospital|doctor|clinic|segera|darurat|igd|ugd|dokter|rumah sakit|hubungi|periksa|urgencias|médico|ambulancia|urgence|médecin|notruf|notaufnahme|arzt|urgência|médico|скорую|врач|неотложн)\p{L}*\b|就医|急诊|急救|救急|受診|医師|응급|진료|의사|الطوارئ|طبيب|إسعاف~iu';

    public function apply(array $conclusion, string $role): array
    {
        $withheld = 0;
        if ($role === 'patient') {
            // These fields are never part of a patient self-care report.
            foreach (['drugs', 'interactions', 'drug_regimen_considerations'] as $key) {
                if (!empty($conclusion[$key])) {
                    $withheld++;
                    unset($conclusion[$key]);
                }
            }
        } elseif (is_array($conclusion['drugs'] ?? null)) {
            foreach ($conclusion['drugs'] as &$drug) {
                if (!is_array($drug)) {
                    $drug = [];
                    continue;
                }
                // A dosage may be embedded in a display name. Prefer a supplied
                // generic identifier only when it contains no dose; otherwise
                // omit the reference rather than inventing a replacement.
                if (preg_match(self::DOSE, (string) ($drug['name'] ?? ''))) {
                    $generic = (string) ($drug['generic'] ?? '');
                    $withheld++;
                    if ($generic === '' || preg_match(self::DOSE, $generic)) {
                        $drug = [];
                        continue;
                    }
                    $drug['name'] = $generic;
                }
                // Retain reference names and descriptive content only. Even an
                // exact label match cannot justify a personalized drug regimen.
                foreach (['dose', 'dosage', 'frequency', 'duration', 'route', 'how_to_take', 'max_daily_dose'] as $field) {
                    if (isset($drug[$field]) && trim((string) $drug[$field]) !== '') {
                        $withheld++;
                    }
                    unset($drug[$field]);
                }
            }
            unset($drug);
            $conclusion['drugs'] = array_values(array_filter($conclusion['drugs']));
        }

        $cleaned = $this->clean($conclusion, '', $withheld, $role);
        return [$cleaned, $withheld];
    }

    private function clean(array $node, string $parent, int &$withheld, string $role): array
    {
        $list = array_is_list($node);
        foreach ($node as $key => $value) {
            $field = is_string($key) ? $key : $parent;
            if (in_array($field, ['triage', 'evidence', 'quality', 'disclaimer', 'mode', 'name', 'generic', 'drug_a', 'drug_b', 'drug_class', 'icd10', 'likelihood', 'severity'], true)) {
                continue;
            }
            if (is_array($value)) {
                $node[$key] = $this->clean($value, $field, $withheld, $role);
            } elseif (is_string($value)) {
                $protected = in_array($field, self::WARNING_FIELDS, true) || ($role === 'doctor' && $field === 'contraindications');
                $advice = in_array($field, self::ADVICE_FIELDS, true);
                $before = $withheld;
                $parts = preg_split('~(?<=[.!?])\s+|(?<=[。！？])\s*|[;；\n]+~u', trim($value), -1, PREG_SPLIT_NO_EMPTY);
                $kept = [];
                foreach ($parts ?: [] as $part) {
                    $part = trim($part);
                    if ($part === '') {
                        continue;
                    }
                    $dose = preg_match(self::DOSE, $part) === 1;
                    $medicine = preg_match(self::MEDICINE, $part) === 1;
                    $action = preg_match(self::ACTION, $part) === 1;
                    $imperative = preg_match(self::IMPERATIVE, $part) === 1;
                    // Preserve original escalation statements. Their thresholds
                    // and warning signs must not be dropped to reduce a score.
                    // If mixed with an actionable regimen, preserve an explicit
                    // distinct escalation clause instead of the dosing action.
                    if ($protected && ($field === 'contraindications' || preg_match(self::ESCALATION, $part))) {
                        if (($dose || $medicine) && ($imperative || $action) && $this->canSeparateWarning($part, $warning)) {
                            $kept[] = $warning;
                            $withheld++;
                        } else {
                            $kept[] = $part;
                        }
                        continue;
                    }
                    $medAdvice = ($dose && !$protected) || ($medicine && ($action || ($role === 'patient' && $advice && $field !== 'what_to_ask_doctor'))) || ($advice && $imperative);
                    if ($medAdvice) {
                        $withheld++;
                        continue;
                    }
                    $kept[] = $part;
                }
                if ($withheld === $before) {
                    continue; // Preserve untouched prose, punctuation and warnings exactly.
                }
                if ($kept) {
                    $node[$key] = implode(' ', $kept);
                } elseif ($value !== '') {
                    unset($node[$key]);
                }
            }
        }
        return $list ? array_values($node) : $node;
    }

    /** Separate only a distinct escalation clause, not numbers in reported warning signs. */
    private function canSeparateWarning(string $part, ?string &$warning): bool
    {
        $warning = null;
        $clauses = preg_split('~(?:,\s*|\s+\b(?:and|then|but|dan|lalu|tetapi|y|puis|und|e)\b\s+|[，、])~iu', $part, -1, PREG_SPLIT_NO_EMPTY);
        if (count($clauses ?: []) < 2) {
            return false;
        }
        $escalations = array_filter($clauses, fn ($clause) => preg_match(self::ESCALATION, $clause) && !preg_match(self::DOSE, $clause));
        if (!$escalations || !preg_match(self::DOSE, (string) ($clauses[0] ?? '')) || !preg_match(self::IMPERATIVE, (string) ($clauses[0] ?? ''))) {
            return false;
        }
        $warning = implode(', ', $escalations);
        return true;
    }
}
