<?php

namespace App\Services\Identity;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Public self-registration ALWAYS assigns the 'patient' role regardless of
     * any client-submitted role field. Clinician access requires separate human verification.
     */
    public function registerPatient(array $data): User
    {
        $email = strtolower(trim((string) $data['email']));
        $locale = $this->normalizeLocale((string) ($data['preferred_locale'] ?? 'en'));

        return DB::transaction(function () use ($data, $email, $locale): User {
            $user = new User([
                'name' => trim((string) $data['name']),
                'email' => $email,
                'password' => Hash::make((string) $data['password']),
                'preferred_locale' => $locale,
                'onboarding_intent' => null,
            ]);
            $user->public_id = (string) Str::uuid();
            $user->role = User::ROLE_PATIENT;
            $user->account_status = User::STATUS_ACTIVE;
            $user->session_version = 1;
            $user->save();

            $this->audit->record(
                'auth.registered',
                $user,
                $user,
                'allowed',
                'user',
                $user->public_id,
                ['role' => User::ROLE_PATIENT, 'preferred_locale' => $locale]
            );

            return $user;
        });
    }

    /**
     * Complete or skip onboarding. 'clinician' intent NEVER elevates users.role.
     */
    public function completeOnboarding(User $user, array $data, bool $skipped = false): User
    {
        $intent = ($data['onboarding_intent'] ?? 'patient') === 'clinician' ? 'clinician' : 'patient';
        $locale = $this->normalizeLocale((string) ($data['preferred_locale'] ?? $user->preferred_locale));

        $updates = [
            'preferred_locale' => $locale,
            'onboarding_intent' => $intent,
            'onboarding_completed_at' => now(),
        ];

        if (! $skipped && ! empty($data['name'])) {
            $updates['name'] = trim((string) $data['name']);
        }

        $user->fill($updates);
        $user->save();

        $this->audit->record(
            $skipped ? 'onboarding.skipped' : 'onboarding.completed',
            $user,
            $user,
            'allowed',
            'user',
            $user->public_id,
            ['intent' => $intent, 'preferred_locale' => $locale]
        );

        return $user;
    }

    /**
     * Suspend or reactivate a user account. Only active Super Admins may call this.
     * Suspending immediately bumps session_version so all stale sessions fail closed.
     */
    public function setAccountStatus(User $admin, User $target, string $status, string $reason): User
    {
        if (! $admin->isSuperAdmin()) {
            $this->audit->record('admin.user_status.denied', $admin, $target, 'denied', 'user', $target->public_id);
            throw new DomainException('Only an active Super Admin may change account status.');
        }

        if (! in_array($status, [User::STATUS_ACTIVE, User::STATUS_SUSPENDED], true)) {
            throw new DomainException('Invalid account status.');
        }

        if (trim($reason) === '') {
            throw new DomainException('A reason is required for account status changes.');
        }

        if ($admin->id === $target->id && $status === User::STATUS_SUSPENDED) {
            throw new DomainException('Super Admins cannot suspend their own account.');
        }

        if ($target->role === User::ROLE_SUPER_ADMIN && $status === User::STATUS_SUSPENDED) {
            $otherActiveAdmins = User::query()
                ->where('role', User::ROLE_SUPER_ADMIN)
                ->where('account_status', User::STATUS_ACTIVE)
                ->where('id', '!=', $target->id)
                ->count();

            if ($otherActiveAdmins < 1) {
                throw new DomainException('Cannot suspend the last active Super Admin.');
            }
        }

        return DB::transaction(function () use ($admin, $target, $status, $reason): User {
            $previous = $target->account_status;
            $target->account_status = $status;

            if ($status === User::STATUS_SUSPENDED) {
                $target->suspended_at = now();
                $target->suspended_reason = trim($reason);
                $target->session_version = $target->session_version + 1;
            } else {
                $target->suspended_at = null;
                $target->suspended_reason = null;
            }

            $target->save();

            $this->audit->record(
                $status === User::STATUS_SUSPENDED ? 'admin.user_suspended' : 'admin.user_reactivated',
                $admin,
                $target,
                'allowed',
                'user',
                $target->public_id,
                ['previous_status' => $previous, 'new_status' => $status, 'reason' => trim($reason)]
            );

            return $target;
        });
    }

    /**
     * Protected CLI/operational seed for Super Admin accounts. Never exposed via HTTP sign-up.
     */
    public function createSuperAdmin(string $name, string $email, string $password): User
    {
        $normalizedEmail = strtolower(trim($email));

        return DB::transaction(function () use ($name, $normalizedEmail, $password): User {
            $user = new User([
                'name' => trim($name),
                'email' => $normalizedEmail,
                'password' => Hash::make($password),
                'preferred_locale' => 'en',
                'onboarding_intent' => 'patient',
                'onboarding_completed_at' => now(),
            ]);
            $user->public_id = (string) Str::uuid();
            $user->email_verified_at = now();
            $user->role = User::ROLE_SUPER_ADMIN;
            $user->account_status = User::STATUS_ACTIVE;
            $user->session_version = 1;
            $user->save();

            $this->audit->record(
                'ops.super_admin_created',
                null,
                $user,
                'allowed',
                'user',
                $user->public_id,
                ['channel' => 'cli']
            );

            return $user;
        });
    }

    public function normalizeLocale(string $locale): string
    {
        $supported = config('pharmasis_identity.locales', ['en']);

        return in_array($locale, $supported, true) ? $locale : 'en';
    }
}
