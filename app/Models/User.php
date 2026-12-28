<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_PATIENT = 'patient';
    public const ROLE_CLINICIAN = 'clinician';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    protected $table = 'identity.users';

    /**
     * Security-sensitive fields (role, account_status, session_version,
     * suspended_*, mfa_*, last_reauth_at) are intentionally excluded from
     * mass assignment and may only be changed by trusted domain services.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'preferred_locale',
        'onboarding_intent',
        'onboarding_completed_at',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'onboarding_completed_at' => 'datetime',
        'mfa_enabled' => 'boolean',
        'mfa_confirmed_at' => 'datetime',
        'last_reauth_at' => 'datetime',
        'suspended_at' => 'datetime',
        'session_version' => 'integer',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->public_id)) {
                $user->public_id = (string) Str::uuid();
            }
            if (empty($user->role)) {
                $user->role = self::ROLE_PATIENT;
            }
            if (empty($user->account_status)) {
                $user->account_status = self::STATUS_ACTIVE;
            }
            if (empty($user->session_version)) {
                $user->session_version = 1;
            }
        });
    }

    public function clinicianProfile(): HasOne
    {
        return $this->hasOne(ClinicianProfile::class, 'user_id');
    }

    public function authIdentities(): HasMany
    {
        return $this->hasMany(AuthIdentity::class, 'user_id');
    }

    public function isActive(): bool
    {
        return $this->account_status === self::STATUS_ACTIVE && $this->suspended_at === null;
    }

    public function isPatient(): bool
    {
        return $this->role === self::ROLE_PATIENT;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isActive() && $this->role === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Clinical access requires BOTH an active clinician role AND a currently
     * verified, non-expired clinician profile. Fail closed on missing profile.
     */
    public function isVerifiedClinician(): bool
    {
        if (! $this->isActive() || $this->role !== self::ROLE_CLINICIAN) {
            return false;
        }

        $profile = $this->relationLoaded('clinicianProfile')
            ? $this->clinicianProfile
            : $this->clinicianProfile()->first();

        return $profile !== null && $profile->isCurrentlyVerified();
    }

    public function canViewClinicianReports(): bool
    {
        return $this->isSuperAdmin() || $this->isVerifiedClinician();
    }

    public function hasRecentReauth(): bool
    {
        if ($this->last_reauth_at === null) {
            return false;
        }

        $window = (int) config('pharmasis_identity.reauth_window_seconds', 900);

        return $this->last_reauth_at->diffInSeconds(now()) <= $window && $this->last_reauth_at->lte(now());
    }

    public function hasLinkedProvider(string $provider): bool
    {
        if ($this->relationLoaded('authIdentities')) {
            return $this->authIdentities->contains('provider', $provider);
        }

        return $this->authIdentities()->where('provider', $provider)->exists();
    }
}
