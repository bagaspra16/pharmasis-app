<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    public $timestamps = false;

    protected $table = 'billing.webhook_events';

    protected $guarded = ['id'];

    protected $casts = [
        'signature_valid' => 'boolean',
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
    ];
}
