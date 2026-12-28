<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Identity\AccountService;
use Illuminate\Console\Command;

/**
 * Protected operational CLI path for creating a Super Admin account.
 * Super Admin is NEVER available via public sign-up.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'pharmasis:create-super-admin {--email= : Super Admin email address} {--name= : Full name}';

    protected $description = 'Create a Super Admin account through the protected operational CLI (invite/seed only).';

    public function handle(AccountService $accounts): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Full name'));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Email address'))));

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Valid name and email address are required.');

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('An account with that email already exists.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (min 12 characters, input hidden)');
        if (strlen($password) < 12) {
            $this->error('Password must be at least 12 characters.');

            return self::FAILURE;
        }

        $confirm = (string) $this->secret('Confirm password');
        if (! hash_equals($password, $confirm)) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $user = $accounts->createSuperAdmin($name, $email, $password);

        $this->info("Super Admin created (public_id: {$user->public_id}). Enable MFA and complete privacy/legal governance before production use.");

        return self::SUCCESS;
    }
}
