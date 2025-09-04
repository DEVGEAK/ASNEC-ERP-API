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

    protected static function newFactory()
    {
        return \Asnec\Referentiels\database\factories\TarificationFactory::new();
    }

    public function version_tarification(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(VersionTarification::class, 'version_tarification_id')->withTrashed();
    }

    public function prestations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Prestation::class, 'prestation_tarification',
            'tarification_id', 'prestation_id')->withPivot('status', 'type_tarif');
    }

    public function prestation_tarifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PrestationTarification::class);
    }
}
