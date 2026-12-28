<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique('uq_billing_subscriptions_public_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plan_id');
            $table->string('status', 24)->default('free');
            $table->boolean('is_synthetic')->default(false);
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('source', 32)->default('bootstrap');
            $table->string('external_reference', 128)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('user_id', 'fk_billing_subscriptions_user')
                ->references('id')->on('identity.users')
                ->onDelete('cascade');

            $table->foreign('plan_id', 'fk_billing_subscriptions_plan')
                ->references('id')->on('billing.plans')
                ->onDelete('restrict');

            $table->index(['user_id', 'status'], 'idx_billing_subscriptions_user_status');
            $table->index(['status', 'current_period_end'], 'idx_billing_subscriptions_status_end');
        });

        DB::statement("ALTER TABLE billing.subscriptions ADD CONSTRAINT chk_billing_subscriptions_status CHECK (status IN ('free', 'pending', 'active', 'paused', 'canceled', 'expired'))");
        DB::statement("ALTER TABLE billing.subscriptions ADD CONSTRAINT chk_billing_subscriptions_source CHECK (source IN ('bootstrap', 'admin_internal', 'system', 'gateway_verified'))");
        DB::statement("CREATE UNIQUE INDEX uq_billing_subscriptions_one_current ON billing.subscriptions (user_id) WHERE status IN ('free', 'pending', 'active', 'paused')");
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.subscriptions');
    }
};
