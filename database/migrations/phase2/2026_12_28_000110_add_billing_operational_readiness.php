<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::table('billing.sales_control',function(Blueprint $table){
            $table->timestamp('attested_at')->nullable();
            $table->string('attestation_fingerprint',64)->nullable();
            $table->timestamp('metering_started_at')->nullable();
        });
    }
    public function down():void {
        Schema::table('billing.sales_control',fn(Blueprint $table)=>$table->dropColumn(['attested_at','attestation_fingerprint','metering_started_at']));
    }
};
