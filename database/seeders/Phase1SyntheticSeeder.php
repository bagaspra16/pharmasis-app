<?php

namespace Database\Seeders;

use App\Models\ClinicianProfile;
use App\Models\ClinicianVerification;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Synthetic-only Phase 1 fixtures for local/testing environments.
 * Never run in production. Never creates a real clinician or super admin with hardcoded credentials.
 */
class Phase1SyntheticSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Phase1SyntheticSeeder may only run in local or testing environments.');
        }

        $patient = User::query()->firstOrNew(['email' => 'patient.synthetic@example.test']);
        if (! $patient->exists) {
            $patient->public_id = (string) Str::uuid();
            $patient->name = 'Synthetic Patient';
            $patient->password = Hash::make(Str::random(32));
            $patient->email_verified_at = now();
            $patient->preferred_locale = 'id';
            $patient->onboarding_intent = 'patient';
            $patient->onboarding_completed_at = now();
            $patient->role = User::ROLE_PATIENT;
            $patient->account_status = User::STATUS_ACTIVE;
            $patient->save();
        }

        $pendingUser = User::query()->firstOrNew(['email' => 'clinician.pending.synthetic@example.test']);
        if (! $pendingUser->exists) {
            $pendingUser->public_id = (string) Str::uuid();
            $pendingUser->name = 'Synthetic Pending Clinician';
            $pendingUser->password = Hash::make(Str::random(32));
            $pendingUser->email_verified_at = now();
            $pendingUser->preferred_locale = 'id';
            $pendingUser->onboarding_intent = 'clinician';
            $pendingUser->onboarding_completed_at = now();
            // Pending applicant strictly remains at patient role until human verification.
            $pendingUser->role = User::ROLE_PATIENT;
            $pendingUser->account_status = User::STATUS_ACTIVE;
            $pendingUser->save();
        }

        $pendingProfile = ClinicianProfile::query()->firstOrNew(['user_id' => $pendingUser->id]);
        if (! $pendingProfile->exists) {
            $pendingProfile->public_id = (string) Str::uuid();
            $pendingProfile->legal_name = 'Dr. Synthetic Pending (MOCK)';
            $pendingProfile->profession = 'doctor';
            $pendingProfile->specialization = 'General Practice';
            $pendingProfile->jurisdiction = 'ID';
            $pendingProfile->str_number = 'MOCK-STR-0001';
            $pendingProfile->str_reference = 'private://synthetic/str-0001';
            $pendingProfile->str_is_lifetime = true;
            $pendingProfile->sip_number = 'MOCK-SIP-0001';
            $pendingProfile->sip_reference = 'private://synthetic/sip-0001';
            $pendingProfile->sip_practice_location = 'Synthetic Clinic Jakarta (MOCK)';
            $pendingProfile->sip_scope = 'General outpatient consultation (MOCK)';
            $pendingProfile->sip_expires_at = now()->addYears(3)->toDateString();
            $pendingProfile->verification_status = ClinicianProfile::STATUS_PENDING;
            $pendingProfile->is_synthetic = true;
            $pendingProfile->status_reason = 'Awaiting human primary-source review (synthetic fixture).';
            $pendingProfile->save();

            ClinicianVerification::query()->create([
                'clinician_profile_id' => $pendingProfile->id,
                'previous_status' => ClinicianProfile::STATUS_DRAFT,
                'new_status' => ClinicianProfile::STATUS_PENDING,
                'verification_source' => 'applicant_submission',
                'source_issuer' => null,
                'evidence_ref' => 'private://synthetic/str-0001',
                'credential_scope' => 'General outpatient consultation (MOCK)',
                'primary_source_confirmed' => false,
                'decision_reason' => 'Synthetic fixture submitted for queue preview.',
                'is_synthetic' => true,
            ]);
        }

        $verifiedUser = User::query()->firstOrNew(['email' => 'clinician.verified.synthetic@example.test']);
        if (! $verifiedUser->exists) {
            $verifiedUser->public_id = (string) Str::uuid();
            $verifiedUser->name = 'Synthetic Verified Clinician';
            $verifiedUser->password = Hash::make(Str::random(32));
            $verifiedUser->email_verified_at = now();
            $verifiedUser->preferred_locale = 'id';
            $verifiedUser->onboarding_intent = 'clinician';
            $verifiedUser->onboarding_completed_at = now();
            $verifiedUser->role = User::ROLE_CLINICIAN;
            $verifiedUser->account_status = User::STATUS_ACTIVE;
            $verifiedUser->save();
        }

        $verifiedProfile = ClinicianProfile::query()->firstOrNew(['user_id' => $verifiedUser->id]);
        if (! $verifiedProfile->exists) {
            $verifiedProfile->public_id = (string) Str::uuid();
            $verifiedProfile->legal_name = 'Dr. Synthetic Verified (MOCK)';
            $verifiedProfile->profession = 'doctor';
            $verifiedProfile->specialization = 'Internal Medicine';
            $verifiedProfile->jurisdiction = 'ID';
            $verifiedProfile->str_number = 'MOCK-STR-0002';
            $verifiedProfile->str_reference = 'private://synthetic/str-0002';
            $verifiedProfile->str_is_lifetime = true;
            $verifiedProfile->sip_number = 'MOCK-SIP-0002';
            $verifiedProfile->sip_reference = 'private://synthetic/sip-0002';
            $verifiedProfile->sip_practice_location = 'Synthetic Hospital Jakarta (MOCK)';
            $verifiedProfile->sip_scope = 'Internal medicine review (MOCK)';
            $verifiedProfile->sip_expires_at = now()->addYears(2)->toDateString();
            $verifiedProfile->verification_status = ClinicianProfile::STATUS_VERIFIED;
            $verifiedProfile->review_due_at = now()->addDays(180)->toDateString();
            $verifiedProfile->last_verified_at = now();
            $verifiedProfile->is_synthetic = true;
            $verifiedProfile->status_reason = 'Mock primary-source verification fixture for Phase 1 testing only.';
            $verifiedProfile->save();

            ClinicianVerification::query()->create([
                'clinician_profile_id' => $verifiedProfile->id,
                'previous_status' => ClinicianProfile::STATUS_PENDING,
                'new_status' => ClinicianProfile::STATUS_VERIFIED,
                'verification_source' => 'mock_primary_source',
                'source_issuer' => 'Synthetic Test Harness (Not a real regulator)',
                'evidence_ref' => 'private://synthetic/mock-check-0002',
                'credential_scope' => 'Internal medicine review (MOCK)',
                'checked_at' => now(),
                'expires_at' => now()->addYears(2)->toDateString(),
                'review_due_at' => now()->addDays(180)->toDateString(),
                'primary_source_confirmed' => true,
                'decision_reason' => 'Synthetic verified fixture only; not a real clinician approval.',
                'is_synthetic' => true,
            ]);
        }
    }
}
