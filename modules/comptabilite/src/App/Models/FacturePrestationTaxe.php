<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FacturePrestationTaxe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'facture_prestation_taxes';

    protected $fillable = [
        'facture_prestation_id',
        'taxe_id',
        'taxe_pos_fiscale_id',
        'montant_taxe',
        'taux',
        'tau_spf_position',
        'is_parent',
        'parent_taxe_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'montant_taxe' => 'decimal:2',
        'taux' => 'decimal:2',
        'tau_spf_position' => 'decimal:2',
        'is_parent' => 'boolean',
    ];

    /**
     * Relation avec la prestation de facture
     */
    public function facturePrestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(FacturePrestation::class, 'facture_prestation_id');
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
        return $this->belongsTo(FacturePrestationTaxe::class, 'parent_taxe_id');
    }

    /**
     * Relation avec les taxes enfants (si c'est une taxe parente)
     */
    public function enfantsTaxes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestationTaxe::class, 'parent_taxe_id');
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

