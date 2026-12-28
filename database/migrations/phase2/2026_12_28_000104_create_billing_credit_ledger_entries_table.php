<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.credit_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique('uq_billing_ledger_public_id');
            $table->unsignedBigInteger('credit_account_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->string('entry_type', 28);
            $table->string('status', 24)->default('settled');
            $table->string('feature_key', 64);
            $table->string('operation_key', 128);
            $table->unsignedBigInteger('parent_entry_id')->nullable();
            $table->bigInteger('units');
            $table->bigInteger('available_delta');
            $table->bigInteger('reserved_delta');
            $table->bigInteger('balance_after_available');
            $table->bigInteger('balance_after_reserved');
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('credit_account_id', 'fk_billing_ledger_account')
                ->references('id')->on('billing.credit_accounts')
                ->onDelete('restrict');

            $table->foreign('user_id', 'fk_billing_ledger_user')
                ->references('id')->on('identity.users')
                ->onDelete('cascade');

            $table->foreign('subscription_id', 'fk_billing_ledger_subscription')
                ->references('id')->on('billing.subscriptions')
                ->onDelete('set null');

            $table->foreign('parent_entry_id', 'fk_billing_ledger_parent')
                ->references('id')->on('billing.credit_ledger_entries')
                ->onDelete('restrict');

            $table->unique(['user_id', 'feature_key', 'operation_key', 'entry_type'], 'uq_billing_ledger_idempotency');
            $table->index(['user_id', 'created_at'], 'idx_billing_ledger_user_created');
            $table->index(['credit_account_id', 'created_at'], 'idx_billing_ledger_account_created');
            $table->index(['parent_entry_id', 'entry_type'], 'idx_billing_ledger_parent_type');
        });

        DB::statement("ALTER TABLE billing.credit_ledger_entries ADD CONSTRAINT chk_billing_ledger_entry_type CHECK (entry_type IN ('grant', 'period_reset', 'reserve', 'consume', 'release', 'refund', 'adjustment_credit', 'adjustment_debit', 'expiry'))");
        DB::statement("ALTER TABLE billing.credit_ledger_entries ADD CONSTRAINT chk_billing_ledger_status CHECK (status IN ('pending', 'settled', 'released', 'failed', 'reversed'))");
        DB::statement('ALTER TABLE billing.credit_ledger_entries ADD CONSTRAINT chk_billing_ledger_units_positive CHECK (units > 0)');
        DB::statement('ALTER TABLE billing.credit_ledger_entries ADD CONSTRAINT chk_billing_ledger_after_available_nonneg CHECK (balance_after_available >= 0)');
        DB::statement('ALTER TABLE billing.credit_ledger_entries ADD CONSTRAINT chk_billing_ledger_after_reserved_nonneg CHECK (balance_after_reserved >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.credit_ledger_entries');
    }
};
