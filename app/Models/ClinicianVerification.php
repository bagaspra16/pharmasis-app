<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ClinicianVerification extends Model
{
    public $timestamps = false;

    protected $table = 'identity.clinician_verifications';

    protected $fillable = [
        'public_id',
        'clinician_profile_id',
        'previous_status',
        'new_status',
        'verification_source',
        'source_issuer',
        'evidence_ref',
        'credential_scope',
        'checked_at',
        'expires_at',
        'review_due_at',
        'primary_source_confirmed',
        'reviewer_user_id',
        'decision_reason',
        'is_synthetic',
        'created_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'expires_at' => 'date',
        'review_due_at' => 'date',
        'primary_source_confirmed' => 'boolean',
        'is_synthetic' => 'boolean',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ClinicianVerification $record): void {
            if (empty($record->public_id)) {
                $record->public_id = (string) Str::uuid();
            }
            if (empty($record->created_at)) {
                $record->created_at = now();
            }
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ClinicianProfile::class, 'clinician_profile_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }
}
