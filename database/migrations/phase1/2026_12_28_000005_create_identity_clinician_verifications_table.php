<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.clinician_verifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('clinician_profile_id');
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->string('verification_source', 64);
            $table->string('source_issuer', 255)->nullable();
            $table->string('evidence_ref', 255)->nullable();
            $table->string('credential_scope', 255)->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->date('review_due_at')->nullable();
            $table->boolean('primary_source_confirmed')->default(false);
            $table->unsignedBigInteger('reviewer_user_id')->nullable();
            $table->text('decision_reason')->nullable();
            $table->boolean('is_synthetic')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('clinician_profile_id', 'fk_identity_verifications_profile')
                ->references('id')->on('identity.clinician_profiles')
                ->onDelete('cascade');

            $table->foreign('reviewer_user_id', 'fk_identity_verifications_reviewer')
                ->references('id')->on('identity.users')
                ->onDelete('set null');

            $table->index(['clinician_profile_id', 'created_at'], 'idx_identity_verifications_profile_created');
        });

        DB::statement("ALTER TABLE identity.clinician_verifications ADD CONSTRAINT chk_identity_verifications_prev_status CHECK (previous_status IS NULL OR previous_status IN ('draft', 'pending', 'needs_information', 'verified', 'rejected', 'expired', 'suspended', 'revoked'))");
        DB::statement("ALTER TABLE identity.clinician_verifications ADD CONSTRAINT chk_identity_verifications_new_status CHECK (new_status IN ('draft', 'pending', 'needs_information', 'verified', 'rejected', 'expired', 'suspended', 'revoked'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.clinician_verifications');
    }
};
