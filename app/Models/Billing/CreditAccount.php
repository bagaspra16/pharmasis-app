<?php

namespace App\Models\Billing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditAccount extends Model
{
    protected $table = 'billing.credit_accounts';

    protected $guarded = ['id'];

    protected $casts = [
        'available_units' => 'integer',
        'reserved_units' => 'integer',
        'lifetime_granted_units' => 'integer',
        'lifetime_consumed_units' => 'integer',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'last_reconciled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CreditLedgerEntry::class, 'credit_account_id');
    }
}
