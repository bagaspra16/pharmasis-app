<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('billing.guest_trials',function(Blueprint $table){$table->char('trial_hash',64)->primary();$table->unsignedInteger('consumed')->default(0);$table->unsignedInteger('reserved')->default(0);$table->timestamp('last_seen_at');$table->timestamps();});
        DB::statement('ALTER TABLE billing.guest_trials ADD CONSTRAINT chk_guest_trials_nonnegative CHECK (consumed >= 0 AND reserved >= 0)');
        Schema::create('billing.guest_trial_operations',function(Blueprint $table){$table->id();$table->char('trial_hash',64);$table->char('operation_hash',64);$table->string('state',16);$table->timestamps();$table->foreign('trial_hash')->references('trial_hash')->on('billing.guest_trials')->cascadeOnDelete();$table->unique(['trial_hash','operation_hash'],'uq_guest_trial_operation');});
        DB::statement("ALTER TABLE billing.guest_trial_operations ADD CONSTRAINT chk_guest_trial_operation_state CHECK (state IN ('reserved','consumed','released'))");
    }
    public function down(): void {Schema::dropIfExists('billing.guest_trial_operations');Schema::dropIfExists('billing.guest_trials');}
};
