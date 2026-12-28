<?php

namespace App\Http\Middleware;

use App\Services\Identity\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated user's account is active and their session version
 * still matches identity.users.session_version. Suspension, revocation, or role
 * changes immediately invalidate stale sessions.
 */
class EnsureActiveAccount
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $sessionVersion = $request->session()->get('auth_session_version');
        $staleSession = $sessionVersion !== null && (int) $sessionVersion !== (int) $user->session_version;

        if (! $user->isActive() || $staleSession) {
            $reason = ! $user->isActive() ? 'account_suspended' : 'session_version_revoked';

            $this->audit->record(
                'auth.session_invalidated',
                $user,
                $user,
                'denied',
                'user',
                $user->public_id,
                ['reason' => $reason]
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session is no longer active. Please sign in again.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => $reason === 'account_suspended'
                    ? 'This account is suspended. Please contact Pharmasis support.'
                    : 'Your account permissions changed. Please sign in again.',
            ]);
        }

        if ($sessionVersion === null) {
            $request->session()->put('auth_session_version', (int) $user->session_version);
        }

        return $next($request);
    }
}
