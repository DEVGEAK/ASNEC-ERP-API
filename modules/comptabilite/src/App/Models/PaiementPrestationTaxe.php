<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaiementPrestationTaxe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'paiement_prestation_taxes';

    protected $fillable = [
        'paiement_prestation_id',
        'taxe_id',
        'montant_taxe',
        'taux',
        'is_parent',
        'parent_taxe_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'montant_taxe' => 'decimal:2',
        'taux' => 'decimal:2',
        'is_parent' => 'boolean',
    ];

    /**
     * Relation avec la prestation de paiement
     */
    public function paiementPrestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PaiementPrestation::class, 'paiement_prestation_id');
    }

    /**
     * Relation avec la taxe
     */
    public function taxe(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Taxe::class, 'taxe_id');
    }

    /**
     * Relation avec la taxe parente (si c'est une taxe enfant)
     */
    public function parentTaxe(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PaiementPrestationTaxe::class, 'parent_taxe_id');
    }

    /**
     * Relation avec les taxes enfants (si c'est une taxe parente)
     */
    public function enfantsTaxes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaiementPrestationTaxe::class, 'parent_taxe_id');
    }

    /**
     * Relation avec l'utilisateur créateur
     */
    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur modificateur
     */
    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'updated_by');
    }
}

