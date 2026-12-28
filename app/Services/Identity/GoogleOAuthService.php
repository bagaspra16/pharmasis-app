<?php

namespace App\Services\Identity;

use App\Models\AuthIdentity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Minimal Google OAuth 2.0 / OIDC integration using Laravel HTTP client.
 * - Does NOT store provider access/refresh/ID tokens.
 * - Requires verified email and unique provider subject ('sub').
 * - Never auto-links by email alone to an existing password account.
 * - Can be cleanly faked/mocked in tests via Http::fake() or subclassing.
 */
class GoogleOAuthService
{
    public function __construct(private AuditLogger $audit) {}

    public function isConfigured(): bool
    {
        return (bool) config('services.google_oauth.enabled', false)
            && trim((string) config('services.google_oauth.client_id', '')) !== ''
            && trim((string) config('services.google_oauth.client_secret', '')) !== '';
    }

    public function buildAuthorizationUrl(string $state, string $redirectUrl): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google sign-in is not configured in this environment.');
        }

        $query = http_build_query([
            'client_id' => config('services.google_oauth.client_id'),
            'redirect_uri' => $redirectUrl,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $query;
    }

    /**
     * Exchange an authorization code for a verified Google identity profile.
     *
     * @return array{subject: string, email: string, email_verified: bool, name: string}
     */
    public function fetchProfileFromCode(string $code, string $redirectUrl): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google sign-in is not configured in this environment.');
        }

        $tokenResponse = Http::asForm()
            ->timeout(8)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('services.google_oauth.client_id'),
                'client_secret' => config('services.google_oauth.client_secret'),
                'redirect_uri' => $redirectUrl,
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->ok()) {
            throw new RuntimeException('Google token exchange failed.');
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('Google token response was incomplete.');
        }

        $userResponse = Http::withToken($accessToken)
            ->timeout(8)
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (! $userResponse->ok()) {
            throw new RuntimeException('Unable to verify Google account details.');
        }

        $sub = trim((string) $userResponse->json('sub', ''));
        $email = strtolower(trim((string) $userResponse->json('email', '')));
        $emailVerified = filter_var($userResponse->json('email_verified', false), FILTER_VALIDATE_BOOL);
        $name = trim((string) $userResponse->json('name', '')) ?: 'Pharmasis User';

        if ($sub === '' || $email === '' || ! $emailVerified) {
            throw new RuntimeException('Google account must have a unique verified email.');
        }

        return [
            'subject' => $sub,
            'email' => $email,
            'email_verified' => true,
            'name' => $name,
        ];
    }

    /**
     * Resolve login or authenticated account linking from a verified Google profile.
     *
     * @param  array{subject: string, email: string, email_verified: bool, name: string}  $profile
     * @return array{user: User, linked_new: bool, created_new: bool}
     */
    public function resolveOrLink(array $profile, ?User $authenticatedUser = null): array
    {
        if (empty($profile['subject']) || empty($profile['email']) || empty($profile['email_verified'])) {
            throw new RuntimeException('Verified provider subject and email are required.');
        }

        $subject = (string) $profile['subject'];
        $email = strtolower(trim((string) $profile['email']));
        $name = trim((string) ($profile['name'] ?? 'Pharmasis User'));

        return DB::transaction(function () use ($subject, $email, $name, $authenticatedUser): array {
            $existingLink = AuthIdentity::query()
                ->where('provider', AuthIdentity::PROVIDER_GOOGLE)
                ->where('provider_subject', $subject)
                ->first();

            // Privileged admin identities are local-password-only. Never link,
            // upgrade, or authenticate a privileged account via a Google subject.
            if ($authenticatedUser?->role === User::ROLE_SUPER_ADMIN ||
                ($existingLink !== null && $existingLink->user?->role === User::ROLE_SUPER_ADMIN)) {
                throw new RuntimeException('Super admin accounts use dedicated password sign-in and cannot link Google.');
            }

            // Case 1: Authenticated user explicitly linking Google to their own account
            if ($authenticatedUser !== null) {
                if ($existingLink !== null && $existingLink->user_id !== $authenticatedUser->id) {
                    $this->audit->record(
                        'auth.google.link_conflict',
                        $authenticatedUser,
                        null,
                        'denied',
                        'auth_identity',
                        $existingLink->id
                    );
                    throw new RuntimeException('This Google account is already linked to another Pharmasis account.');
                }

                if ($existingLink !== null) {
                    $existingLink->update(['last_used_at' => now()]);

                    return ['user' => $authenticatedUser, 'linked_new' => false, 'created_new' => false];
                }

                $alreadyLinkedDifferent = AuthIdentity::query()
                    ->where('user_id', $authenticatedUser->id)
                    ->where('provider', AuthIdentity::PROVIDER_GOOGLE)
                    ->exists();

                if ($alreadyLinkedDifferent) {
                    throw new RuntimeException('A different Google account is already linked to your profile. Disconnect it first.');
                }

                AuthIdentity::query()->create([
                    'user_id' => $authenticatedUser->id,
                    'provider' => AuthIdentity::PROVIDER_GOOGLE,
                    'provider_subject' => $subject,
                    'provider_email' => $email,
                    'provider_email_verified' => true,
                    'linked_at' => now(),
                    'last_used_at' => now(),
                ]);

                $this->audit->record(
                    'auth.google.linked',
                    $authenticatedUser,
                    $authenticatedUser,
                    'allowed',
                    'user',
                    $authenticatedUser->public_id
                );

                return ['user' => $authenticatedUser, 'linked_new' => true, 'created_new' => false];
            }

            // Case 2: Unauthenticated sign-in with an already-linked Google subject
            if ($existingLink !== null) {
                $user = $existingLink->user;
                $existingLink->update(['last_used_at' => now(), 'provider_email' => $email]);

                $this->audit->record(
                    'auth.google.login',
                    $user,
                    $user,
                    'allowed',
                    'user',
                    $user->public_id
                );

                return ['user' => $user, 'linked_new' => false, 'created_new' => false];
            }

            // Case 3: Email collides with an existing local account — NEVER auto-link!
            $emailCollision = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->exists();

            if ($emailCollision) {
                $this->audit->record(
                    'auth.google.email_collision_blocked',
                    null,
                    null,
                    'denied',
                    'user',
                    null,
                    ['reason' => 'existing_email_requires_authenticated_link']
                );
                throw new RuntimeException('An account with this email already exists. Sign in with your password first, then link Google from Account Settings.');
            }

            $preferredLocale = $this->normalizeLocale((string) (request()->cookie('pharmasis_lang') ?: session('pharmasis_lang', app()->getLocale())));

            // Case 4: New patient account via verified Google identity
            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => null,
                'preferred_locale' => $preferredLocale,
            ]);
            $user->public_id = (string) Str::uuid();
            $user->email_verified_at = now();
            $user->role = User::ROLE_PATIENT;
            $user->account_status = User::STATUS_ACTIVE;
            $user->save();

            AuthIdentity::query()->create([
                'user_id' => $user->id,
                'provider' => AuthIdentity::PROVIDER_GOOGLE,
                'provider_subject' => $subject,
                'provider_email' => $email,
                'provider_email_verified' => true,
                'linked_at' => now(),
                'last_used_at' => now(),
            ]);

            $this->audit->record(
                'auth.google.registered',
                $user,
                $user,
                'allowed',
                'user',
                $user->public_id
            );

            return ['user' => $user, 'linked_new' => true, 'created_new' => true];
        });
    }

    public function disconnect(User $user): bool
    {
        if ($user->password === null) {
            throw new RuntimeException('Set a password before disconnecting your only sign-in method.');
        }

        $deleted = AuthIdentity::query()
            ->where('user_id', $user->id)
            ->where('provider', AuthIdentity::PROVIDER_GOOGLE)
            ->delete();

        if ($deleted > 0) {
            $this->audit->record(
                'auth.google.unlinked',
                $user,
                $user,
                'allowed',
                'user',
                $user->public_id
            );
        }

        return $deleted > 0;
    }

    private function normalizeLocale(string $locale): string
    {
        $supported = config('pharmasis_identity.locales', ['en']);

        return in_array($locale, $supported, true) ? $locale : 'en';
    }
}
