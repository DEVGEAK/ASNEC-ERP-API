<?php

namespace Asnec\Raa\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Facture extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'factures';

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function reductions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reduction::class, 'facture_id');
    }

    public function reception(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Reception::class, 'reception_id');
    }

    public function prestations()
    {
        return $this->belongsToMany(Prestation::class, 'facture_prestations', 'facture_id', 'prestation_id')
            //->withPivot('quantite', 'prix_unitaire', 'montant', 'created_at', 'updated_at')
            ->withTimestamps();
    }

    public function facture_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestation::class, 'facture_id');
    }

    public function paiments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Paiement::class, "facture_id");
    }
}
