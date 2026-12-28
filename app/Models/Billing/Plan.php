<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'billing.plans';

    protected $fillable = [
        'code',
        'version',
        'name_key',
        'currency',
        'billing_interval',
        'price_minor',
        'is_preview',
        'is_purchasable',
        'is_internal',
        'is_active',
        'monthly_credit_allowance',
        'fair_use_rpm',
        'metadata',
    ];

    protected $casts = [
        'version' => 'integer',
        'price_minor' => 'integer',
        'is_preview' => 'boolean',
        'is_purchasable' => 'boolean',
        'is_internal' => 'boolean',
        'is_active' => 'boolean',
        'monthly_credit_allowance' => 'integer',
        'fair_use_rpm' => 'integer',
        'metadata' => 'array',
    ];

    public function entitlements(): HasMany
    {
        return $this->hasMany(PlanEntitlement::class, 'plan_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }
}
