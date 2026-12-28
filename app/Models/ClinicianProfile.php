<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClinicianProfile extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_NEEDS_INFO = 'needs_information';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_REVOKED = 'revoked';

    public const ALL_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_NEEDS_INFO,
        self::STATUS_VERIFIED,
        self::STATUS_REJECTED,
        self::STATUS_EXPIRED,
        self::STATUS_SUSPENDED,
        self::STATUS_REVOKED,
    ];

    protected $table = 'identity.clinician_profiles';

    /**
     * Verification status and reviewer metadata are excluded from mass assignment
     * and must only be transitioned through ClinicianVerificationService.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'legal_name',
        'profession',
        'specialization',
        'jurisdiction',
        'str_number',
        'str_reference',
        'str_is_lifetime',
        'str_expires_at',
        'sip_number',
        'sip_reference',
        'sip_practice_location',
        'sip_scope',
        'sip_expires_at',
        'institution_name',
        'institution_confirmation_ref',
        'is_synthetic',
    ];

    protected $casts = [
        'str_is_lifetime' => 'boolean',
        'str_expires_at' => 'date',
        'sip_expires_at' => 'date',
        'review_due_at' => 'date',
        'last_verified_at' => 'datetime',
        'is_synthetic' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ClinicianProfile $profile): void {
            if (empty($profile->public_id)) {
                $profile->public_id = (string) Str::uuid();
            }
            if (empty($profile->verification_status)) {
                $profile->verification_status = self::STATUS_DRAFT;
            }
            if (empty($profile->jurisdiction)) {
                $profile->jurisdiction = (string) config('pharmasis_identity.default_jurisdiction', 'ID');
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(ClinicianVerification::class, 'clinician_profile_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function isCurrentlyVerified(): bool
    {
        // Synthetic credentials are strictly local/test fixtures, never valid in production.
        if ($this->is_synthetic && !app()->environment(['local','testing'])) {
            return false;
        }
        if ($this->verification_status !== self::STATUS_VERIFIED) {
            return false;
        }

        if ($this->sip_expires_at !== null && $this->sip_expires_at->isPast()) {
            return false;
        }

        if (! $this->str_is_lifetime && $this->str_expires_at !== null && $this->str_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function isJurisdictionEnabled(): bool
    {
        $cfg = config("pharmasis_identity.jurisdictions.{$this->jurisdiction}");

        return is_array($cfg) && ($cfg['enabled'] ?? false) === true;
    }
}
