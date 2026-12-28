<?php

namespace App\Services\Billing;

use App\Models\Billing\CreditLedgerEntry;

final class CreditReservation
{
    public function __construct(
        public readonly int $ledgerEntryId,
        public readonly string $publicId,
        public readonly int $userId,
        public readonly string $featureKey,
        public readonly string $operationKey,
        public readonly int $units,
        public readonly bool $replayed = false,
        public readonly string $state = CreditLedgerEntry::STATUS_PENDING,
    ) {}
}
