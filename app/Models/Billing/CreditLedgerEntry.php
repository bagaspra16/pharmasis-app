<?php

namespace App\Models\Billing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

/**
 * Append-only usage credit ledger entry.
 * Updates and deletes are blocked at the model layer to protect auditability.
 */
class CreditLedgerEntry extends Model
{
    public const TYPE_GRANT = 'grant';
    public const TYPE_PERIOD_RESET = 'period_reset';
    public const TYPE_RESERVE = 'reserve';
    public const TYPE_CONSUME = 'consume';
    public const TYPE_RELEASE = 'release';
    public const TYPE_REFUND = 'refund';
    public const TYPE_ADJUSTMENT_CREDIT = 'adjustment_credit';
    public const TYPE_ADJUSTMENT_DEBIT = 'adjustment_debit';
    public const TYPE_EXPIRY = 'expiry';

    public const STATUS_PENDING = 'pending';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_RELEASED = 'released';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REVERSED = 'reversed';

    public $timestamps = false;

    protected $table = 'billing.credit_ledger_entries';

    protected $guarded = ['id'];

    protected $casts = [
        'units' => 'integer',
        'available_delta' => 'integer',
        'reserved_delta' => 'integer',
        'balance_after_available' => 'integer',
        'balance_after_reserved' => 'integer',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (CreditLedgerEntry $entry): void {
            if (empty($entry->public_id)) {
                $entry->public_id = (string) Str::uuid();
            }
            if ($entry->created_at === null) {
                $entry->created_at = now();
            }
        });

        static::updating(function (): void {
            throw new LogicException('billing.credit_ledger_entries is append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('billing.credit_ledger_entries is append-only and cannot be deleted.');
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CreditAccount::class, 'credit_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_entry_id');
    }
}
