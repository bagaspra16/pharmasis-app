<?php

namespace App\Services;

use App\Support\RequestBudget;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqService
{
    private array $apiKeys;
    private string $apiBase = 'https://api.groq.com/openai/v1';
    private int $currentKeyIndex = 0;

    public function __construct()
    {
        // Load API keys from config cache (never call env() directly at runtime).
        $keys = array_filter([
            config('services.groq.key', ''),
            config('services.groq.key_2', ''),
            config('services.groq.key_3', ''),
            config('services.groq.key_4', ''),
            config('services.groq.key_5', ''),
        ]);

        $this->apiKeys = array_values($keys);

        if (empty($this->apiKeys)) {
            $this->apiKeys = [''];
        }
    }

    /**
     * Get the next API key (round-robin rotation)
     */
    private function getNextKey(): string
    {
        $key = $this->apiKeys[$this->currentKeyIndex % count($this->apiKeys)];
        $this->currentKeyIndex++;
        return $key;
    }

    /**
     * Standard chat completion (non-streaming)
     */
    public function chat(string $model, array $messages, array $options = []): ?string
    {
        return $this->chatWithUsage($model, $messages, $options)['content'];
    }

    public function chatWithUsage(string $model, array $messages, array $options = []): array
    {
        $key = $this->getNextKey();

        if (empty($key)) {
            throw new \RuntimeException('GROQ_API_KEY is not configured.');
        }

        $payload = array_merge([
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => 0.5,
            'max_tokens'  => 2048,
        ], $options);

        $timeout = RequestBudget::clamp(18, 2);
        if ($timeout === 0) {
            throw new \RuntimeException('Request time budget exhausted before calling AI service.');
        }

        $connectTimeout = RequestBudget::connectTimeout(4);

        $response = Http::connectTimeout($connectTimeout)
            ->timeout($timeout)
            ->withToken($key)
            ->post("{$this->apiBase}/chat/completions", $payload);

        if ($response->failed()) {
            // If rate limited, try each remaining key once only while time budget allows
            for ($try = 1; $try < count($this->apiKeys) && $response->status() === 429; $try++) {
                $retryTimeout = RequestBudget::clamp(12, 2);
                if ($retryTimeout < 3) {
                    Log::warning('GroqService stopping key rotation: insufficient time budget', ['model' => $model]);
                    break;
                }
                Log::warning("GroqService rate limited on key, trying next key", ['model' => $model]);
                $response = Http::connectTimeout(RequestBudget::connectTimeout(3))
                    ->timeout($retryTimeout)
                    ->withToken($this->getNextKey())
                    ->post("{$this->apiBase}/chat/completions", $payload);
            }

            if ($response->failed()) {
                Log::error('GroqService chat error', [
                    'status' => $response->status(),
                    'model'  => $model,
                ]);
                throw new \RuntimeException("Groq API error (HTTP {$response->status()}).");
            }
        }

        $usage = $response->json('usage');
        app(\App\Services\Billing\UsageMeter::class)->record($model,$usage);
        return [
            'content' => $response->json('choices.0.message.content'),
            'usage' => is_array($usage) ? array_intersect_key($usage, array_flip(['prompt_tokens','completion_tokens','total_tokens'])) : null,
        ];
    }

    /**
     * Transcribe audio via Whisper (multipart upload)
     */
    public function transcribe(string $audioPath, string $mimeType = 'audio/webm'): ?string
    {
        $key = $this->getNextKey();

        if (empty($key)) {
            throw new \RuntimeException('GROQ_API_KEY is not configured.');
        }

        // Groq Whisper needs a recognizable file extension
        $extension = match ($mimeType) {
            'audio/webm'  => 'webm',
            'audio/ogg'   => 'ogg',
            'audio/mp4'   => 'mp4',
            'audio/mpeg'  => 'mp3',
            'audio/wav'   => 'wav',
            'audio/x-m4a' => 'm4a',
            'audio/m4a'   => 'm4a',
            default       => 'webm',
        };

        $fileName = "recording.{$extension}";

        $timeout = RequestBudget::clamp(20, 2);
        if ($timeout === 0) {
            throw new \RuntimeException('Request time budget exhausted before calling transcription service.');
        }

        $response = Http::connectTimeout(RequestBudget::connectTimeout(4))
            ->timeout($timeout)
            ->withToken($key)
            ->attach('file', file_get_contents($audioPath), $fileName)
            ->post("{$this->apiBase}/audio/transcriptions", [
                'model'           => 'whisper-large-v3-turbo',
                'response_format' => 'json',
                // task=transcribe preserves the original language — never translates to English
                // (default is already transcribe, but explicit is safer)
            ]);

        if ($response->failed()) {
            Log::error('GroqService transcribe error', [
                'status' => $response->status(),
            ]);
            throw new \RuntimeException("Groq Whisper error (HTTP {$response->status()}).");
        }

        return $response->json('text');
    }
}
