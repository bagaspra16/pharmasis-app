<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Deprecated.
 *
 * Previously decrypted hardcoded API keys and rewrote .env at runtime.
 * Hardcoded credentials and runtime .env mutation have been removed for
 * security. Manage all secrets exclusively through server environment
 * variables or a dedicated secret manager.
 */
class EnvSyncService
{
    public const SYNC_VERSION = 'deprecated_removed';

    public static function checkAndSync(): void
    {
        // Intentionally a no-op: secrets must never be stored in source code
        // or written to .env during application boot.
    }

    public static function sync(bool $force = false): array
    {
        Log::warning('EnvSyncService::sync() was called but is disabled for security reasons.');

        return [
            'success'         => false,
            'modified'        => false,
            'updated_keys'    => [],
            'version'         => self::SYNC_VERSION,
            'message'         => 'Runtime environment sync is disabled. Manage secrets via server environment variables.',
        ];
    }
}
