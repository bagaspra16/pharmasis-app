<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1AuthUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_auth_pages_use_dedicated_layout_without_header_footer_or_top_language_selector(): void
    {
        $guestUrls = [
            route('login'),
            route('register'),
            route('password.request'),
            route('password.reset', ['token' => 'synthetic-token', 'email' => 'sample@example.test']),
        ];

        foreach ($guestUrls as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertDontSee('id="nav-shell"', false);
            $response->assertDontSee('<footer', false);
            $response->assertDontSee('id="auth-locale-switcher"', false);
            $response->assertSee('images/icon.png', false);
            $response->assertSee('Back to home', false);
            $response->assertSee('prefers-reduced-motion: reduce', false);
        }

        $unverified = User::factory()->unverified()->create();
        foreach ([route('verification.notice'), route('auth.reauth.show')] as $url) {
            $response = $this->actingAs($unverified)->get($url)->assertOk();
            $response->assertDontSee('id="nav-shell"', false);
            $response->assertDontSee('<footer', false);
            $response->assertDontSee('id="auth-locale-switcher"', false);
            $response->assertSee('Back to home', false);
        }
    }

    public function test_login_and_register_are_mutually_exclusive_google_first_views(): void
    {
        $login = $this->get(route('login'))->assertOk();
        $login->assertSee('data-initial-mode="google"', false);
        $login->assertSee('id="google-auth-panel" data-auth-panel="google" class="auth-panel is-active"', false);
        $login->assertSee('id="email-auth-panel" data-auth-panel="email" class="auth-panel "  hidden inert', false);
        $login->assertSee('Continue with Google', false);
        $login->assertSee('Continue with email', false);
        $login->assertSee('Back to Google', false);
        $login->assertDontSee('id="preferred_locale"', false);

        $register = $this->get(route('register'))->assertOk();
        $register->assertSee('data-initial-mode="google"', false);
        $register->assertSee('id="google-auth-panel" data-auth-panel="google" class="auth-panel is-active"', false);
        $register->assertSee('id="email-auth-panel" data-auth-panel="email" class="auth-panel "  hidden inert', false);
        $register->assertSee('Continue with Google', false);
        $register->assertSee('Create account with email', false);
        $register->assertSee('Back to Google', false);
        $register->assertSee('id="preferred_locale"', false);
    }

    public function test_email_view_auto_opens_on_validation_error_and_retains_non_secret_input(): void
    {
        $this->withUnencryptedCookie('pharmasis_lang', 'id')
            ->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => 'missing.user@example.test',
                'password' => 'WrongPass!123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $follow = $this->withUnencryptedCookie('pharmasis_lang', 'id')->get(route('login'))->assertOk();
        $follow->assertSee('data-initial-mode="email"', false);
        $follow->assertSee('id="google-auth-panel" data-auth-panel="google" class="auth-panel "  hidden inert', false);
        $follow->assertSee('id="email-auth-panel" data-auth-panel="email" class="auth-panel is-active"', false);
        $follow->assertSee('value="missing.user@example.test"', false);
        $follow->assertSee('Email atau kata sandi tidak sesuai dengan data kami.', false);
    }

    public function test_register_preferred_language_uses_native_names_only_no_codes(): void
    {
        $response = $this->get(route('register'))->assertOk();
        $html = $response->getContent();
        $localeMeta = config('pharmasis_identity.locale_meta', []);

        foreach ($localeMeta as $code => $meta) {
            $expectedOption = '>' . $meta['native'] . '</option>';
            $this->assertStringContainsString($expectedOption, $html);
            $this->assertStringNotContainsString('>' . strtoupper($code) . '</option>', $html);
        }
    }

    public function test_google_button_disabled_honestly_when_oauth_unconfigured(): void
    {
        config([
            'services.google_oauth.enabled' => false,
            'services.google_oauth.client_id' => '',
            'services.google_oauth.client_secret' => '',
        ]);

        foreach ([route('login'), route('register')] as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertSee('Continue with Google', false);
            $response->assertSee('aria-disabled="true"', false);
            $response->assertSee('Google sign-in is not configured in this local environment.', false);
            $response->assertDontSee('href="' . route('auth.google.redirect') . '"', false);
            $this->assertSame(1, substr_count($response->getContent(), '#4285F4'));
        }
    }

    public function test_google_button_links_to_real_oauth_route_only_when_configured(): void
    {
        config([
            'services.google_oauth.enabled' => true,
            'services.google_oauth.client_id' => 'synthetic-client-id',
            'services.google_oauth.client_secret' => 'synthetic-client-secret',
        ]);

        foreach ([route('login'), route('register')] as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertSee('Continue with Google', false);
            $response->assertSee('href="' . route('auth.google.redirect') . '"', false);
            $response->assertDontSee('id="google-oauth-status"', false);
            $response->assertDontSee('<button type="button" disabled', false);
            $response->assertDontSee('synthetic-client-secret', false);
            $this->assertSame(1, substr_count($response->getContent(), '#4285F4'));
        }
    }

    public function test_all_11_locales_accent_only_pharmasis_and_support_rtl(): void
    {
        $localeMeta = config('pharmasis_identity.locale_meta', []);
        $this->assertCount(11, $localeMeta);

        $englishKeys = array_keys(trans('auth_ui', [], 'en'));
        foreach ($localeMeta as $code => $meta) {
            $dict = trans('auth_ui', [], $code);
            $this->assertIsArray($dict, "Missing auth_ui array for {$code}");
            foreach ($englishKeys as $key) {
                $this->assertArrayHasKey($key, $dict, "Missing auth_ui.{$key} for locale {$code}");
                $this->assertNotSame('', trim((string) $dict[$key]), "Empty auth_ui.{$key} for locale {$code}");
            }

            $expectedDir = $code === 'ar' ? 'rtl' : 'ltr';
            foreach ([route('login') => 'sign_in_heading', route('register') => 'register_heading'] as $url => $headingKey) {
                $response = $this->withUnencryptedCookie('pharmasis_lang', $code)->get($url)->assertOk();
                $response->assertSee('lang="' . $code . '"', false);
                $response->assertSee('dir="' . $expectedDir . '"', false);
                $response->assertSee('<span class="text-primary-deep">Pharmasis</span>', false);
                $response->assertSee('data-auth-brand-heading="' . $headingKey . '"', false);
                $response->assertSee($dict['back_to_google'], false);
                $response->assertSee($dict['continue_with_google'], false);
                // Surrounding heading text stays inside text-ink-900 (no other accented word).
                $this->assertSame(1, substr_count($response->getContent(), '<span class="text-primary-deep">'));
            }
        }
    }

    public function test_existing_user_retains_stored_locale_on_login_and_new_user_persists_choice(): void
    {
        // Guest chooses Japanese on registration -> stored on user and queued in plain cookie.
        $this->withUnencryptedCookie('pharmasis_lang', 'ja')
            ->post(route('register.store'), [
                'name' => 'Synthetic Locale User',
                'email' => 'locale.flow@example.test',
                'password' => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
                'preferred_locale' => 'ja',
            ])
            ->assertRedirect(route('onboarding.show'))
            ->assertPlainCookie('pharmasis_lang', 'ja');

        $user = User::query()->where('email', 'locale.flow@example.test')->firstOrFail();
        $this->assertSame('ja', $user->preferred_locale);

        // Onboarding updates to Arabic (RTL) and persists.
        $this->actingAs($user)
            ->post(route('onboarding.store'), [
                'preferred_locale' => 'ar',
                'onboarding_intent' => 'patient',
            ])
            ->assertRedirect(route('account.show'))
            ->assertPlainCookie('pharmasis_lang', 'ar');

        $this->assertSame('ar', $user->fresh()->preferred_locale);

        // Account page displays readable native names.
        $accountPage = $this->actingAs($user->fresh())->get(route('account.settings'))->assertOk();
        $accountPage->assertSee('العربية', false);
        $accountPage->assertSee('Bahasa Indonesia', false);
        $accountPage->assertSee('日本語', false);

        // Sign out and sign back in even with a different guest cookie ('fr') -> stored 'ar' wins!
        $this->post(route('logout'));
        $user->forceFill(['password' => Hash::make('StrongPass!123')])->save();

        $this->withUnencryptedCookie('pharmasis_lang', 'fr')
            ->post(route('login.attempt'), [
                'email' => 'locale.flow@example.test',
                'password' => 'StrongPass!123',
            ])
            ->assertRedirect(route('account.show'))
            ->assertPlainCookie('pharmasis_lang', 'ar');
    }

    public function test_public_homepage_keeps_global_header_and_footer(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="nav-shell"', false)
            ->assertSee('<footer', false);
    }

    public function test_public_nav_auth_labels_localized_in_all_11_locales_on_desktop_and_mobile(): void
    {
        $i18nScript = file_get_contents(resource_path('views/partials/i18n-script.blade.php'));
        $this->assertNotFalse($i18nScript);

        $localeMeta = config('pharmasis_identity.locale_meta', []);
        $this->assertCount(11, $localeMeta);

        $user = User::factory()->create();

        foreach ($localeMeta as $code => $meta) {
            $signIn = trans('auth_ui.sign_in_title', [], $code);
            $account = trans('auth_ui.nav_account', [], $code);

            // Client-side PharmasisI18n dictionary carries matching entries for instant switching.
            $this->assertStringContainsString("nav_sign_in: \"{$signIn}\"", $i18nScript, "Missing client nav_sign_in for {$code}");
            $this->assertStringContainsString("nav_account: \"{$account}\"", $i18nScript, "Missing client nav_account for {$code}");

            // Guest: scope checks to <nav> so footer links cannot skew assertions.
            auth()->logout();
            $guestHtml = $this->withUnencryptedCookie('pharmasis_lang', $code)
                ->get(route('home'))
                ->assertOk()
                ->getContent();
            $navStart = strpos($guestHtml, 'id="nav-shell"');
            $navEnd = strpos($guestHtml, '</nav>', (int) $navStart);
            $guestNav = substr($guestHtml, (int) $navStart, (int) $navEnd - (int) $navStart);

            $this->assertSame(2, substr_count($guestNav, 'data-i18n="nav_sign_in"'), "Expected desktop + mobile nav_sign_in for {$code}");
            $this->assertSame(2, substr_count($guestNav, 'href="' . route('login') . '"'), "Expected exactly 2 login links (desktop + mobile) for {$code}");
            $this->assertSame(2, substr_count($guestNav, 'class="btn-gradient '), "Expected Sign in to hold the btn-gradient CTA treatment on desktop + mobile for {$code}");
            $this->assertStringContainsString($signIn, $guestNav);

            // Desktop + mobile order inside <nav>: secondary Drug Directory precedes primary Sign in CTA.
            $firstBrowse = strpos($guestNav, 'data-i18n="nav_browse"');
            $firstSignIn = strpos($guestNav, 'data-i18n="nav_sign_in"');
            $lastBrowse = strrpos($guestNav, 'data-i18n="nav_browse"');
            $lastSignIn = strrpos($guestNav, 'data-i18n="nav_sign_in"');
            $this->assertNotFalse($firstBrowse);
            $this->assertLessThan($firstSignIn, $firstBrowse);
            $this->assertLessThan($lastSignIn, $lastBrowse);

            // Authenticated: desktop + mobile nav both render data-i18n="nav_account" with server-rendered fallback.
            $authHtml = $this->actingAs($user)
                ->withUnencryptedCookie('pharmasis_lang', $code)
                ->get(route('home'))
                ->assertOk()
                ->getContent();
            $authNavStart = strpos($authHtml, 'id="nav-shell"');
            $authNavEnd = strpos($authHtml, '</nav>', (int) $authNavStart);
            $authNav = substr($authHtml, (int) $authNavStart, (int) $authNavEnd - (int) $authNavStart);

            $this->assertSame(2, substr_count($authNav, 'data-i18n="nav_account"'), "Expected desktop + mobile nav_account for {$code}");
            $this->assertSame(2, substr_count($authNav, 'class="btn-gradient '), "Expected Account to hold the btn-gradient CTA treatment on desktop + mobile for {$code}");
            $this->assertStringContainsString($account, $authNav);
        }
    }
}
