<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::uuid(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('SyntheticPass!123'),
            'preferred_locale' => 'en',
            'onboarding_intent' => 'patient',
            'onboarding_completed_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->afterMaking(function (User $user): void {
            $user->role = User::ROLE_SUPER_ADMIN;
            $user->last_reauth_at = now();
        });
    }

    public function clinicianRole(): static
    {
        return $this->afterMaking(function (User $user): void {
            $user->role = User::ROLE_CLINICIAN;
        });
    }

    public function suspended(string $reason = 'Suspended in synthetic test'): static
    {
        return $this->afterMaking(function (User $user) use ($reason): void {
            $user->account_status = User::STATUS_SUSPENDED;
            $user->suspended_at = now();
            $user->suspended_reason = $reason;
        });
    }
}
