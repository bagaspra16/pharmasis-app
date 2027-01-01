<?php

namespace App\Services;

/** Explicit input-scope outcomes. No report or usage is delivered for these states. */
final class MedicalInputFeedback
{
    public const CLARIFICATION = 'input_clarification_required';
    public const OUT_OF_SCOPE = 'input_out_of_scope';

    /** Only reject obvious empty/filler greetings locally. Never impose a length or
     *  medical-keyword threshold: a short symptom or medicine name can be valid.
     */
    public static function obvious(string $input): ?string
    {
        $normalized = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower(strip_tags($input))));
        if ($normalized === '' || preg_match('/^\d+$/u', $normalized)) {
            return self::CLARIFICATION;
        }
        if (in_array($normalized, [
            'hi', 'hello', 'hey', 'halo', 'hai', 'hallo', 'selamat pagi', 'selamat siang',
            'selamat sore', 'selamat malam', 'good morning', 'good afternoon', 'good evening',
            'ok', 'okay', 'oke', 'iya', 'ya', 'yes', 'no', 'test', 'tes', 'testing',
            'hmm', 'hm', 'um', 'hmmm', 'help', 'bantu', 'tolong', 'tolong bantu', 'help me',
            'apa', 'gimana', 'bagaimana', 'what', 'how', 'why', 'kenapa',
            'thanks', 'thank you', 'makasih', 'terima kasih', 'apa kabar', 'how are you',
        ], true)) {
            return self::CLARIFICATION;
        }
        return null;
    }

    /** Only the two allowlisted states are accepted, never arbitrary model prose. */
    public static function code(array $data): ?string
    {
        foreach (['code', 'input_status', 'classification'] as $key) {
            $code = match ($data[$key] ?? null) {
                self::CLARIFICATION, 'needs_clarification' => self::CLARIFICATION,
                self::OUT_OF_SCOPE, 'out_of_scope' => self::OUT_OF_SCOPE,
                default => null,
            };
            if ($code !== null) return $code;
        }
        return null;
    }

    public static function payload(string $code, string $lang): array
    {
        $key = $code === self::OUT_OF_SCOPE ? 'out_of_scope' : 'clarification';
        return [
            'success' => false,
            'code' => $code,
            'classification' => $key === 'out_of_scope' ? 'out_of_scope' : 'needs_clarification',
            'resolved_lang' => $lang,
            'feedback_title' => trans('input_feedback.'.$key.'_title', [], $lang),
            'feedback_action' => trans('input_feedback.edit_action', [], $lang),
            'error' => trans('input_feedback.'.$key.'_message', [], $lang),
            'is_emergency' => false,
        ];
    }
}
