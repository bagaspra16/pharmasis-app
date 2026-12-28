<?php

namespace App\Models\Billing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentOrder extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_REFUND_PENDING = 'refund_pending';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_CHARGEBACK = 'chargeback';

    protected $table = 'billing.payment_orders';

    protected $guarded = ['id'];

    protected $hidden = ['checkout_url'];

    protected $casts = [
        'amount_minor' => 'integer',
        'is_sandbox' => 'boolean',
        'is_synthetic' => 'boolean',
        'expires_at' => 'datetime',
        'settled_at' => 'datetime',
        'activated_at' => 'datetime',
        'last_status_checked_at' => 'datetime',
        'checkout_url' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::creating(function (PaymentOrder $order): void {
            if (empty($order->public_id)) {
                $order->public_id = (string) Str::uuid();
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
}
