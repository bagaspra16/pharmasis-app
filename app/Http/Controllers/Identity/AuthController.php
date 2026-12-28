<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Identity\AccountService;
use App\Services\Identity\AuditLogger;
use App\Services\Identity\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private AccountService $accounts,
        private AuditLogger $audit,
        private GoogleOAuthService $google,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login', [
            'googleEnabled' => $this->google->isConfigured(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user === null || $user->password === null || ! Hash::check($credentials['password'], $user->password)) {
            $this->audit->record('auth.login_failed', null, $user, 'failed', 'user', $user?->public_id);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('auth_ui.invalid_credentials')]);
        }

        if (! $user->isActive()) {
            $this->audit->record('auth.login_suspended', $user, $user, 'denied', 'user', $user->public_id);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('auth_ui.account_suspended')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_session_version', (int) $user->session_version);

        $locale = $this->accounts->normalizeLocale((string) ($user->preferred_locale ?: $request->cookie('pharmasis_lang', app()->getLocale())));
        $request->session()->put('pharmasis_lang', $locale);
        $this->queueLocaleCookie($locale);

        $this->audit->record('auth.login', $user, $user, 'allowed', 'user', $user->public_id);

        if ($user->onboarding_completed_at === null) {
            return redirect()->route('onboarding.show');
        }

        return redirect()->intended($user->isSuperAdmin() ? route('admin.dashboard') : route('account.show'));
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'locales' => config('pharmasis_identity.locales', ['en']),
            'googleEnabled' => $this->google->isConfigured(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $locales = config('pharmasis_identity.locales', ['en']);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'preferred_locale' => ['nullable', 'string', 'in:' . implode(',', $locales)],
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));
        if (User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
            return back()->withInput($request->only('name', 'email', 'preferred_locale'))
                ->withErrors(['email' => __('auth_ui.email_taken')]);
        }

        if (empty($validated['preferred_locale'])) {
            $validated['preferred_locale'] = $this->accounts->normalizeLocale(
                (string) ($request->cookie('pharmasis_lang') ?: app()->getLocale())
            );
        }

        // Security invariant: ignore any client-supplied 'role' field — always 'patient'.
        $user = $this->accounts->registerPatient($validated);

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            // Do not leak mail transport errors or block local synthetic registration.
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_session_version', (int) $user->session_version);
        $request->session()->put('pharmasis_lang', $user->preferred_locale);
        $this->queueLocaleCookie($user->preferred_locale);

        return redirect()->route('onboarding.show');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $this->audit->record('auth.logout', $user, $user, 'allowed', 'user', $user->public_id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showReauth(): View
    {
        return view('auth.reauth');
    }

    public function confirmReauth(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();
        if ($user === null || $user->password === null || ! Hash::check((string) $request->input('password'), $user->password)) {
            $this->audit->record('auth.reauth_failed', $user, $user, 'failed', 'user', $user?->public_id);

            return back()->withErrors(['password' => __('auth_ui.reauth_failed')]);
        }

        $user->last_reauth_at = now();
        $user->save();

        $this->audit->record('auth.reauth_confirmed', $user, $user, 'allowed', 'user', $user->public_id);

        $intended = $request->session()->pull('reauth.intended', route('account.show'));

        return redirect()->to($intended);
    }

    private function queueLocaleCookie(string $locale): void
    {
        Cookie::queue(Cookie::make(
            'pharmasis_lang',
            $locale,
            60 * 24 * 365,
            '/',
            null,
            null,
            false,
            false,
            'Lax'
        ));
    }
}
