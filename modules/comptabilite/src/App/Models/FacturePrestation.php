<?php

namespace Asnec\Comptabilite\App\Models;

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

    /**
     * Relation avec les taxes de la prestation
     */
    public function taxes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestationTaxe::class, 'facture_prestation_id');
    }

    /**
     * Relation avec les taxes parentes uniquement
     */
    public function taxesParentes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestationTaxe::class, 'facture_prestation_id')
            ->where('is_parent', true);
    }

    /**
     * Relation avec le compte comptable sélectionné
     */
    public function compteComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_comptable_id');
    }
}

