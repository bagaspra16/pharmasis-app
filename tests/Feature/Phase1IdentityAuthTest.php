<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\AuthIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class Phase1IdentityAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_cannot_link_or_sign_in_with_google(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get(route('auth.google.redirect'))
            ->assertRedirect(route('account.show'))->assertSessionHasErrors('google');
        $profile = ['subject' => 'synthetic-google-admin', 'email' => $admin->email,
            'email_verified' => true, 'name' => 'Synthetic Admin'];
        try {
            app(\App\Services\Identity\GoogleOAuthService::class)->resolveOrLink($profile, $admin);
            $this->fail('Google linking must be refused for a super admin.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Super admin accounts', $exception->getMessage());
        }
        $this->assertFalse($admin->hasLinkedProvider('google'));
        AuthIdentity::create([
            'user_id' => $admin->id, 'provider' => 'google', 'provider_subject' => $profile['subject'],
            'provider_email' => $admin->email, 'provider_email_verified' => true, 'linked_at' => now(),
        ]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Super admin accounts');
        app(\App\Services\Identity\GoogleOAuthService::class)->resolveOrLink($profile, null);
    }

    public function test_public_registration_always_assigns_patient_role_even_if_forged(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Synthetic Patient One',
            'email' => 'Patient.One@Example.test',
            'password' => 'StrongPass!123',
            'password_confirmation' => 'StrongPass!123',
            'preferred_locale' => 'id',
            'role' => 'super_admin',
            'account_status' => 'active',
        ]);

        $response->assertRedirect(route('onboarding.show'));

        $user = User::query()->where('email', 'patient.one@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_PATIENT, $user->role);
        $this->assertSame(User::STATUS_ACTIVE, $user->account_status);
        $this->assertSame('id', $user->preferred_locale);
        $this->assertNotEmpty($user->public_id);
        $this->assertDatabaseHas('ops.audit_events', [
            'actor_user_id' => $user->id,
            'event_type' => 'auth.registered',
            'outcome' => 'allowed',
        ]);
    }

    public function test_case_insensitive_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'dupe.user@example.test']);

        $this->post(route('register.store'), [
            'name' => 'Duplicate Attempt',
            'email' => 'DUPE.USER@EXAMPLE.TEST',
            'password' => 'StrongPass!123',
            'password_confirmation' => 'StrongPass!123',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_rotates_session_and_logout_invalidates(): void
    {
        $user = User::factory()->create([
            'email' => 'login.user@example.test',
            'password' => Hash::make('ValidPass!123'),
            'onboarding_completed_at' => now(),
        ]);

        $this->startSession();
        $beforeId = session()->getId();

        $this->post(route('login.attempt'), [
            'email' => 'login.user@example.test',
            'password' => 'ValidPass!123',
        ])->assertRedirect(route('account.show'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($beforeId, session()->getId());
        $this->assertSame(1, session('auth_session_version'));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        User::factory()->suspended('Policy review')->create([
            'email' => 'suspended.login@example.test',
            'password' => Hash::make('ValidPass!123'),
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'suspended.login@example.test',
            'password' => 'ValidPass!123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_account_settings_are_localized_and_persist_language_without_role_changes(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);
        foreach (config('pharmasis_identity.locales') as $locale) {
            $dict = trans('auth_ui', [], $locale);
            $keys = array_filter(array_keys(trans('auth_ui', [], 'en')), fn ($key) => str_starts_with($key, 'account_'));
            foreach ($keys as $key) {
                $this->assertArrayHasKey($key, $dict);
                $this->assertNotEmpty($dict[$key]);
            }
            $html = $this->get(route('account.settings', ['lang'=>$locale]))->assertOk()->getContent();
            $this->assertStringContainsString('data-account-panel="identity"', $html);
            $this->assertStringContainsString('data-account-panel="access"', $html);
            $this->assertStringContainsString('pharmasis-auth.css', $html);
            $this->assertStringContainsString('lang="'.$locale.'"', $html);
            $this->assertStringContainsString(htmlspecialchars($dict['account_identity'], ENT_QUOTES, 'UTF-8'), $html);
            $this->assertStringContainsString(htmlspecialchars(trans('admin_settings.access_note', [], $locale), ENT_QUOTES, 'UTF-8'), $html);
            $this->assertStringNotContainsString('id="nav-shell"', $html);
            $this->assertStringNotContainsString('<footer', $html);
            $this->assertStringNotContainsString('href="'.route('clinician.apply.show').'"', $html);
        }
        $this->postJson(route('account.locale'), ['preferred_locale'=>'ar', 'role'=>'patient'])
             ->assertOk()->assertJsonPath('locale','ar');
        $this->assertSame('ar', $admin->fresh()->preferred_locale);
        $this->assertSame('super_admin', $admin->fresh()->role);
        $this->postJson(route('account.locale'), ['preferred_locale'=>'bogus'])->assertUnprocessable();
    }

    public function test_patient_settings_use_personal_workspace_and_exclude_admin_controls(): void
    {
        $patient = User::factory()->create(['onboarding_completed_at'=>now(), 'preferred_locale'=>'id']);
        foreach(config('pharmasis_identity.locales') as $locale){
            $this->actingAs($patient)->get(route('account.settings',['lang'=>$locale]))->assertOk()->assertSee('data-patient-settings',false)->assertSee('personal-mobile-nav',false)->assertSee(route('patient.preferences.show'))->assertDontSee(route('account.settings.password'))->assertDontSee(route('admin.users.index'));
        }
        $this->post(route('account.settings.password'),[])->assertForbidden();
    }

    public function test_onboarding_has_dedicated_two_step_layout_and_complete_localization(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);
        $this->actingAs($user);
        $keys = array_filter(array_keys(trans('auth_ui', [], 'en')), fn ($key) => str_starts_with($key, 'onboarding_'));
        foreach (config('pharmasis_identity.locales') as $locale) {
            $dict = trans('auth_ui', [], $locale);
            foreach ($keys as $key) {
                $this->assertArrayHasKey($key, $dict);
                $this->assertNotEmpty($dict[$key]);
            }
            $html = $this->get(route('onboarding.show', ['lang' => $locale]))->assertOk()->getContent();
            $this->assertStringContainsString('data-onboarding-step="1"', $html);
            $this->assertStringContainsString('data-onboarding-step="2"', $html);
            $this->assertStringContainsString('data-auth-locale-select', $html);
            $this->assertStringContainsString('pharmasis-auth.css', $html);
            $this->assertStringNotContainsString('id="nav-shell"', $html);
            $this->assertStringNotContainsString('<footer', $html);
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
            $this->assertStringContainsString('lang="'.$locale.'"', $html);
            $this->assertStringContainsString('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', $html);
            $this->assertStringContainsString(htmlspecialchars($dict['onboarding_verification_notice'], ENT_QUOTES, 'UTF-8'), $html);
        }
    }

    public function test_onboarding_rejects_invented_roles_and_unknown_languages(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);
        $this->actingAs($user)->post(route('onboarding.store'), [
            'preferred_locale' => 'unknown', 'onboarding_intent' => 'super_admin',
            'role' => 'super_admin', 'account_status' => 'active',
        ])->assertSessionHasErrors(['preferred_locale', 'onboarding_intent']);
        $this->assertSame(User::ROLE_PATIENT, $user->fresh()->role);
        $this->assertNull($user->fresh()->onboarding_completed_at);
    }

    public function test_clinician_intent_requires_explicit_confirmation_without_role_elevation(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => null]);
        $this->actingAs($user)->post(route('onboarding.store'), ['preferred_locale' => 'id', 'onboarding_intent' => 'clinician'])->assertSessionHasErrors('clinician_confirmation');
        $this->assertNull($user->fresh()->onboarding_completed_at);
        $this->assertSame(User::ROLE_PATIENT, $user->fresh()->role);
        $this->get(route('onboarding.show'))->assertOk()->assertSee('data-clinician-dialog', false);
        $this->get(route('clinician.apply.show'))->assertOk()->assertSee(route('onboarding.show'));
    }

    public function test_onboarding_supports_skip_and_11_locales_without_role_elevation(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => null,
            'preferred_locale' => 'en',
        ]);

        $this->actingAs($user)
            ->post(route('onboarding.store'), [
                'name' => 'Clinician Applicant',
                'preferred_locale' => 'ar',
                'onboarding_intent' => 'clinician',
                'clinician_confirmation' => '1',
                'role' => 'clinician',
            ])
            ->assertRedirect(route('clinician.apply.show'));

        $user->refresh();
        $this->assertSame('ar', $user->preferred_locale);
        $this->assertSame('clinician', $user->onboarding_intent);
        $this->assertSame(User::ROLE_PATIENT, $user->role);
        $this->assertNotNull($user->onboarding_completed_at);

        $skipUser = User::factory()->create(['onboarding_completed_at' => null]);
        $this->actingAs($skipUser)
            ->post(route('onboarding.skip'))
            ->assertRedirect(route('account.show'));

        $this->assertNotNull($skipUser->fresh()->onboarding_completed_at);
    }

    public function test_email_verification_and_password_reset_use_identity_schema(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'reset.me@example.test',
            'password' => Hash::make('OldPass!123'),
        ]);

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->actingAs($user)->get($verifyUrl)->assertRedirect(route('account.show'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $token = Password::broker()->createToken($user);
        $this->assertDatabaseHas('identity.password_reset_tokens', ['email' => 'reset.me@example.test']);

        auth()->logout();
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset.me@example.test',
            'password' => 'NewStrongPass!456',
            'password_confirmation' => 'NewStrongPass!456',
        ])->assertRedirect(route('login'));

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('NewStrongPass!456', $fresh->password));
        $this->assertSame(2, $fresh->session_version);
    }

    public function test_google_oauth_unconfigured_fails_closed(): void
    {
        config(['services.google_oauth.enabled' => false]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_google_oauth_rejects_state_mismatch(): void
    {
        config([
            'services.google_oauth.enabled' => true,
            'services.google_oauth.client_id' => 'mock-client',
            'services.google_oauth.client_secret' => 'mock-secret',
        ]);

        $this->withSession(['google_oauth_state' => 'expected-state', 'google_oauth_mode' => 'login'])
            ->get(route('auth.google.callback', ['state' => 'wrong-state', 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_google_oauth_blocks_email_collision_and_allows_authenticated_linking(): void
    {
        config([
            'services.google_oauth.enabled' => true,
            'services.google_oauth.client_id' => 'mock-client',
            'services.google_oauth.client_secret' => 'mock-secret',
        ]);

        $existing = User::factory()->create([
            'email' => 'collide@example.test',
            'password' => Hash::make('ValidPass!123'),
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock-access-token'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-12345',
                'email' => 'collide@example.test',
                'email_verified' => true,
                'name' => 'Collision User',
            ], 200),
        ]);

        // Unauthenticated Google login with matching email must NOT auto-link.
        $this->withSession(['google_oauth_state' => 's1', 'google_oauth_mode' => 'login'])
            ->get(route('auth.google.callback', ['state' => 's1', 'code' => 'code1']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertSame(0, AuthIdentity::query()->where('provider_subject', 'google-sub-12345')->count());

        // Authenticated explicit linking succeeds and stores no raw OAuth tokens.
        $this->actingAs($existing)
            ->withSession(['google_oauth_state' => 's2', 'google_oauth_mode' => 'link'])
            ->get(route('auth.google.callback', ['state' => 's2', 'code' => 'code2']))
            ->assertRedirect(route('account.show'));

        $this->assertDatabaseHas('identity.auth_identities', [
            'user_id' => $existing->id,
            'provider' => 'google',
            'provider_subject' => 'google-sub-12345',
            'provider_email_verified' => true,
        ]);

        // Another user cannot steal the same Google subject.
        $other = User::factory()->create(['email' => 'other@example.test']);
        $this->actingAs($other)
            ->withSession(['google_oauth_state' => 's3', 'google_oauth_mode' => 'link'])
            ->get(route('auth.google.callback', ['state' => 's3', 'code' => 'code3']))
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('google');

        // Verify audit trail contains no secrets/tokens.
        $auditDump = json_encode(AuditEvent::query()->where('actor_user_id', $existing->id)->get()->toArray());
        $this->assertStringNotContainsString('mock-access-token', (string) $auditDump);
        $this->assertStringNotContainsString('mock-secret', (string) $auditDump);
    }
}
