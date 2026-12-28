<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.credit_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique('uq_billing_credit_accounts_user');
            $table->bigInteger('available_units')->default(0);
            $table->bigInteger('reserved_units')->default(0);
            $table->bigInteger('lifetime_granted_units')->default(0);
            $table->bigInteger('lifetime_consumed_units')->default(0);
            $table->timestamp('period_start');
            $table->timestamp('period_end')->nullable();
            $table->timestamp('last_reconciled_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id', 'fk_billing_credit_accounts_user')
                ->references('id')->on('identity.users')
                ->onDelete('cascade');
        });

        DB::statement('ALTER TABLE billing.credit_accounts ADD CONSTRAINT chk_billing_credit_accounts_available_nonneg CHECK (available_units >= 0)');
        DB::statement('ALTER TABLE billing.credit_accounts ADD CONSTRAINT chk_billing_credit_accounts_reserved_nonneg CHECK (reserved_units >= 0)');
        DB::statement('ALTER TABLE billing.credit_accounts ADD CONSTRAINT chk_billing_credit_accounts_granted_nonneg CHECK (lifetime_granted_units >= 0)');
        DB::statement('ALTER TABLE billing.credit_accounts ADD CONSTRAINT chk_billing_credit_accounts_consumed_nonneg CHECK (lifetime_consumed_units >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.credit_accounts');
    }
};
