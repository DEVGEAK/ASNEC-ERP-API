<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Raa\App\Models\PrestationTarification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tarification extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function prestations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Prestation::class, 'prestation_tarification',
            'tarification_id', 'prestation_id')->withPivot('is_active');
    }

    public function prestation_tarifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PrestationTarification::class);
    }
}
