<?php

namespace App\Services;

/**
 * Single source of truth for Pharmasis 11-locale UI translations on the server.
 * Parses the canonical JS dictionaries directly from resources/views/partials/i18n-script.blade.php
 * and merges resources/intake-ui-localized.json + resources/report-ui-localized.json
 * identically to the client-side PharmasisI18n engine. No duplicated translation files.
 */
class UiTranslationService
{
    /** @var array<string, array<string, string>>|null */
    private static ?array $cached = null;

    private static string $cachedSignature = '';

    /**
     * @return array<string, array<string, string>>
     */
    public function all(): array
    {
        $i18nPath = resource_path('views/partials/i18n-script.blade.php');
        $intakePath = resource_path('intake-ui-localized.json');
        $reportPath = resource_path('report-ui-localized.json');

        $signature = implode('|', [
            is_file($i18nPath) ? (string) filemtime($i18nPath) : '0',
            is_file($intakePath) ? (string) filemtime($intakePath) : '0',
            is_file($reportPath) ? (string) filemtime($reportPath) : '0',
        ]);

        if (self::$cached !== null && self::$cachedSignature === $signature) {
            return self::$cached;
        }

        $translations = [];
        $source = is_file($i18nPath) ? (string) file_get_contents($i18nPath) : '';

        if ($source !== '') {
            $mainBlock = $this->extractJsObjectLiteral($source, 'const PHARMASIS_TRANSLATIONS = ');
            if ($mainBlock !== null) {
                $translations = $this->parseJsObject($mainBlock);
            }

            if (preg_match('/const\s+footerTranslations\s*=\s*(\{.*?\});/s', $source, $match)) {
                $footer = json_decode($match[1], true);
                if (is_array($footer)) {
                    foreach ($footer as $lang => $labels) {
                        if (is_array($labels)) {
                            $translations[$lang] = array_merge($translations[$lang] ?? [], $labels);
                        }
                    }
                }
            }

            $contactBlock = $this->extractJsObjectLiteral($source, 'const footerContactTranslations = ');
            if ($contactBlock !== null) {
                $contacts = $this->parseJsObject($contactBlock);
                foreach ($contacts as $lang => $label) {
                    if (is_string($label)) {
                        $translations[$lang]['footer_contact'] = $label;
                    }
                }
            }
        }

        foreach ([$intakePath, $reportPath] as $jsonPath) {
            if (! is_file($jsonPath)) {
                continue;
            }
            $data = json_decode((string) file_get_contents($jsonPath), true);
            if (! is_array($data)) {
                continue;
            }
            foreach ($data as $lang => $labels) {
                if (is_array($labels)) {
                    $translations[$lang] = array_merge($translations[$lang] ?? [], $labels);
                }
            }
        }

        self::$cached = $translations;
        self::$cachedSignature = $signature;

        return $translations;
    }

    /**
     * @return array<string, string>
     */
    public function forLocale(string $locale): array
    {
        $all = $this->all();
        $en = $all['en'] ?? [];
        if ($locale === 'en' || ! isset($all[$locale])) {
            return $en;
        }

        return array_merge($en, $all[$locale]);
    }

    public function get(string $key, ?string $locale = null, ?string $fallback = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $dict = $this->forLocale($locale);
        $value = $dict[$key] ?? null;

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return $fallback ?? $key;
    }

    /** Page-specific dictionaries already used by the client. */
    public function pageForLocale(string $page, string $locale): array
    {
        if ($page === 'facilities') {
            $all = trans('facilities', [], $locale);

            return is_array($all) && is_array($all['ui'] ?? null) ? $all['ui'] : [];
        }

        $sources = [
            'catalog' => ['views/drugs/index.blade.php', 'const strings = '],
            'interactions' => ['views/interactions/index.blade.php', 'const interactionUi = '],
        ];
        if (! isset($sources[$page])) {
            return [];
        }
        [$path, $marker] = $sources[$page];
        $source = (string) file_get_contents(resource_path($path));
        $literal = $this->extractJsObjectLiteral($source, $marker);
        $all = $literal !== null ? json_decode($literal, true) : null;
        if (! is_array($all)) {
            return [];
        }

        return array_merge($all['en'] ?? [], $all[$locale] ?? []);
    }

    private function extractJsObjectLiteral(string $source, string $marker): ?string
    {
        $start = strpos($source, $marker);
        if ($start === false) {
            return null;
        }

        $braceStart = strpos($source, '{', $start + strlen($marker));
        if ($braceStart === false) {
            return null;
        }

        $len = strlen($source);
        $depth = 0;
        $inString = null;
        $escaped = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = $braceStart; $i < $len; $i++) {
            $ch = $source[$i];
            $next = $i + 1 < $len ? $source[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }
                continue;
            }
            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }
            if ($inString !== null) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === $inString) {
                    $inString = null;
                }
                continue;
            }

            if ($ch === '/' && $next === '/') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
            if ($ch === "'" || $ch === '"') {
                $inString = $ch;
                continue;
            }
            if ($ch === '{') {
                $depth++;
            } elseif ($ch === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($source, $braceStart, $i - $braceStart + 1);
                }
            }
        }

        return null;
    }

    /**
     * Minimal safe parser for JS object literals containing string values and nested objects.
     * Supports single/double quoted strings, escapes, comments, unquoted keys, and trailing commas.
     *
     * @return array<string, mixed>
     */
    private function parseJsObject(string $js): array
    {
        $pos = 0;
        $len = strlen($js);

        $value = $this->readValue($js, $pos, $len);

        return is_array($value) ? $value : [];
    }

    private function skipWhitespaceAndComments(string $s, int &$pos, int $len): void
    {
        while ($pos < $len) {
            $ch = $s[$pos];
            if ($ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r") {
                $pos++;
                continue;
            }
            if ($ch === '/' && $pos + 1 < $len) {
                if ($s[$pos + 1] === '/') {
                    $pos += 2;
                    while ($pos < $len && $s[$pos] !== "\n") {
                        $pos++;
                    }
                    continue;
                }
                if ($s[$pos + 1] === '*') {
                    $pos += 2;
                    while ($pos + 1 < $len && ! ($s[$pos] === '*' && $s[$pos + 1] === '/')) {
                        $pos++;
                    }
                    $pos += 2;
                    continue;
                }
            }
            break;
        }
    }

    private function readString(string $s, int &$pos, int $len): string
    {
        $quote = $s[$pos++];
        $out = '';

        while ($pos < $len) {
            $ch = $s[$pos++];
            if ($ch === '\\' && $pos < $len) {
                $esc = $s[$pos++];
                $out .= match ($esc) {
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    '\\' => '\\',
                    "'" => "'",
                    '"' => '"',
                    'u' => $this->readUnicodeEscape($s, $pos, $len),
                    default => $esc,
                };
                continue;
            }
            if ($ch === $quote) {
                break;
            }
            $out .= $ch;
        }

        return $out;
    }

    private function readUnicodeEscape(string $s, int &$pos, int $len): string
    {
        if ($pos + 4 <= $len) {
            $hex = substr($s, $pos, 4);
            if (ctype_xdigit($hex)) {
                $pos += 4;
                $decoded = json_decode('"\\u' . $hex . '"');

                return is_string($decoded) ? $decoded : '';
            }
        }

        return '';
    }

    private function readValue(string $s, int &$pos, int $len): mixed
    {
        $this->skipWhitespaceAndComments($s, $pos, $len);
        if ($pos >= $len) {
            return null;
        }

        $ch = $s[$pos];
        if ($ch === '{') {
            $pos++;
            $obj = [];
            while ($pos < $len) {
                $this->skipWhitespaceAndComments($s, $pos, $len);
                if ($pos < $len && $s[$pos] === '}') {
                    $pos++;
                    break;
                }

                // Read key
                if ($pos < $len && ($s[$pos] === "'" || $s[$pos] === '"')) {
                    $key = $this->readString($s, $pos, $len);
                } else {
                    $keyStart = $pos;
                    while ($pos < $len && preg_match('/[A-Za-z0-9_$-]/', $s[$pos])) {
                        $pos++;
                    }
                    $key = substr($s, $keyStart, $pos - $keyStart);
                }

                $this->skipWhitespaceAndComments($s, $pos, $len);
                if ($pos < $len && $s[$pos] === ':') {
                    $pos++;
                }

                $val = $this->readValue($s, $pos, $len);
                if ($key !== '') {
                    $obj[$key] = $val;
                }

                $this->skipWhitespaceAndComments($s, $pos, $len);
                if ($pos < $len && $s[$pos] === ',') {
                    $pos++;
                }
            }

            return $obj;
        }

        if ($ch === "'" || $ch === '"') {
            return $this->readString($s, $pos, $len);
        }

        // Skip unrecognized literal token cleanly (should not occur in string dictionaries)
        $start = $pos;
        while ($pos < $len && $s[$pos] !== ',' && $s[$pos] !== '}') {
            $pos++;
        }

        return trim(substr($s, $start, $pos - $start));
    }
}
