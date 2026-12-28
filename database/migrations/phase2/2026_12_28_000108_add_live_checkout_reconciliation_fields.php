<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('billing.payment_orders',function(Blueprint $table) {
            $table->text('checkout_url')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_status_checked_at')->nullable();
            $table->string('review_reason',80)->nullable();
            $table->index(['provider','status','last_status_checked_at'],'idx_billing_live_reconcile');
        });
        // PostgreSQL enforces the one-payable-order-per-user invariant even
        // across multiple app workers. Sandbox fixtures are explicitly excluded.
        DB::statement("CREATE UNIQUE INDEX uq_billing_live_open_order ON billing.payment_orders (user_id) WHERE is_sandbox = false AND is_synthetic = false AND provider = 'midtrans_snap' AND status IN ('draft','pending')");
    }
    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS billing.uq_billing_live_open_order");
        Schema::table('billing.payment_orders',function(Blueprint $table) {
            $table->dropIndex('idx_billing_live_reconcile');
            $table->dropColumn(['checkout_url','activated_at','last_status_checked_at','review_reason']);
        });
    }
};
