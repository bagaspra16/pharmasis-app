<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1AdminSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_are_localized_and_admin_only_actions_are_visible(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);
        $keys = array_keys(trans('admin_settings', [], 'en'));
        foreach (config('pharmasis_identity.locales') as $locale) {
            $dict = trans('admin_settings', [], $locale);
            $this->assertSame($keys, array_keys($dict));
            $this->get(route('account.settings', ['lang' => $locale]))->assertOk()
                ->assertSee($dict['password_change'])->assertSee($dict['sessions_revoke'])
                ->assertSee('data-account-panel="identity"', false);
        }
        $patient = User::factory()->create();
        $this->actingAs($patient)->get(route('account.settings'))->assertOk()
            ->assertDontSee(route('account.settings.password'));
        $this->post(route('account.settings.password'), [])->assertForbidden();
        $this->post(route('account.settings.sessions'), [])->assertForbidden();
    }

    public function test_password_change_validates_current_password_and_rotates_sessions(): void
    {
        $admin = User::factory()->superAdmin()->create(['password' => Hash::make('SyntheticOldPassword1!')]);
        $version = $admin->session_version;
        $this->actingAs($admin)->withSession(['auth_session_version' => $version]);
        $this->post(route('account.settings.password'), [
            'current_password' => 'WrongSyntheticPassword1!',
            'password' => 'SyntheticNewPassword2!',
            'password_confirmation' => 'SyntheticNewPassword2!',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame($version, $admin->fresh()->session_version);
        $this->assertDatabaseHas('ops.audit_events', ['actor_user_id' => $admin->id, 'event_type' => 'auth.admin_password_changed', 'outcome' => 'denied']);

        $this->post(route('account.settings.password'), [
            'current_password' => 'SyntheticOldPassword1!',
            'password' => 'short!',
            'password_confirmation' => 'short!',
        ])->assertSessionHasErrors('password');

        $this->post(route('account.settings.password'), [
            'current_password' => 'SyntheticOldPassword1!',
            'password' => 'SyntheticNewPassword2!',
            'password_confirmation' => 'SyntheticNewPassword2!',
        ])->assertRedirect(route('account.settings'))->assertSessionHas('auth_session_version', $version+1);
        $fresh = $admin->fresh();
        $this->assertSame($version+1, $fresh->session_version);
        $this->assertTrue(Hash::check('SyntheticNewPassword2!', $fresh->password));
        $this->assertDatabaseHas('ops.audit_events', ['actor_user_id' => $admin->id, 'event_type' => 'auth.admin_password_changed', 'outcome' => 'allowed']);
    }

    public function test_revoke_other_sessions_retains_current_session_and_rejects_stale_session(): void
    {
        $admin = User::factory()->superAdmin()->create(['password' => Hash::make('SyntheticOldPassword1!')]);
        $version = $admin->session_version;
        $this->actingAs($admin)->withSession(['auth_session_version' => $version]);
        $this->post(route('account.settings.sessions'), ['current_password' => 'SyntheticOldPassword1!'])
            ->assertRedirect(route('account.settings'))->assertSessionHas('auth_session_version', $version+1);
        $fresh = $admin->fresh();
        $this->assertSame($version+1, $fresh->session_version);
        $this->assertDatabaseHas('ops.audit_events', ['actor_user_id' => $admin->id, 'event_type' => 'auth.admin_sessions_revoked', 'outcome' => 'allowed']);
        $this->actingAs($fresh)->withSession(['auth_session_version' => $version])
            ->get(route('account.settings'))->assertRedirect(route('login'));
    }
}
