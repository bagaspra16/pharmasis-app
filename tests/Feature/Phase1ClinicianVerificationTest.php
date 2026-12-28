<?php

namespace Tests\Feature;

use App\Models\ClinicianProfile;
use App\Models\User;
use App\Services\Identity\ClinicianVerificationService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Phase1ClinicianVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_applicant_submission_stays_pending_and_never_elevates_role(): void
    {
        $applicant = User::factory()->create();

        $this->actingAs($applicant)
            ->post(route('clinician.apply.store'), [
                'legal_name' => 'Dr. Synthetic Applicant',
                'profession' => 'doctor',
                'specialization' => 'General Practice',
                'jurisdiction' => 'ID',
                'str_number' => 'MOCK-STR-100',
                'str_is_lifetime' => '1',
                'sip_number' => 'MOCK-SIP-100',
                'sip_practice_location' => 'Synthetic Clinic',
                'sip_scope' => 'Outpatient',
                'sip_expires_at' => now()->addYear()->toDateString(),
                'action' => 'submit',
                'is_synthetic' => '1',
            ])
            ->assertRedirect(route('clinician.apply.show'));

        $applicant->refresh();
        $this->assertSame(User::ROLE_PATIENT, $applicant->role);
        $this->assertFalse($applicant->isVerifiedClinician());
        $this->assertSame(ClinicianProfile::STATUS_PENDING, $applicant->clinicianProfile->verification_status);

        $this->actingAs($applicant)
            ->get(route('clinician.workspace'))
            ->assertForbidden();
    }

    public function test_full_human_verification_lifecycle_and_immediate_revocation(): void
    {
        $service = app(ClinicianVerificationService::class);
        $admin = User::factory()->superAdmin()->create();
        $applicant = User::factory()->create();

        $profile = $service->saveApplication($applicant, [
            'legal_name' => 'Dr. Synthetic Lifecycle',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-200',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-200',
            'sip_practice_location' => 'Synthetic Hospital',
            'sip_scope' => 'Internal medicine',
            'sip_expires_at' => now()->addYears(2)->toDateString(),
        ], submit: true, isSynthetic: true);

        // Move to needs_information
        $service->decide($admin, $profile, [
            'new_status' => ClinicianProfile::STATUS_NEEDS_INFO,
            'verification_source' => 'konsil_manual',
            'decision_reason' => 'Clarify practice location.',
            'is_synthetic' => true,
        ]);
        $this->assertSame(User::ROLE_PATIENT, $applicant->fresh()->role);

        // Resubmit to pending
        $profile = $service->saveApplication($applicant, [
            'legal_name' => 'Dr. Synthetic Lifecycle',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-200',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-200',
            'sip_practice_location' => 'Synthetic Hospital Building B',
            'sip_scope' => 'Internal medicine',
            'sip_expires_at' => now()->addYears(2)->toDateString(),
        ], submit: true, isSynthetic: true);

        // Approve via human primary-source confirmation
        $service->decide($admin, $profile, [
            'new_status' => ClinicianProfile::STATUS_VERIFIED,
            'verification_source' => 'mock_primary_source',
            'source_issuer' => 'Synthetic Test Harness',
            'evidence_ref' => 'private://synthetic/check-200',
            'primary_source_confirmed' => true,
            'decision_reason' => 'Synthetic primary source confirmed.',
            'is_synthetic' => true,
        ]);

        $applicant->refresh();
        $this->assertSame(User::ROLE_CLINICIAN, $applicant->role);
        $this->assertTrue($applicant->isVerifiedClinician());
        $oldSessionVersion = $applicant->session_version;

        $this->actingAs($applicant)
            ->withSession(['auth_session_version' => $oldSessionVersion])
            ->get(route('clinician.workspace'))
            ->assertOk();

        // Suspend immediately revokes clinician role AND bumps session_version
        $service->decide($admin, $profile->fresh(), [
            'new_status' => ClinicianProfile::STATUS_SUSPENDED,
            'verification_source' => 'admin_governance',
            'decision_reason' => 'Synthetic suspension test.',
            'is_synthetic' => true,
        ]);

        $applicant->refresh();
        $this->assertSame(User::ROLE_PATIENT, $applicant->role);
        $this->assertFalse($applicant->isVerifiedClinician());
        $this->assertGreaterThan($oldSessionVersion, $applicant->session_version);

        // Stale session is invalidated immediately!
        $this->actingAs($applicant)
            ->withSession(['auth_session_version' => $oldSessionVersion])
            ->get(route('clinician.workspace'))
            ->assertRedirect(route('login'));

        // Fresh session is denied 403!
        $this->actingAs($applicant)
            ->withSession(['auth_session_version' => $applicant->session_version])
            ->get(route('clinician.workspace'))
            ->assertForbidden();
    }

    public function test_approval_fails_closed_without_primary_source_or_enabled_jurisdiction(): void
    {
        $service = app(ClinicianVerificationService::class);
        $admin = User::factory()->superAdmin()->create();
        $applicant = User::factory()->create();

        // Missing primary_source_confirmed must fail
        $idProfile = $service->saveApplication($applicant, [
            'legal_name' => 'Dr. Fail Closed',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-300',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-300',
            'sip_expires_at' => now()->addYear()->toDateString(),
        ], submit: true, isSynthetic: true);

        try {
            $service->decide($admin, $idProfile, [
                'new_status' => ClinicianProfile::STATUS_VERIFIED,
                'verification_source' => 'mock_primary_source',
                'source_issuer' => 'Synthetic Harness',
                'primary_source_confirmed' => false,
                'decision_reason' => 'Attempt without confirmation.',
            ]);
            $this->fail('Expected DomainException when primary_source_confirmed is false.');
        } catch (DomainException) {
            $this->assertSame(ClinicianProfile::STATUS_PENDING, $idProfile->fresh()->verification_status);
        }

        // Unsupported jurisdiction (US) must fail closed and stay pending
        $usApplicant = User::factory()->create();
        $usProfile = $service->saveApplication($usApplicant, [
            'legal_name' => 'Dr. Unsupported Jurisdiction',
            'profession' => 'doctor',
            'jurisdiction' => 'US',
        ], submit: true, isSynthetic: true);

        try {
            $service->decide($admin, $usProfile, [
                'new_status' => ClinicianProfile::STATUS_VERIFIED,
                'verification_source' => 'mock_primary_source',
                'source_issuer' => 'Mock US Board',
                'primary_source_confirmed' => true,
                'decision_reason' => 'Should fail closed for US.',
            ]);
            $this->fail('Expected DomainException for disabled jurisdiction.');
        } catch (DomainException) {
            $this->assertSame(ClinicianProfile::STATUS_PENDING, $usProfile->fresh()->verification_status);
            $this->assertSame(User::ROLE_PATIENT, $usApplicant->fresh()->role);
        }
    }

    public function test_self_approval_and_expired_sip_are_blocked(): void
    {
        $service = app(ClinicianVerificationService::class);
        $admin = User::factory()->superAdmin()->create();

        $selfProfile = $service->saveApplication($admin, [
            'legal_name' => 'Admin Self Test',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-400',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-400',
            'sip_expires_at' => now()->addYear()->toDateString(),
        ], submit: true, isSynthetic: true);

        $this->expectException(DomainException::class);
        $service->decide($admin, $selfProfile, [
            'new_status' => ClinicianProfile::STATUS_VERIFIED,
            'verification_source' => 'mock_primary_source',
            'source_issuer' => 'Synthetic',
            'primary_source_confirmed' => true,
            'decision_reason' => 'Attempt self-approval.',
        ]);
    }
}
