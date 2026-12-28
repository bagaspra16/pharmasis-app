<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.usage_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique('uq_billing_usage_public_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('ledger_entry_id')->nullable();
            $table->string('feature_key', 64);
            $table->string('provider', 32)->default('groq');
            $table->string('model_id', 80)->nullable();
            $table->integer('input_tokens')->nullable();
            $table->integer('output_tokens')->nullable();
            $table->integer('total_tokens')->nullable();
            $table->integer('units')->default(0);
            $table->string('outcome', 32);
            $table->string('enforcement_mode', 16)->default('shadow');
            $table->bigInteger('estimated_cost_minor')->nullable();
            $table->char('cost_currency', 3)->nullable();
            $table->string('rate_version', 32)->nullable();
            $table->boolean('is_synthetic')->default(false);
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id', 'fk_billing_usage_user')
                ->references('id')->on('identity.users')
                ->onDelete('set null');

            $table->foreign('ledger_entry_id', 'fk_billing_usage_ledger_entry')
                ->references('id')->on('billing.credit_ledger_entries')
                ->onDelete('set null');

            $table->index(['user_id', 'occurred_at'], 'idx_billing_usage_user_occurred');
            $table->index(['feature_key', 'outcome', 'occurred_at'], 'idx_billing_usage_feature_outcome');
        });

        DB::statement("ALTER TABLE billing.usage_events ADD CONSTRAINT chk_billing_usage_outcome CHECK (outcome IN ('allowed', 'completed', 'failed', 'canceled', 'released', 'bypassed_admin', 'shadow_recorded', 'denied_quota', 'essential_free'))");
        DB::statement("ALTER TABLE billing.usage_events ADD CONSTRAINT chk_billing_usage_enforcement_mode CHECK (enforcement_mode IN ('off', 'shadow', 'enforced'))");
        DB::statement('ALTER TABLE billing.usage_events ADD CONSTRAINT chk_billing_usage_tokens_nonneg CHECK ((input_tokens IS NULL OR input_tokens >= 0) AND (output_tokens IS NULL OR output_tokens >= 0) AND (total_tokens IS NULL OR total_tokens >= 0))');
        DB::statement('ALTER TABLE billing.usage_events ADD CONSTRAINT chk_billing_usage_units_nonneg CHECK (units >= 0)');
        DB::statement('ALTER TABLE billing.usage_events ADD CONSTRAINT chk_billing_usage_cost_nonneg CHECK (estimated_cost_minor IS NULL OR estimated_cost_minor >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.usage_events');
    }
};
