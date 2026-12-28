<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ops.ai_conversation_turns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_user_id');
            $table->string('scope', 40);
            $table->text('question');
            $table->text('answer');
            $table->string('locale', 10);
            $table->string('source', 24);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('owner_user_id','fk_ops_ai_turn_owner')->references('id')->on('identity.users')->cascadeOnDelete();
            $table->index(['owner_user_id','scope','id'],'idx_ops_ai_turn_owner_scope');
        });
        DB::statement("ALTER TABLE ops.ai_conversation_turns ADD CONSTRAINT chk_ops_ai_turn_scope CHECK (scope = 'admin_operations')");
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.ai_conversation_turns');
    }
};
