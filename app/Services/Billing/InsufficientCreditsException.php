<?php

namespace App\Services\Billing;

use RuntimeException;

class InsufficientCreditsException extends RuntimeException
{
    public function __construct(
        public readonly string $featureKey,
        public readonly int $requiredUnits,
        public readonly int $availableUnits,
        string $message = 'Insufficient usage credits for this feature.',
    ) {
        parent::__construct($message);
    }
}
