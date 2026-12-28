<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stage 2B / Phase 3 provider-independent payment design tables (inactive stub only).
        Schema::create('billing.payment_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique('uq_billing_payment_orders_public_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plan_id');
            $table->string('provider', 32)->default('midtrans_snap');
            $table->string('merchant_order_id', 96)->unique('uq_billing_payment_orders_merchant_id');
            $table->string('provider_transaction_id', 128)->nullable()->unique('uq_billing_payment_orders_provider_tx');
            $table->bigInteger('amount_minor');
            $table->char('currency', 3)->default('IDR');
            $table->string('status', 28)->default('draft');
            $table->boolean('is_sandbox')->default(true);
            $table->boolean('is_synthetic')->default(false);
            $table->string('idempotency_key', 128)->unique('uq_billing_payment_orders_idempotency');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id', 'fk_billing_payment_orders_user')
                ->references('id')->on('identity.users')
                ->onDelete('restrict');

            $table->foreign('plan_id', 'fk_billing_payment_orders_plan')
                ->references('id')->on('billing.plans')
                ->onDelete('restrict');

            $table->index(['user_id', 'status'], 'idx_billing_payment_orders_user_status');
        });

        DB::statement("ALTER TABLE billing.payment_orders ADD CONSTRAINT chk_billing_payment_orders_provider CHECK (provider IN ('midtrans_snap', 'xendit', 'paypal', 'stub'))");
        DB::statement('ALTER TABLE billing.payment_orders ADD CONSTRAINT chk_billing_payment_orders_amount_pos CHECK (amount_minor > 0)');
        DB::statement("ALTER TABLE billing.payment_orders ADD CONSTRAINT chk_billing_payment_orders_currency_upper CHECK (currency = UPPER(currency))");
        DB::statement("ALTER TABLE billing.payment_orders ADD CONSTRAINT chk_billing_payment_orders_status CHECK (status IN ('draft', 'pending', 'paid', 'failed', 'expired', 'canceled', 'refund_pending', 'refunded', 'chargeback'))");

        Schema::create('billing.webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('event_id', 160);
            $table->string('merchant_order_id', 96)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('processing_status', 32)->default('received');
            $table->char('payload_sha256', 64);
            $table->string('error_code', 64)->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();

            $table->unique(['provider', 'event_id'], 'uq_billing_webhook_provider_event');
            $table->index(['merchant_order_id', 'received_at'], 'idx_billing_webhook_order_received');
        });

        DB::statement("ALTER TABLE billing.webhook_events ADD CONSTRAINT chk_billing_webhook_status CHECK (processing_status IN ('received', 'verified', 'processed', 'ignored_duplicate', 'rejected_signature', 'rejected_mismatch', 'failed'))");

        Schema::create('billing.outbox_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique('uq_billing_outbox_public_id');
            $table->string('event_type', 80);
            $table->string('aggregate_type', 48);
            $table->string('aggregate_id', 96);
            $table->jsonb('payload');
            $table->string('status', 24)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->useCurrent();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'available_at'], 'idx_billing_outbox_status_available');
        });

        DB::statement("ALTER TABLE billing.outbox_events ADD CONSTRAINT chk_billing_outbox_status CHECK (status IN ('pending', 'processing', 'sent', 'failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.outbox_events');
        Schema::dropIfExists('billing.webhook_events');
        Schema::dropIfExists('billing.payment_orders');
    }
};
