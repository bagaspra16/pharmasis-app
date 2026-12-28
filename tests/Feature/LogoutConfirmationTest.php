<?php

namespace Tests\Feature;

use App\Models\ClinicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LogoutConfirmationTest extends TestCase
{
    use DatabaseTransactions;

    private function clinician(): User
    {
        $user = User::factory()->clinicianRole()->create();
        $profile = new ClinicianProfile([
            'user_id' => $user->id, 'legal_name' => 'Synthetic Professional', 'profession' => 'doctor',
            'jurisdiction' => 'ID', 'str_number' => 'SYNTHETIC-LOGOUT', 'str_is_lifetime' => true,
            'sip_number' => 'SYNTHETIC-LOGOUT-SIP', 'sip_expires_at' => now()->addYear()->toDateString(),
            'is_synthetic' => true,
        ]);
        $profile->verification_status = ClinicianProfile::STATUS_VERIFIED;
        $profile->save();
        return $user->fresh();
    }

    public function test_all_authenticated_layouts_have_a_csrf_protected_logout_confirmation(): void
    {
        $patient = User::factory()->create();
        $clinician = $this->clinician();
        $admin = User::factory()->superAdmin()->create();
        $unverified = User::factory()->unverified()->create();
        foreach ([
            [$patient, 'patient.dashboard'],
            [$patient, 'account.settings'],
            [$clinician, 'clinician.workspace'],
            [$admin, 'admin.dashboard'],
            [$unverified, 'verification.notice'],
        ] as [$user, $route]) {
            $this->flushSession()->actingAs($user)
                ->get(route($route, ['lang' => 'id']))->assertOk()
                ->assertSee('data-logout-confirm method="POST" action="'.route('logout').'"', false)
                ->assertSee('name="_token"', false)
                ->assertSee('id="pharmasis-logout-dialog"', false)
                ->assertSee('aria-labelledby="pharmasis-logout-title"', false)
                ->assertSee('Apakah Anda yakin ingin keluar?')
                ->assertSee('data-logout-cancel', false)
                ->assertSee('data-logout-accept', false);
        }
        foreach (config('pharmasis_identity.locales') as $locale) {
            $dictionary = trans('logout_ui', [], $locale);
            $this->assertSame(['title', 'description', 'cancel', 'confirm'], array_keys($dictionary));
            $this->assertNotEmpty($dictionary['title']);
        }
    }

    public function test_logout_still_requires_post_and_invalidates_session_with_audit(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['synthetic_private_session' => 'temporary test value']);
        $this->get(route('logout'))->assertStatus(405);
        $this->assertAuthenticatedAs($user);
        $before = session()->getId();
        $token = session()->token();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertNotSame($before, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->assertNull(session('synthetic_private_session'));
        $this->assertDatabaseHas('ops.audit_events', [
            'actor_user_id' => $user->id,
            'event_type' => 'auth.logout',
            'outcome' => 'allowed',
            'metadata' => null,
        ]);
    }
}
