<?php

namespace App\Services;

/**
 * Decode legacy catalog serialization for short public previews only.
 * Never changes stored source text or rewrites medical claims.
 */
final class MedicineReferenceDisplay
{
    public static function text(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') return null;
        $raw = trim($raw);

        // Some historical imports overescaped quotes inside HTML attributes.
        // Decode only if the complete result is a JSON list of strings.
        if (preg_match('/^\[\s*"/u', $raw)) {
            $stripped = strip_tags($raw);
            $candidates = [$raw, $stripped, str_replace(str_repeat(chr(92), 2).'"', chr(92).'"', $stripped)];
            $raw = null;
            foreach ($candidates as $candidate) {
                $decoded = json_decode($candidate, true);
                if (!is_array($decoded) || !array_is_list($decoded) || array_filter($decoded, fn($part) => !is_string($part))) continue;
                $raw = implode(' ', $decoded);
                break;
            }
            // Do not guess which malformed delimiters are clinical punctuation.
            // The source stays intact and available in the linked monograph.
            if ($raw === null) return null;
        }

        $text = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        return $text !== '' ? $text : null;
    }
}
