<?php

namespace Tests\Feature;

use App\Models\ClinicianProfile;
use App\Models\User;
use App\Services\Identity\ClinicianVerificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1RbacSecurityMatrixTest extends TestCase
{
    use DatabaseTransactions;

    public function test_full_role_access_matrix(): void
    {
        $patient = User::factory()->create();

        $pendingUser = User::factory()->create();
        $service = app(ClinicianVerificationService::class);
        $pendingProfile = $service->saveApplication($pendingUser, [
            'legal_name' => 'Pending Matrix',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-M1',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-M1',
            'sip_expires_at' => now()->addYear()->toDateString(),
        ], submit: true, isSynthetic: true);

        $admin = User::factory()->superAdmin()->create([
            'password' => Hash::make('AdminSecret!123'),
        ]);

        $verifiedUser = User::factory()->create();
        $verifiedProfile = $service->saveApplication($verifiedUser, [
            'legal_name' => 'Verified Matrix',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-M2',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-M2',
            'sip_expires_at' => now()->addYear()->toDateString(),
        ], submit: true, isSynthetic: true);
        $service->decide($admin, $verifiedProfile, [
            'new_status' => ClinicianProfile::STATUS_VERIFIED,
            'verification_source' => 'mock_primary_source',
            'source_issuer' => 'Synthetic Test Harness',
            'primary_source_confirmed' => true,
            'decision_reason' => 'Matrix setup approval.',
            'is_synthetic' => true,
        ]);
        $verifiedUser->refresh();

        $expiredUser = User::factory()->clinicianRole()->create();
        $expiredProfile = new ClinicianProfile([
            'user_id' => $expiredUser->id,
            'legal_name' => 'Expired Matrix',
            'profession' => 'doctor',
            'jurisdiction' => 'ID',
            'str_number' => 'MOCK-STR-M3',
            'str_is_lifetime' => true,
            'sip_number' => 'MOCK-SIP-M3',
            'sip_expires_at' => now()->subDay()->toDateString(),
            'is_synthetic' => true,
        ]);
        $expiredProfile->verification_status = ClinicianProfile::STATUS_VERIFIED;
        $expiredProfile->save();

        // Guest: denied protected pages, allowed public pages
        $this->get(route('account.show'))->assertRedirect(route('login'));
        $this->get(route('clinician.workspace'))->assertRedirect(route('login'));
        $this->get(route('admin.verifications.index'))->assertRedirect(route('login'));
        $this->get(route('home'))->assertOk();
        $this->get(route('drugs.search'))->assertOk();
        $this->get(route('interactions.index'))->assertOk();

        // Patient: own account OK, clinician workspace 403, admin 403
        $this->flushSession()->actingAs($patient)->get(route('account.show'))->assertRedirect(route('patient.dashboard'));
        $this->get(route('account.settings'))->assertOk();
        $this->flushSession()->actingAs($patient)->get(route('clinician.workspace'))->assertForbidden();
        $this->flushSession()->actingAs($patient)->get(route('admin.verifications.index'))->assertForbidden();
        $this->flushSession()->actingAs($patient)->get(route('admin.users.index'))->assertForbidden();
        $this->flushSession()->actingAs($patient)
            ->post(route('admin.verifications.decide', $pendingProfile), [
                'new_status' => 'verified',
                'verification_source' => 'mock_primary_source',
                'decision_reason' => 'Unauthorized escalation attempt',
            ])
            ->assertForbidden();

        // Pending clinician: denied clinician workspace & admin
        $this->flushSession()->actingAs($pendingUser)->get(route('clinician.workspace'))->assertForbidden();
        $this->flushSession()->actingAs($pendingUser)->get(route('admin.verifications.index'))->assertForbidden();

        // Verified clinician: clinician workspace OK, admin 403
        $this->flushSession()->actingAs($verifiedUser)->get(route('clinician.workspace'))->assertOk();
        $this->flushSession()->actingAs($verifiedUser)->get(route('admin.verifications.index'))->assertForbidden();

        // Expired SIP clinician: denied clinician workspace even if role='clinician'
        $this->flushSession()->actingAs($expiredUser)->get(route('clinician.workspace'))->assertForbidden();

        // Super Admin: admin queue & users OK, clinician workspace 403 by default
        $this->flushSession()->actingAs($admin)->get(route('admin.verifications.index'))->assertOk();
        $this->flushSession()->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->flushSession()->actingAs($admin)->get(route('clinician.workspace'))->assertForbidden();

        // Super Admin without recent re-auth is redirected to reauth on decision POST
        $admin->last_reauth_at = now()->subHours(2);
        $admin->save();

        $this->flushSession()->actingAs($admin)
            ->post(route('admin.verifications.decide', $pendingProfile), [
                'new_status' => 'needs_information',
                'verification_source' => 'konsil_manual',
                'decision_reason' => 'Needs reauth test.',
            ])
            ->assertRedirect(route('auth.reauth.show'));

        // Re-auth unlocks the decision action
        $this->actingAs($admin)
            ->post(route('auth.reauth.confirm'), ['password' => 'AdminSecret!123'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.verifications.decide', $pendingProfile), [
                'new_status' => 'needs_information',
                'verification_source' => 'konsil_manual',
                'decision_reason' => 'Reauth confirmed; requesting clarification.',
            ])
            ->assertRedirect(route('admin.verifications.show', $pendingProfile));

        $this->assertSame(ClinicianProfile::STATUS_NEEDS_INFO, $pendingProfile->fresh()->verification_status);
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = new User([
            'name' => 'Mass Assign Attempt',
            'email' => 'mass.assign@example.test',
            'password' => 'ValidPass!123',
            'role' => User::ROLE_SUPER_ADMIN,
            'account_status' => User::STATUS_SUSPENDED,
            'session_version' => 99,
        ]);
        $user->save();

        $this->assertSame(User::ROLE_PATIENT, $user->fresh()->role);
        $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->account_status);
        $this->assertSame(1, $user->fresh()->session_version);
    }
}
