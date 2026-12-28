<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanEntitlement extends Model
{
    protected $table = 'billing.plan_entitlements';

    protected $fillable = [
        'plan_id',
        'feature_key',
        'is_enabled',
        'credit_cost',
        'is_essential_free',
        'period_limit',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'credit_cost' => 'integer',
        'is_essential_free' => 'boolean',
        'period_limit' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
