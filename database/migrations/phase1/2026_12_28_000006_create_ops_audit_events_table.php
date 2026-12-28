<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ops.audit_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->string('event_type', 80);
            $table->string('entity_type', 80)->nullable();
            $table->string('entity_id', 100)->nullable();
            $table->string('outcome', 32)->default('allowed');
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('actor_user_id', 'fk_ops_audit_actor_user')
                ->references('id')->on('identity.users')
                ->onDelete('set null');

            $table->foreign('target_user_id', 'fk_ops_audit_target_user')
                ->references('id')->on('identity.users')
                ->onDelete('set null');

            $table->index(['event_type', 'created_at'], 'idx_ops_audit_event_created');
            $table->index(['target_user_id', 'created_at'], 'idx_ops_audit_target_created');
            $table->index(['actor_user_id', 'created_at'], 'idx_ops_audit_actor_created');
        });

        DB::statement("ALTER TABLE ops.audit_events ADD CONSTRAINT chk_ops_audit_outcome CHECK (outcome IN ('allowed', 'denied', 'failed', 'info'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.audit_events');
    }
};
