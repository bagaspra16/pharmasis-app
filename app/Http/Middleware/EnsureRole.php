<?php

namespace App\Http\Middleware;

use App\Services\Identity\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side role & credential gate. Always fails closed (403) and logs denials.
 * Supported tokens: 'patient', 'verified_clinician', 'super_admin'.
 */
class EnsureRole
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isActive()) {
            abort(403, 'Access denied.');
        }

        $allowed = false;
        foreach ($roles as $role) {
            if ($role === 'patient' && ($user->isPatient() || $user->isVerifiedClinician() || $user->isSuperAdmin())) {
                $allowed = true;
                break;
            }
            if ($role === 'verified_clinician' && $user->isVerifiedClinician()) {
                $allowed = true;
                break;
            }
            if ($role === 'super_admin' && $user->isSuperAdmin()) {
                $allowed = true;
                break;
            }
        }

        if (! $allowed) {
            $this->audit->record(
                'authz.role_denied',
                $user,
                $user,
                'denied',
                'route',
                $request->path(),
                ['required_roles' => $roles, 'actual_role' => $user->role]
            );

            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
