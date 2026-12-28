<?php

namespace App\Http\Middleware;

use App\Services\Identity\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires recent password re-authentication for sensitive Super Admin actions.
 */
class EnsureRecentReauth
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isActive()) {
            abort(403, 'Access denied.');
        }

        if (! $user->hasRecentReauth()) {
            $this->audit->record(
                'auth.reauth_required',
                $user,
                $user,
                'denied',
                'route',
                $request->path()
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Please confirm your password before performing this sensitive action.',
                ], 423);
            }

            $request->session()->put('reauth.intended', $request->fullUrl());

            return redirect()->route('auth.reauth.show');
        }

        return $next($request);
    }
}
