<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OutboxEvent extends Model
{
    public $timestamps = false;

    protected $table = 'billing.outbox_events';

    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'available_at' => 'datetime',
        'sent_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (OutboxEvent $event): void {
            if (empty($event->public_id)) {
                $event->public_id = (string) Str::uuid();
            }
            if ($event->available_at === null) {
                $event->available_at = now();
            }
            if ($event->created_at === null) {
                $event->created_at = now();
            }
        });
    }
}
