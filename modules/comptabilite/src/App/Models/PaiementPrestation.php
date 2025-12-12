<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaiementPrestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'paiement_prestation';

    protected $fillable = [
        'paiement_id',
        'prestation_id',
        'qte',
        'montant_paye',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'qte' => 'integer',
        'montant_paye' => 'decimal:2',
    ];

    /**
     * Relation avec le paiement
     */
    public function paiement()
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    /**
     * Relation avec la prestation
     */
    public function prestation()
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    /**
     * Relation avec l'utilisateur créateur
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur modificateur
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Relation avec l'utilisateur suppresseur
     */
    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Relation avec les taxes de la prestation
     */
    public function taxes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaiementPrestationTaxe::class, 'paiement_prestation_id');
    }

    /**
     * Relation avec les taxes parentes uniquement
     */
    public function taxesParentes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaiementPrestationTaxe::class, 'paiement_prestation_id')
            ->where('is_parent', true);
    }
}

