<?php

namespace App\Services;

/**
 * Deterministic conversation-language detector for user symptom/medical text.
 *
 * Separates UI chrome language from the language of the submitted medical text
 * so bilingual users get responses in the language they actually wrote in.
 */
class LanguageDetector
{
    public const SUPPORTED = ['en', 'id', 'ja', 'es', 'zh', 'ar', 'fr', 'de', 'ko', 'pt', 'ru'];

    /**
     * Convenience wrapper to auto-detect the language of user-supplied text.
     */
    public static function detect(string $text, ?string $uiLang = null): string
    {
        return self::resolve('auto', $text, $uiLang);
    }

    /**
     * Resolve the target response language.
     *
     * @param  string      $requestedLang  Explicit language code or 'auto'
     * @param  string      $text           User-supplied text
     * @param  string|null $uiLang         Optional UI language fallback when text is neutral (e.g. a drug name)
     */
    public static function resolve(string $requestedLang, string $text, ?string $uiLang = null): string
    {
        $requestedLang = strtolower(trim($requestedLang));
        if ($requestedLang !== 'auto' && in_array($requestedLang, self::SUPPORTED, true)) {
            return $requestedLang;
        }

        $trimmed = trim($text);
        if ($trimmed !== '') {
            // 1. Unambiguous non-Latin scripts
            if (preg_match('/[\x{3040}-\x{309F}\x{30A0}-\x{30FF}]/u', $trimmed)) {
                return 'ja';
            }
            if (preg_match('/[\x{AC00}-\x{D7AF}\x{1100}-\x{11FF}]/u', $trimmed)) {
                return 'ko';
            }
            if (preg_match('/[\x{0600}-\x{06FF}]/u', $trimmed)) {
                return 'ar';
            }
            if (preg_match('/[\x{0400}-\x{04FF}]/u', $trimmed)) {
                return 'ru';
            }
            if (preg_match('/[\x{4E00}-\x{9FFF}]/u', $trimmed)) {
                return 'zh';
            }

            $padded = ' ' . preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($trimmed)) . ' ';

            $idHits = self::countHits($padded, [
                'saya', 'aku', 'kamu', 'anda', 'yang', 'dan', 'atau', 'tidak', 'nggak', 'gak',
                'dengan', 'untuk', 'dari', 'ke', 'di', 'sakit', 'demam', 'batuk', 'pilek',
                'sejak', 'nyeri', 'hari', 'minggu', 'bulan', 'terasa', 'rasanya', 'sudah', 'udah',
                'masih', 'kepala', 'perut', 'badan', 'tenggorokan', 'dada', 'mual', 'muntah',
                'diare', 'pusing', 'sesak', 'lemas', 'gatal', 'ruam', 'bengkak', 'minum',
                'obat', 'dosis', 'efek', 'dokter', 'tolong', 'bantu', 'ada', 'juga', 'kenapa',
                'apa', 'apakah', 'berapa', 'bagaimana', 'kondisi', 'gejala', 'anak', 'keluarga',
                'meriang', 'kering', 'berdahak', 'aman', 'bahaya', 'berbahaya', 'bisa',
            ]);

            $enHits = self::countHits($padded, [
                'i', 'my', 'me', 'have', 'has', 'had', 'am', 'is', 'are', 'was', 'were',
                'the', 'a', 'an', 'and', 'or', 'not', 'with', 'for', 'from', 'since',
                'pain', 'ache', 'fever', 'cough', 'headache', 'nausea', 'dizzy', 'dizziness',
                'chest', 'stomach', 'throat', 'breathing', 'shortness', 'feel', 'feeling',
                'taking', 'medicine', 'medication', 'drug', 'dose', 'dosage', 'side', 'effects',
                'what', 'why', 'how', 'when', 'can', 'could', 'should', 'days', 'weeks',
                'yesterday', 'today', 'morning', 'doctor', 'symptoms', 'rash', 'swelling',
            ]);

            // Evaluate all Latin-script languages together. Common words ('a', 'di',
            // 'doctor') cannot override stronger evidence from the actual complaint.
            $esHits = self::countHits($padded, ['tengo', 'dolor', 'duele', 'fiebre', 'desde', 'que', 'qué', 'como', 'para', 'con', 'cabeza', 'garganta', 'estómago', 'dosis', 'medicamento', 'ayer', 'me', 'siento', 'tos', 'náuseas']);
            $frHits = self::countHits($padded, ['douleur', 'douleurs', 'fièvre', 'toux', 'depuis', 'avec', 'pour', 'tête', 'gorge', 'médicament', 'quels', 'comment', 'mal', 'hier', 'nausées', 'suis', 'ressens', 'ventre']);
            $deHits = self::countHits($padded, ['ich', 'habe', 'schmerzen', 'fieber', 'husten', 'seit', 'kopfschmerzen', 'halsschmerzen', 'medikament', 'warum', 'wie', 'gestern', 'übelkeit', 'bauch', 'fühle']);
            $ptHits = self::countHits($padded, ['estou', 'tenho', 'febre', 'tosse', 'cabeça', 'garganta', 'desde', 'remédio', 'posso', 'qual', 'dor', 'ontem', 'náuseas', 'sentindo', 'sinto', 'barriga']);

            // Distinctive orthography is strong evidence, not an unconditional override.
            $esHits += preg_match('/[ñ¿¡]/u', mb_strtolower($trimmed)) ? 2 : 0;
            $frHits += preg_match("/\\bj['’]ai\\b/iu", $trimmed) ? 3 : 0;
            $deHits += preg_match('/[ßäöü]/u', mb_strtolower($trimmed)) ? 2 : 0;
            $ptHits += preg_match('/[ãõç]/u', mb_strtolower($trimmed)) ? 2 : 0;

            $scores = ['id' => $idHits, 'en' => $enHits, 'es' => $esHits, 'fr' => $frHits, 'de' => $deHits, 'pt' => $ptHits];
            arsort($scores, SORT_NUMERIC);
            $best = array_key_first($scores);
            $topScore = $scores[$best];
            if ($topScore > 0) {
                $leaders = array_keys(array_filter($scores, fn($score) => $score === $topScore));
                $fallback = strtolower(trim($uiLang ?? ''));
                if (count($leaders) > 1 && in_array($fallback, $leaders, true)) {
                    return $fallback;
                }
                // Do not infer a non-English/Indonesian language from one shared word.
                if ($topScore >= 2 || in_array($best, ['en', 'id'], true)) {
                    return $best;
                }
            }
        }

        if ($uiLang !== null) {
            $uiLang = strtolower(trim($uiLang));
            if (in_array($uiLang, self::SUPPORTED, true)) {
                return $uiLang;
            }
        }

        return 'en';
    }

    private static function countHits(string $padded, array $words): int
    {
        $hits = 0;
        foreach ($words as $word) {
            if (str_contains($padded, " {$word} ")) {
                $hits++;
            }
        }

        return $hits;
    }
}
