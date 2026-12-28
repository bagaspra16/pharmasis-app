<?php

namespace App\Services\Identity;

use App\Models\ClinicianProfile;
use App\Models\ClinicianVerification;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Enforces the human primary-source clinician verification workflow.
 *
 * Workflow:
 *   draft -> pending -> needs_information -> verified | rejected
 *   verified -> expired | suspended | revoked
 *
 * Invariants:
 *   1. Applicant submission NEVER sets verification_status = 'verified' or elevates users.role.
 *   2. Unsupported jurisdictions fail closed and remain 'pending'.
 *   3. Approving to 'verified' requires an active Super Admin, no self-approval,
 *      primary_source_confirmed = true, an allowed non-applicant source, issuer, and reason.
 *   4. Suspending, revoking, expiring, or rejecting immediately drops clinician role
 *      to 'patient' and increments users.session_version to invalidate stale sessions.
 */
class ClinicianVerificationService
{
    public function __construct(private AuditLogger $audit) {}

    public function saveApplication(User $applicant, array $data, bool $submit = false, bool $isSynthetic = false): ClinicianProfile
    {
        return DB::transaction(function () use ($applicant, $data, $submit, $isSynthetic): ClinicianProfile {
            $profile = ClinicianProfile::query()->firstOrNew(['user_id' => $applicant->id]);
            $previousStatus = $profile->exists ? $profile->verification_status : null;

            $profile->fill([
                'legal_name' => trim((string) $data['legal_name']),
                'profession' => (string) $data['profession'],
                'specialization' => isset($data['specialization']) ? trim((string) $data['specialization']) ?: null : null,
                'jurisdiction' => strtoupper(trim((string) ($data['jurisdiction'] ?? 'ID'))),
                'str_number' => isset($data['str_number']) ? trim((string) $data['str_number']) ?: null : null,
                'str_reference' => isset($data['str_reference']) ? trim((string) $data['str_reference']) ?: null : null,
                'str_is_lifetime' => (bool) ($data['str_is_lifetime'] ?? false),
                'str_expires_at' => ($data['str_is_lifetime'] ?? false) ? null : ($data['str_expires_at'] ?? null),
                'sip_number' => isset($data['sip_number']) ? trim((string) $data['sip_number']) ?: null : null,
                'sip_reference' => isset($data['sip_reference']) ? trim((string) $data['sip_reference']) ?: null : null,
                'sip_practice_location' => isset($data['sip_practice_location']) ? trim((string) $data['sip_practice_location']) ?: null : null,
                'sip_scope' => isset($data['sip_scope']) ? trim((string) $data['sip_scope']) ?: null : null,
                'sip_expires_at' => $data['sip_expires_at'] ?? null,
                'institution_name' => isset($data['institution_name']) ? trim((string) $data['institution_name']) ?: null : null,
                'institution_confirmation_ref' => isset($data['institution_confirmation_ref']) ? trim((string) $data['institution_confirmation_ref']) ?: null : null,
                'is_synthetic' => $isSynthetic || ($profile->exists && $profile->is_synthetic),
            ]);

            if ($submit) {
                if (in_array($profile->verification_status, [ClinicianProfile::STATUS_SUSPENDED, ClinicianProfile::STATUS_REVOKED], true)) {
                    throw new DomainException('Suspended or revoked clinician credentials cannot be resubmitted directly. Contact governance review.');
                }
                $profile->verification_status = ClinicianProfile::STATUS_PENDING;
                $profile->status_reason = $profile->isJurisdictionEnabled()
                    ? 'Submitted for human primary-source review.'
                    : 'Jurisdiction not yet enabled for verification. Application remains pending.';
            } elseif (! $profile->exists) {
                $profile->verification_status = ClinicianProfile::STATUS_DRAFT;
            }

            $profile->save();

            // Never elevate users.role from applicant submission.
            if ($submit) {
                ClinicianVerification::query()->create([
                    'clinician_profile_id' => $profile->id,
                    'previous_status' => $previousStatus,
                    'new_status' => ClinicianProfile::STATUS_PENDING,
                    'verification_source' => 'applicant_submission',
                    'source_issuer' => null,
                    'evidence_ref' => $profile->str_reference ?: $profile->sip_reference,
                    'credential_scope' => $profile->sip_scope,
                    'primary_source_confirmed' => false,
                    'reviewer_user_id' => null,
                    'decision_reason' => 'Applicant submitted credentials for review.',
                    'is_synthetic' => $profile->is_synthetic,
                ]);

                $this->audit->record(
                    'clinician.application_submitted',
                    $applicant,
                    $applicant,
                    'allowed',
                    'clinician_profile',
                    $profile->public_id,
                    ['jurisdiction' => $profile->jurisdiction, 'status' => $profile->verification_status, 'is_synthetic' => $profile->is_synthetic]
                );
            } else {
                $this->audit->record(
                    'clinician.application_saved',
                    $applicant,
                    $applicant,
                    'allowed',
                    'clinician_profile',
                    $profile->public_id,
                    ['jurisdiction' => $profile->jurisdiction, 'status' => $profile->verification_status]
                );
            }

            return $profile;
        });
    }

    /**
     * Record a human Super Admin decision on a clinician profile.
     *
     * @param  array{
     *   new_status: string,
     *   verification_source?: string|null,
     *   source_issuer?: string|null,
     *   evidence_ref?: string|null,
     *   credential_scope?: string|null,
     *   primary_source_confirmed?: bool,
     *   decision_reason?: string|null,
     *   expires_at?: string|null,
     *   review_due_at?: string|null,
     *   is_synthetic?: bool
     * }  $decision
     */
    public function decide(User $admin, ClinicianProfile $profile, array $decision): ClinicianProfile
    {
        if (! $admin->isSuperAdmin()) {
            $this->audit->record('clinician.decision_denied', $admin, $profile->user, 'denied', 'clinician_profile', $profile->public_id);
            throw new DomainException('Only an active Super Admin may decide clinician verification status.');
        }

        if ($admin->id === $profile->user_id) {
            $this->audit->record('clinician.self_approval_blocked', $admin, $profile->user, 'denied', 'clinician_profile', $profile->public_id);
            throw new DomainException('Self-approval of clinician credentials is strictly prohibited.');
        }

        $allowedTargets = [
            ClinicianProfile::STATUS_PENDING,
            ClinicianProfile::STATUS_NEEDS_INFO,
            ClinicianProfile::STATUS_VERIFIED,
            ClinicianProfile::STATUS_REJECTED,
            ClinicianProfile::STATUS_EXPIRED,
            ClinicianProfile::STATUS_SUSPENDED,
            ClinicianProfile::STATUS_REVOKED,
        ];

        $newStatus = (string) ($decision['new_status'] ?? '');
        if (! in_array($newStatus, $allowedTargets, true)) {
            throw new DomainException('Unsupported verification status transition.');
        }

        $reason = trim((string) ($decision['decision_reason'] ?? ''));
        if ($reason === '') {
            throw new DomainException('A decision reason is required for auditability.');
        }

        $source = trim((string) ($decision['verification_source'] ?? 'admin_governance'));
        $issuer = trim((string) ($decision['source_issuer'] ?? '')) ?: null;
        $primaryConfirmed = (bool) ($decision['primary_source_confirmed'] ?? false);
        $isSynthetic = (bool) ($decision['is_synthetic'] ?? $profile->is_synthetic);

        if ($newStatus === ClinicianProfile::STATUS_VERIFIED) {
            $this->assertCanVerify($profile, $source, $issuer, $primaryConfirmed);
        }

        return DB::transaction(function () use ($admin, $profile, $newStatus, $reason, $source, $issuer, $primaryConfirmed, $isSynthetic, $decision): ClinicianProfile {
            $previousStatus = $profile->verification_status;
            $targetUser = $profile->user()->lockForUpdate()->firstOrFail();

            $jurisdictionConfig = config("pharmasis_identity.jurisdictions.{$profile->jurisdiction}", []);
            $recheckDays = (int) ($jurisdictionConfig['recheck_interval_days'] ?? 180);

            $reviewDueAt = $decision['review_due_at'] ?? ($newStatus === ClinicianProfile::STATUS_VERIFIED
                ? now()->addDays($recheckDays)->toDateString()
                : null);

            $expiresAt = $decision['expires_at'] ?? $profile->sip_expires_at?->toDateString();

            $profile->verification_status = $newStatus;
            $profile->status_reason = $reason;
            $profile->verified_by_user_id = $admin->id;
            $profile->is_synthetic = $isSynthetic;

            if ($newStatus === ClinicianProfile::STATUS_VERIFIED) {
                $profile->last_verified_at = now();
                $profile->review_due_at = $reviewDueAt;
                $targetUser->role = User::ROLE_CLINICIAN;
                $targetUser->session_version = $targetUser->session_version + 1;
            } elseif (in_array($newStatus, [
                ClinicianProfile::STATUS_REJECTED,
                ClinicianProfile::STATUS_NEEDS_INFO,
                ClinicianProfile::STATUS_PENDING,
                ClinicianProfile::STATUS_EXPIRED,
                ClinicianProfile::STATUS_SUSPENDED,
                ClinicianProfile::STATUS_REVOKED,
            ], true)) {
                $profile->review_due_at = null;
                if ($targetUser->role === User::ROLE_CLINICIAN) {
                    $targetUser->role = User::ROLE_PATIENT;
                    $targetUser->session_version = $targetUser->session_version + 1;
                }
            }

            $profile->save();
            $targetUser->save();

            ClinicianVerification::query()->create([
                'clinician_profile_id' => $profile->id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'verification_source' => $source,
                'source_issuer' => $issuer,
                'evidence_ref' => isset($decision['evidence_ref']) ? trim((string) $decision['evidence_ref']) ?: null : null,
                'credential_scope' => isset($decision['credential_scope']) ? trim((string) $decision['credential_scope']) ?: $profile->sip_scope : $profile->sip_scope,
                'checked_at' => $newStatus === ClinicianProfile::STATUS_VERIFIED ? now() : null,
                'expires_at' => $expiresAt,
                'review_due_at' => $reviewDueAt,
                'primary_source_confirmed' => $newStatus === ClinicianProfile::STATUS_VERIFIED ? true : $primaryConfirmed,
                'reviewer_user_id' => $admin->id,
                'decision_reason' => $reason,
                'is_synthetic' => $isSynthetic,
            ]);

            $this->audit->record(
                'clinician.verification_' . $newStatus,
                $admin,
                $targetUser,
                'allowed',
                'clinician_profile',
                $profile->public_id,
                [
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                    'verification_source' => $source,
                    'jurisdiction' => $profile->jurisdiction,
                    'primary_source_confirmed' => $primaryConfirmed,
                    'is_synthetic' => $isSynthetic,
                    'reason' => $reason,
                ]
            );

            return $profile;
        });
    }

    private function assertCanVerify(ClinicianProfile $profile, string $source, ?string $issuer, bool $primaryConfirmed): void
    {
        if (! $profile->isJurisdictionEnabled()) {
            throw new DomainException("Jurisdiction {$profile->jurisdiction} is not enabled for verification yet. Keep application pending.");
        }

        if (! $primaryConfirmed) {
            throw new DomainException('Primary-source verification must be explicitly confirmed before granting clinician status.');
        }

        if ($source === '' || $source === 'applicant_submission' || $source === 'admin_governance') {
            throw new DomainException('Approval requires an authorized primary-source verification source, not applicant submission alone.');
        }

        $allowedSources = config("pharmasis_identity.jurisdictions.{$profile->jurisdiction}.primary_sources", []);
        if (! in_array($source, $allowedSources, true)) {
            throw new DomainException("Verification source '{$source}' is not authorized for jurisdiction {$profile->jurisdiction}.");
        }

        if ($source === 'mock_primary_source' && app()->environment('production')) {
            throw new DomainException('Synthetic/mock primary source verification cannot be used in production.');
        }

        if ($issuer === null) {
            throw new DomainException('Source/issuer name is required when confirming primary-source verification.');
        }

        $cfg = config("pharmasis_identity.jurisdictions.{$profile->jurisdiction}", []);
        if (($cfg['requires_str'] ?? false) && empty($profile->str_number)) {
            throw new DomainException('STR registration number is required before approving an Indonesian clinician.');
        }

        if (($cfg['requires_sip_for_practice'] ?? false) && empty($profile->sip_number)) {
            throw new DomainException('SIP practice license number is required before approving practicing clinician access.');
        }

        if ($profile->sip_expires_at !== null && $profile->sip_expires_at->isPast()) {
            throw new DomainException('Cannot approve a clinician whose SIP practice authorization is expired.');
        }

        if (! $profile->str_is_lifetime && $profile->str_expires_at !== null && $profile->str_expires_at->isPast()) {
            throw new DomainException('Cannot approve a clinician whose STR registration is expired.');
        }
    }
}
