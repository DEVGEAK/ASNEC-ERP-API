<?php

namespace Asnec\Settings\App\Models;

use Asnec\Comptabilite\App\Models\StatutJuridique;
use Asnec\Comptabilite\App\Models\TauxTva;
use Asnec\Comptabilite\App\Models\PositionFiscale;
use Asnec\Comptabilite\App\Models\TaxeSpecifique;
use Asnec\Comptabilite\App\Models\RegimeTva;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Entreprise extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'entreprises';

    protected $fillable = [
        // Identification
        'identifiant',
        'nom_commercial',
        'raison_sociale',

        // Coordonnées
        'adresse',
        'telephone1',
        'telephone2',
        'email',
        'site_web',

        // Identifiants juridiques & fiscaux
        'numero_registre_commerce',
        'numero_identification_fiscale',
        'numero_tva',
        'scien',
        'sciet',
        'statut_juridique_id',
        'regime_fiscal',
        'assujetti_tva',
        'assujetti_taxe_ca',
        'ca',

        // Informations financières
        'capital_social',
        'devise',
        'rib',
        'nom_banque',
        'iban',
        'swift',

        // Exercice fiscal
        'debut_exercice_fiscal',
        'fin_exercice_fiscal',
        'duree_exercice_mois',

        // Secteur d'activité
        'secteur_activite_id',

        // Comptes comptables par défaut
        'compte_client_par_defaut_id',
        'compte_fournisseur_par_defaut_id',
        'compte_achat_par_defaut_id',
        'compte_vente_par_defaut_id',
        'compte_tva_collectee_par_defaut_id',
        'compte_tva_deductible_par_defaut_id',

        'actif',

        // Modèle de facture
        'modele_facture',
        'couleur_facture',

        // Logo
        'logo_path',
    ];

    protected $appends = ['logo_url'];

    protected $casts = [
        'capital_social' => 'decimal:2',
        'ca' => 'decimal:2',
        'duree_exercice_mois' => 'integer',
        'assujetti_tva' => 'boolean',
        'assujetti_taxe_ca' => 'boolean',
        'actif'           => 'boolean',
        'modele_facture'  => 'integer',
    ];

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path
            ? url(Storage::disk('public')->url($this->logo_path))
            : null;
    }

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function statutJuridique()
    {
        return $this->belongsTo(StatutJuridique::class, 'statut_juridique_id');
    }

    public function secteurActivite()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\SecteurActiviteTiers::class, 'secteur_activite_id');
    }

    public function identifiantsFiscaux()
    {
        return $this->hasMany(IdentifiantFiscal::class, 'entreprise_id');
    }

    public function documents()
    {
        return $this->hasMany(DocumentEntreprise::class, 'entreprise_id');
    }

    public function tauxTva()
    {
        return $this->hasMany(TauxTva::class, 'entreprise_id');
    }

    public function positionsFiscales()
    {
        return $this->hasMany(PositionFiscale::class, 'entreprise_id');
    }

    public function taxesSpecifiques()
    {
        return $this->hasMany(TaxeSpecifique::class, 'entreprise_id');
    }

    public function regimesTva()
    {
        return $this->belongsToMany(RegimeTva::class, 'entreprise_regime_tva')
            ->withPivot(['date_debut', 'date_fin', 'actif'])
            ->withTimestamps();
    }

    public function regimeTvaActif()
    {
        return $this->belongsToMany(RegimeTva::class, 'entreprise_regime_tva')
            ->withPivot(['date_debut', 'date_fin', 'actif'])
            ->wherePivot('actif', true)
            ->wherePivot('date_debut', '<=', now())
            ->where(function ($query) {
                $query->wherePivotNull('date_fin')
                      ->orWherePivot('date_fin', '>=', now());
            })
            ->withTimestamps();
    }

    public function compteClientParDefaut()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_client_par_defaut_id');
    }

    public function compteFournisseurParDefaut()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_fournisseur_par_defaut_id');
    }

    public function compteAchatParDefaut()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_achat_par_defaut_id');
    }

    public function compteVenteParDefaut()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_vente_par_defaut_id');
    }

    public function compteTvaCollecteeParDefaut()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_tva_collectee_par_defaut_id');
    }

    public function compteTvaDeductibleParDefaut()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_tva_deductible_par_defaut_id');
    }
}
