<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMediCheckPerspective
{
    public function handle(Request $request, Closure $next): Response
    {
        $clinical = $request->routeIs('medicheck.analyze')
            || $request->input('role') === 'doctor'
            || $request->input('perspective') === 'doctor';

        if ($clinical && !($request->user()?->canViewClinicianReports() ?? false)) {
            return response()->json([
                'error' => 'Clinical report access requires a verified clinician or super admin account.',
                'code' => 'clinical_access_denied',
            ], 403)->header('Cache-Control', 'private, no-store');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
