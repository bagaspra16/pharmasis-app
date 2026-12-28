<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\AccountService;
use App\Services\Identity\AuditLogger;
use App\Models\User;
use App\Services\Identity\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private AccountService $accounts,
        private GoogleOAuthService $google,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (!$request->routeIs('account.settings')) {
            if (!$user->isSuperAdmin() && !$user->onboarding_completed_at) return redirect()->route('onboarding.show');
            return redirect()->route($user->isSuperAdmin() ? 'admin.dashboard' : ($user->isVerifiedClinician() ? 'clinician.workspace' : 'patient.dashboard'));
        }
        $user->load(['clinicianProfile', 'authIdentities']);

        return view($user->isSuperAdmin() ? 'admin.settings' : 'identity.personal-settings', [
            'user' => $user,
            'locales' => config('pharmasis_identity.locales', ['en']),
            'googleEnabled' => $this->google->isConfigured(),
            'googleIdentity' => $user->authIdentities->firstWhere('provider', 'google'),
            'healthPersonalization' => $user->isPatient() ? app(\App\Services\Identity\PatientPersonalizationService::class)->get($user) : null,
        ]);
    }

    public function updateLocale(Request $request): RedirectResponse|JsonResponse
    {
        $locales = config('pharmasis_identity.locales', ['en']);
        $validated = $request->validate([
            'preferred_locale' => ['required', 'string', 'in:' . implode(',', $locales)],
        ]);

        $user = $request->user();
        $user->preferred_locale = $this->accounts->normalizeLocale($validated['preferred_locale']);
        $user->save();

        $request->session()->put('pharmasis_lang', $user->preferred_locale);
        Cookie::queue(Cookie::make('pharmasis_lang', $user->preferred_locale, 60 * 24 * 365, '/', null, null, false, false, 'Lax'));

        app()->setLocale($user->preferred_locale);
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'locale' => $user->preferred_locale])
                ->header('Cache-Control', 'private, no-store');
        }

        return back()->with('status', __('auth_ui.account_language_saved'))
            ->with('status_key', 'account_language_saved');
    }
    public function updatePassword(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'different:current_password'],
        ]);

        return $this->applySecurityChange($request, $validated['current_password'], $validated['password']);
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
        ]);

        return $this->applySecurityChange($request, $validated['current_password']);
    }

    private function applySecurityChange(Request $request, string $currentPassword, ?string $newPassword = null): RedirectResponse
    {
        $event = $newPassword !== null ? 'auth.admin_password_changed' : 'auth.admin_sessions_revoked';
        $user = DB::transaction(function () use ($request, $currentPassword, $newPassword, $event) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->isSuperAdmin(), 403);
            // Do not let a concurrently revoked session perform a sensitive operation.
            abort_unless((int) $request->session()->get('auth_session_version') === (int) $user->session_version, 403);

            if (!$user->password || !Hash::check($currentPassword, $user->password)) {
                app(AuditLogger::class)->record($event, $user, $user, 'denied', 'user', $user->public_id);
                return null;
            }

            if ($newPassword !== null) {
                // bcrypt must never silently truncate a multibyte password beyond 72 bytes.
                if (strlen($newPassword) > 72) {
                    throw ValidationException::withMessages(['password' => __('admin_settings.password_length')]);
                }
                $user->password = Hash::make($newPassword);
            }
            $user->session_version = (int) $user->session_version + 1;
            $user->setRememberToken(Str::random(60));
            $user->last_reauth_at = null;
            $user->save();
            DB::table(config('auth.passwords.users.table'))->where('email', $user->email)->delete();

            // Fail closed on audit failure; the enclosing transaction then rolls back.
            abort_unless(app(AuditLogger::class)->record($event, $user, $user, 'allowed', 'user', $user->public_id), 500);

            return $user;
        });
        if (!$user) {
            throw ValidationException::withMessages(['current_password' => __('admin_settings.password_invalid')]);
        }

        $request->session()->regenerate(true);
        $request->session()->put('auth_session_version', (int) $user->session_version);

        return redirect()->route('account.settings')->with('admin_settings_status', $newPassword ? 'password_updated' : 'sessions_revoked');
    }
}
