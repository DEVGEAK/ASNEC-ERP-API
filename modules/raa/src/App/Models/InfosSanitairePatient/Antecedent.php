<?php

namespace Asnec\Raa\App\Models\InfosSanitairePatient;

use Asnec\Referentiels\App\Models\AntecedentType;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Antecedent extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ant_antecedents";

    protected $guarded = [];

    public function ant_ordonances()
    {
        return $this->hasMany(AntOrdonnance::class, "ant_antecedent_id");
    }

    public function antecedent()
    {
        return $this->hasMany(AntOrdonnance::class, "ant_antecedent_id");
    }

    public function infors_sanitaire()
    {
        return $this->belongsTo(InformationSanitaire::class, "informations_sanitaire_id");
    }

    public function antecedent_type()
    {
        return $this->belongsTo(AntecedentType::class, "ant_type_id");
    }

    public function prestation()
    {
        return $this->belongsTo(Prestation::class, "prestation_id");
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
