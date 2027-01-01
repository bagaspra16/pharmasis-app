<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing.guest_trials', function (Blueprint $table) {
            $table->unsignedBigInteger('observed_actions')->default(0);
            $table->timestamp('authenticated_at')->nullable();
            $table->index(['authenticated_at', 'last_seen_at'], 'idx_guest_trial_auth_seen');
        });
    }

    public function down(): void
    {
        Schema::table('billing.guest_trials', function (Blueprint $table) {
            $table->dropIndex('idx_guest_trial_auth_seen');
            $table->dropColumn(['observed_actions', 'authenticated_at']);
        });
    }
};
