<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientPersonalization extends Model
{
    protected $table='clinical.patient_personalizations';
    protected $fillable=['user_id','preferences','consented_at','consent_version'];
    protected $hidden=['preferences','user_id'];
    protected $casts=['preferences'=>'encrypted:array','consented_at'=>'datetime'];
}
