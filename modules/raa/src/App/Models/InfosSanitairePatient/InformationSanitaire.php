<?php

namespace Asnec\Raa\App\Models\InfosSanitairePatient;

use Asnec\Raa\App\Models\Patient;
use Asnec\Referentiels\App\Models\AntecedentType;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InformationSanitaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "informations_sanitaires";

    protected $guarded = [];

    public function pb_mobilites()
    {
        return $this->hasMany(PbMobilite::class, "informations_sanitaire_id");
    }

    public function vaccinations()
    {
        return $this->hasMany(AntVaccination::class, "informations_sanitaire_id");
    }

    public function pb_sensoriels()
    {
        return $this->hasMany(PbSensoriel::class, "informations_sanitaire_id");
    }

    public function habitude_vies()
    {
        return $this->hasMany(HabitudeVie::class, "informations_sanitaire_id");
    }

    public function antecedents()
    {
        return $this->hasMany(Antecedent::class, "informations_sanitaire_id");
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, "patient_id");
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }
}
