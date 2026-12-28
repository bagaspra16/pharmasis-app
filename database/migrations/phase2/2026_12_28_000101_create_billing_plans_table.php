<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 48);
            $table->unsignedInteger('version')->default(1);
            $table->string('name_key', 100);
            $table->char('currency', 3)->default('IDR');
            $table->string('billing_interval', 24)->default('monthly');
            $table->bigInteger('price_minor')->nullable();
            $table->boolean('is_preview')->default(true);
            $table->boolean('is_purchasable')->default(false);
            $table->boolean('is_internal')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('monthly_credit_allowance')->default(0);
            $table->unsignedInteger('fair_use_rpm')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->unique(['code', 'version'], 'uq_billing_plans_code_version');
            $table->index(['is_active', 'is_internal'], 'idx_billing_plans_active_internal');
        });

        DB::statement("ALTER TABLE billing.plans ADD CONSTRAINT chk_billing_plans_interval CHECK (billing_interval IN ('none', 'monthly', 'annual'))");
        DB::statement('ALTER TABLE billing.plans ADD CONSTRAINT chk_billing_plans_price_nonneg CHECK (price_minor IS NULL OR price_minor >= 0)');
        DB::statement("ALTER TABLE billing.plans ADD CONSTRAINT chk_billing_plans_currency_upper CHECK (currency = UPPER(currency))");

        Schema::create('billing.plan_entitlements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->string('feature_key', 64);
            $table->boolean('is_enabled')->default(false);
            $table->unsignedInteger('credit_cost')->default(0);
            $table->boolean('is_essential_free')->default(false);
            $table->unsignedInteger('period_limit')->nullable();
            $table->timestamps();

            $table->foreign('plan_id', 'fk_billing_entitlements_plan')
                ->references('id')->on('billing.plans')
                ->onDelete('cascade');

            $table->unique(['plan_id', 'feature_key'], 'uq_billing_entitlements_plan_feature');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.plan_entitlements');
        Schema::dropIfExists('billing.plans');
    }
};
