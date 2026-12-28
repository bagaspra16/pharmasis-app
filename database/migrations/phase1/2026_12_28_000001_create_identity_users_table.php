<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.users', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('role', 32)->default('patient');
            $table->string('account_status', 32)->default('active');
            $table->string('preferred_locale', 10)->default('en');
            $table->string('onboarding_intent', 32)->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->boolean('mfa_enabled')->default(false);
            $table->timestamp('mfa_confirmed_at')->nullable();
            $table->timestamp('last_reauth_at')->nullable();
            $table->integer('session_version')->default(1);
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspended_reason')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['role', 'account_status'], 'idx_identity_users_role_status');
        });

        DB::statement("ALTER TABLE identity.users ADD CONSTRAINT chk_identity_users_role CHECK (role IN ('patient', 'clinician', 'super_admin'))");
        DB::statement("ALTER TABLE identity.users ADD CONSTRAINT chk_identity_users_account_status CHECK (account_status IN ('active', 'suspended'))");
        DB::statement("ALTER TABLE identity.users ADD CONSTRAINT chk_identity_users_onboarding_intent CHECK (onboarding_intent IS NULL OR onboarding_intent IN ('patient', 'clinician'))");
        DB::statement('CREATE UNIQUE INDEX idx_identity_users_email_lower ON identity.users (LOWER(email))');
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.users');
    }
};
