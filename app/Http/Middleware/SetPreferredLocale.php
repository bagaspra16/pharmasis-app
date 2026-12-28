<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reuses the existing Pharmasis `pharmasis_lang` cookie so server-rendered
 * pages and client-side PharmasisI18n share one canonical locale source.
 */
class SetPreferredLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('pharmasis_identity.locales', ['en']);
        $queryLocale = strtolower(trim((string) $request->query('lang', '')));
        $cookieLocale = strtolower(trim((string) $request->cookie('pharmasis_lang', '')));
        $sessionLocale = $request->hasSession() ? strtolower(trim((string) $request->session()->get('pharmasis_lang', ''))) : '';
        $userLocale = strtolower(trim((string) ($request->user()?->preferred_locale ?? '')));

        $resolved = null;
        if (in_array($queryLocale, $supported, true)) {
            $resolved = $queryLocale;
            Cookie::queue(Cookie::make('pharmasis_lang', $resolved, 60 * 24 * 365, '/', null, null, false, false, 'Lax'));
            if ($request->hasSession()) {
                $request->session()->put('pharmasis_lang', $resolved);
            }
        } elseif (in_array($cookieLocale, $supported, true)) {
            $resolved = $cookieLocale;
        } elseif (in_array($sessionLocale, $supported, true)) {
            $resolved = $sessionLocale;
        } elseif (in_array($userLocale, $supported, true)) {
            $resolved = $userLocale;
        }

        if ($resolved !== null) {
            app()->setLocale($resolved);
        }

        return $next($request);
    }
}
