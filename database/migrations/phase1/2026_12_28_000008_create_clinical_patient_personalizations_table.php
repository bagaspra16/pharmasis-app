<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinical.patient_personalizations', function(Blueprint $table){
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->text('preferences');
            $table->timestamp('consented_at');
            $table->string('consent_version',24);
            $table->timestamps();
            $table->foreign('user_id','fk_patient_personalization_user')->references('id')->on('identity.users')->cascadeOnDelete();
        });
    }
    public function down(): void { Schema::dropIfExists('clinical.patient_personalizations');}
};
