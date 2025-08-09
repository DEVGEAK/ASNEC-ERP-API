<?php

namespace Asnec\Raa\App\Models;

use Asnec\Raa\App\Models\InfosSanitairePatient\Antecedent;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AntecedentOrdonnance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ant_ordonances';

    protected $guarded = [];

    public function antecedent()
    {
        return $this->belongsTo(Antecedent::class, "antecedent_id");
    }

    public function prestation()
    {
        return $this->belongsTo(Prestation::class, "prestation_id");
    }
}
