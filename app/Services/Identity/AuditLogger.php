<?php

namespace App\Services\Identity;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    /**
     * Keys that must never be persisted in ops.audit_events metadata.
     */
    private const FORBIDDEN_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'id_token',
        'secret',
        'client_secret',
        'authorization',
        'cookie',
        'symptoms',
        'prompt',
        'response',
        'clinical_text',
    ];

    public function record(
        string $eventType,
        ?User $actor = null,
        ?User $target = null,
        string $outcome = 'allowed',
        ?string $entityType = null,
        ?string $entityId = null,
        array $metadata = [],
    ): ?AuditEvent {
        $safeOutcome = in_array($outcome, ['allowed', 'denied', 'failed', 'info'], true)
            ? $outcome
            : 'info';

        $cleanMetadata = $this->sanitizeMetadata($metadata);

        try {
            return DB::transaction(fn () => AuditEvent::query()->create([
                'actor_user_id' => $actor?->id,
                'target_user_id' => $target?->id,
                'event_type' => substr($eventType, 0, 80),
                'entity_type' => $entityType !== null ? substr($entityType, 0, 80) : null,
                'entity_id' => $entityId !== null ? substr($entityId, 0, 100) : null,
                'outcome' => $safeOutcome,
                'metadata' => empty($cleanMetadata) ? null : $cleanMetadata,
                'created_at' => now(),
            ]));
        } catch (\Throwable $e) {
            Log::warning('AuditLogger failed to persist event', [
                'event_type' => $eventType,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function sanitizeMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::FORBIDDEN_KEYS, true)) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $this->sanitizeMetadata($value);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
