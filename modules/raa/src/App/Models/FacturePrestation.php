<?php

namespace Asnec\Raa\App\Models;

use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FacturePrestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'facture_prestations';

    protected $guarded = [];

    public function facture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function taxes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestationTaxe::class, 'facture_prestation_id');
    }

    public function taxesParentes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestationTaxe::class, 'facture_prestation_id')
            ->where('is_parent', true);
    }
}
