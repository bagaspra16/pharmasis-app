<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.auth_identities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('provider', 32);
            $table->string('provider_subject', 255);
            $table->string('provider_email')->nullable();
            $table->boolean('provider_email_verified')->default(false);
            $table->timestamp('linked_at');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id', 'fk_identity_auth_identities_user')
                ->references('id')->on('identity.users')
                ->onDelete('cascade');

            $table->unique(['provider', 'provider_subject'], 'uq_identity_auth_provider_subject');
            $table->unique(['user_id', 'provider'], 'uq_identity_auth_user_provider');
        });

        DB::statement("ALTER TABLE identity.auth_identities ADD CONSTRAINT chk_identity_auth_provider CHECK (provider IN ('google'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.auth_identities');
    }
};
