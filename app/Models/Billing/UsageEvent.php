<?php

namespace App\Models\Billing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UsageEvent extends Model
{
    public $timestamps = false;

    protected $table = 'billing.usage_events';

    protected $guarded = ['id'];

    protected $casts = [
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'total_tokens' => 'integer',
        'units' => 'integer',
        'estimated_cost_minor' => 'integer',
        'is_synthetic' => 'boolean',
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (UsageEvent $event): void {
            if (empty($event->public_id)) {
                $event->public_id = (string) Str::uuid();
            }
            if ($event->occurred_at === null) {
                $event->occurred_at = now();
            }
            if ($event->created_at === null) {
                $event->created_at = now();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(CreditLedgerEntry::class, 'ledger_entry_id');
    }
}
