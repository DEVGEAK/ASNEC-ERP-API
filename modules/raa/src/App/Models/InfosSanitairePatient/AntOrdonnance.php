<?php

namespace Asnec\Raa\App\Models\InfosSanitairePatient;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AntOrdonnance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ant_ordonances";

    public $guarded = [];
    public function antecedent()
    {
        return $this->belongsTo(Antecedent::class, "ant_antecedent_id");
    }

    public function prestation()
    {
        return $this->belongsTo(Prestation::class, "prestation_id");
    }
}
