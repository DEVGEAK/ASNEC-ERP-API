<?php

namespace Asnec\Raa\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssurancePrestation extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'assurance_prestations';

    protected $guarded = [];

    public function assurance(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Assurance::class, 'assurance_id');
    }

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }
}
