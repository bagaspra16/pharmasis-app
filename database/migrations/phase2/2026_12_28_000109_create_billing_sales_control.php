<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('billing.sales_control',function(Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary();
            $table->boolean('enabled')->default(false);
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamp('provider_verified_at')->nullable();
            $table->string('deployment_fingerprint',64)->nullable();
            $table->timestamp('changed_at')->nullable();
        });
        DB::table('billing.sales_control')->insert(['id'=>1,'enabled'=>false,'revision'=>0]);
    }
    public function down(): void { Schema::dropIfExists('billing.sales_control'); }
};
