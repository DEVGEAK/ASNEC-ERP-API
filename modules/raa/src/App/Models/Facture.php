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

    protected $fillable = [
        'reception_id',
        'opportunite_id',
        'tiers_id',
        'lead_id',
        'patient_id',
        'montant_total',
        'montant_a_payer',
        'montant_paye',
        'montant_reduction',
        'montant_restant',
        'part_assureur',
        'part_client',
        'taux_assurance',
        'created_by',
        'updated_by',
        'status',
        'type',
        'taux_applicable',
        'date_proposition',
        'duree_validite',
        'mode_reglement_id',
        'date_expedition',
        'date_livraison',
        'note_public',
        'note_privee',
        'titre',
    ];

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

    /**
     * Relation avec l'opportunité CRM
     */
    public function opportunite(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Opportunite::class, 'opportunite_id');
    }

    /**
     * Relation avec le tiers CRM
     */
    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec le lead CRM
     */
    public function lead(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Lead::class, 'lead_id');
    }

    public function modeReglement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\ModesReglement::class, 'mode_reglement_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé la facture
     */
    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a mis à jour la facture
     */
    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'updated_by');
    }
}
