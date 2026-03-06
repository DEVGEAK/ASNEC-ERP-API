<?php

namespace Asnec\Comptabilite\App\Models;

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
        'tag',
        'lead_id',
        'commande_id',
        'patient_id',
        'montant_total',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'montant_a_payer',
        'montant_paye',
        'montant_reduction',
        'montant_restant',
        'part_assureur',
        'part_client',
        'taux_assurance',
        'created_by',
        'updated_by',
        'type',
        'taux_applicable',
        'date_proposition',
        'date_facture',
        'date_echeance',
        'duree_validite',
        'mode_reglement_id',
        'condition_reglement_id',
        'moyen_paiement_id',
        'date_expedition',
        'date_livraison',
        'note_public',
        'note_privee',
        'titre',
        'code',
        'numero_facture',
        'numero_devis',
        // Nouveaux champs de statut séparés
        'etat_validation_interne',
        'statut_envoie_devis',
        'etat_validation_externe',
        'statut_envoie_facture',
        'etat_paiement',
        // Dates de traçabilité
        'date_validation_interne',
        'date_annulation',
        'date_archivage',
        'date_envoi_devis',
        'date_validation_externe',
        'date_emission_facture',
        'date_envoi_facture',
        'date_premier_paiement',
        'date_paiement_complet',
        // Utilisateurs responsables
        'validated_by',
        'annule_par',
        'archive_par',
        'envoye_devis_par',
        'validation_externe_par',
        'envoye_facture_par',
        // Champs avoirs (table factures : motif enregistré à la création de l'avoir)
        'type_avoir',
        'facture_origine_id',
        'motif_avoir',      // Motif de l'avoir (retour_marchandise, erreur_facturation, geste_commercial, annulation, rabais_posterieur, autre)
        'description_motif',
        'statut_avoir',
        'montant_rembourse',
        'montant_impute_avoir',
        'date_remboursement',
        'rembourse_par',
    ];

    protected $casts = [
        'date_proposition' => 'date',
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'date_expedition' => 'date',
        'date_livraison' => 'date',
        // Dates de traçabilité
        'date_validation_interne' => 'datetime',
        'date_annulation' => 'datetime',
        'date_archivage' => 'datetime',
        'date_envoi_devis' => 'datetime',
        'date_validation_externe' => 'datetime',
        'date_emission_facture' => 'date',
        'date_envoi_facture' => 'datetime',
        'date_premier_paiement' => 'datetime',
        'date_paiement_complet' => 'datetime',
    ];

    public function reductions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reduction::class, 'facture_id');
    }

    public function prestations()
    {
        return $this->belongsToMany(Prestation::class, 'facture_prestations', 'facture_id', 'prestation_id')
            ->withTimestamps();
    }

    public function facture_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FacturePrestation::class, 'facture_id');
    }

    public function paiments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Asnec\Comptabilite\App\Models\Paiement::class, 'facture_id');
    }
    
    /**
     * Relation avec les paiements (alias correct)
     */
    public function paiements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Asnec\Comptabilite\App\Models\Paiement::class, 'facture_id');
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

    /**
     * Relation avec la commande (stocks)
     */
    public function commande(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Stocks\App\Models\Commande::class, 'commande_id');
    }

    /**
     * Relation avec le fournisseur (tiers de type FOURNISSEUR)
     */
    public function fournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Tiers::class, 'tiers_id')
            ->where('type', 'FOURNISSEUR');
    }

    public function modeReglement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\ModesReglement::class, 'mode_reglement_id');
    }

    public function conditionReglement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\ConditionsReglement::class, 'condition_reglement_id');
    }

    public function moyenPaiement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\MoyenPaiement::class, 'moyen_paiement_id');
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

    /**
     * Relation avec l'utilisateur qui a validé par la hiérarchie
     */
    public function validatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'validated_by');
    }

    /**
     * Relation avec l'utilisateur qui a annulé
     */
    public function annulePar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'annule_par');
    }

    /**
     * Relation avec l'utilisateur qui a archivé
     */
    public function archivePar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'archive_par');
    }

    /**
     * Relation avec l'utilisateur qui a envoyé le devis
     */
    public function envoyeDevisPar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'envoye_devis_par');
    }

    /**
     * Relation avec l'utilisateur qui a validé/refusé (validation externe)
     */
    public function validationExternePar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'validation_externe_par');
    }

    /**
     * Relation avec l'utilisateur qui a envoyé la facture
     */
    public function envoyeFacturePar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'envoye_facture_par');
    }

    /**
     * Relation avec l'historique des actions sur cette facture
     */
    public function historique(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HistoriqueFacture::class, 'facture_id')->orderBy('created_at', 'desc');
    }

    /**
     * Relation avec la facture d'origine (pour un avoir)
     */
    public function factureOrigine(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_origine_id');
    }

    /**
     * Relation avec les avoirs émis sur cette facture (facture_origine_id = cette facture)
     */
    public function avoirs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Facture::class, 'facture_origine_id')->where('type', 'avoir');
    }

    /**
     * Relation avec les écritures comptables générées
     */
    public function ecrituresComptables(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EcritureComptable::class, 'facture_id');
    }

    /**
     * Relation avec la première écriture comptable (si plusieurs écritures)
     */
    public function ecritureComptable(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EcritureComptable::class, 'facture_id')->latest();
    }
}

