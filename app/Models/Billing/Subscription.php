<?php

namespace App\Models\Billing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Subscription extends Model
{
    public const STATUS_FREE = 'free';
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_EXPIRED = 'expired';

    public const CURRENT_STATUSES = [
        self::STATUS_FREE,
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_PAUSED,
    ];

    protected $table = 'billing.subscriptions';

    /**
     * Subscription authority stays strictly in domain services.
     */
    protected $guarded = ['id'];

    protected $casts = [
        'is_synthetic' => 'boolean',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'trial_ends_at' => 'datetime',
        'canceled_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Subscription $sub): void {
            if (empty($sub->public_id)) {
                $sub->public_id = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function isPaidActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->plan !== null
            && ! $this->plan->is_internal
            && $this->plan->code !== 'free'
            && ($this->current_period_end === null || $this->current_period_end->isFuture());
    }
}
