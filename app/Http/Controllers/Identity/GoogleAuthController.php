<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\AuditLogger;
use App\Services\Identity\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthController extends Controller
{
    public function __construct(
        private GoogleOAuthService $google,
        private AuditLogger $audit,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if ($request->user()?->role === \App\Models\User::ROLE_SUPER_ADMIN) {
            return redirect()->route('account.show')->withErrors(['google' => 'Super admin accounts use dedicated password sign-in. Google linking is disabled.']);
        }

        if (! $this->google->isConfigured()) {
            return redirect()->route(Auth::check() ? 'account.show' : 'login')
                ->withErrors(['google' => 'Google sign-in is not configured in this environment.']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_mode', Auth::check() ? 'link' : 'login');

        $url = $this->google->buildAuthorizationUrl($state, route('auth.google.callback'));

        return redirect()->away($url);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $mode = (string) $request->session()->pull('google_oauth_mode', 'login');
        $returnedState = (string) $request->query('state', '');

        if ($expectedState === '' || $returnedState === '' || ! hash_equals($expectedState, $returnedState)) {
            $this->audit->record('auth.google.state_mismatch', $request->user(), null, 'denied');

            return redirect()->route(Auth::check() ? 'account.show' : 'login')
                ->withErrors(['google' => 'Google sign-in state verification failed. Please try again.']);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route(Auth::check() ? 'account.show' : 'login')
                ->withErrors(['google' => 'Google sign-in was cancelled or incomplete.']);
        }

        try {
            $profile = $this->google->fetchProfileFromCode($code, route('auth.google.callback'));
            $currentUser = ($mode === 'link' && Auth::check()) ? $request->user() : null;
            $result = $this->google->resolveOrLink($profile, $currentUser);
        } catch (RuntimeException $e) {
            return redirect()->route(Auth::check() ? 'account.show' : 'login')
                ->withErrors(['google' => $e->getMessage()]);
        }

        $user = $result['user'];

        if (! $user->isActive()) {
            $this->audit->record('auth.google.login_suspended', $user, $user, 'denied', 'user', $user->public_id);

            return redirect()->route('login')
                ->withErrors(['email' => 'This account is suspended. Please contact Pharmasis support.']);
        }

        if ($mode === 'link' && Auth::check()) {
            return redirect()->route('account.show')->with('status', 'Google account linked securely.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_session_version', (int) $user->session_version);
        $request->session()->put('pharmasis_lang', $user->preferred_locale ?: 'en');
        Cookie::queue(Cookie::make('pharmasis_lang', $user->preferred_locale ?: 'en', 60 * 24 * 365, '/', null, null, false, false, 'Lax'));

        if ($user->onboarding_completed_at === null) {
            return redirect()->route('onboarding.show');
        }

        return redirect()->intended(route('account.show'));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        try {
            $this->google->disconnect($request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['google' => $e->getMessage()]);
        }

        return back()->with('status', 'Google account unlinked.');
    }
}
