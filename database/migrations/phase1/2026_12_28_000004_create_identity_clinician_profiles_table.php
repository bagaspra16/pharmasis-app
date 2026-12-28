<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.clinician_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('legal_name');
            $table->string('profession', 64);
            $table->string('specialization', 120)->nullable();
            $table->string('jurisdiction', 16)->default('ID');
            $table->string('str_number', 100)->nullable();
            $table->string('str_reference', 255)->nullable();
            $table->boolean('str_is_lifetime')->default(false);
            $table->date('str_expires_at')->nullable();
            $table->string('sip_number', 100)->nullable();
            $table->string('sip_reference', 255)->nullable();
            $table->string('sip_practice_location', 255)->nullable();
            $table->string('sip_scope', 255)->nullable();
            $table->date('sip_expires_at')->nullable();
            $table->string('institution_name', 255)->nullable();
            $table->string('institution_confirmation_ref', 255)->nullable();
            $table->string('verification_status', 32)->default('draft');
            $table->date('review_due_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->unsignedBigInteger('verified_by_user_id')->nullable();
            $table->text('status_reason')->nullable();
            $table->boolean('is_synthetic')->default(false);
            $table->timestamps();

            $table->foreign('user_id', 'fk_identity_clinician_profiles_user')
                ->references('id')->on('identity.users')
                ->onDelete('cascade');

            $table->foreign('verified_by_user_id', 'fk_identity_clinician_profiles_verifier')
                ->references('id')->on('identity.users')
                ->onDelete('set null');

            $table->index(['verification_status', 'jurisdiction'], 'idx_identity_clinician_status_jurisdiction');
            $table->index('review_due_at', 'idx_identity_clinician_review_due');
        });

        DB::statement("ALTER TABLE identity.clinician_profiles ADD CONSTRAINT chk_identity_clinician_status CHECK (verification_status IN ('draft', 'pending', 'needs_information', 'verified', 'rejected', 'expired', 'suspended', 'revoked'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.clinician_profiles');
    }
};
