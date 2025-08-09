<?php

namespace Asnec\Raa\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\Tarification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PrestationTarification extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'prestation_tarification';

    protected $guarded = [];

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function tarification(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tarification::class, 'tarification_id');
    }
}
