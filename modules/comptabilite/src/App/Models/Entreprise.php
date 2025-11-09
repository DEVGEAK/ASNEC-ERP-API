<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Entreprise extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'entreprises';

    protected $fillable = [
        'identifiant',
        'nom_commercial',
        'raison_sociale',
        'numero_registre_commerce',
        'numero_identification_fiscale',
        'numero_tva',
        'capital_social',
        'scien',
        'sciet',
        'rib',
        'devise',
        'statut_juridique_id',
        'debut_exercice_fiscal',
        'fin_exercice_fiscal',
        'duree_exercice_mois',
        'secteur_activite_id',
        'regime_fiscal',
        'assujetti_tva',
        'assujetti_taxe_ca',
        'ca',
        'actif',
    ];

    protected $casts = [
        'capital_social' => 'decimal:2',
        'ca' => 'decimal:2',
        'duree_exercice_mois' => 'integer',
        'assujetti_tva' => 'boolean',
        'assujetti_taxe_ca' => 'boolean',
        'actif' => 'boolean',
    ];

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

    /**
     * Taux de TVA de l'entreprise
     */
    public function tauxTva()
    {
        return $this->hasMany(TauxTva::class, 'entreprise_id');
    }

    /**
     * Positions fiscales de l'entreprise
     */
    public function positionsFiscales()
    {
        return $this->hasMany(PositionFiscale::class, 'entreprise_id');
    }

    /**
     * Déclarations TVA de l'entreprise
     */
    public function declarationsTva()
    {
        return $this->hasMany(DeclarationTva::class, 'entreprise_id');
    }

    /**
     * Taxes spécifiques de l'entreprise
     */
    public function taxesSpecifiques()
    {
        return $this->hasMany(TaxeSpecifique::class, 'entreprise_id');
    }

    /**
     * Régimes TVA de l'entreprise (relation many-to-many)
     */
    public function regimesTva()
    {
        return $this->belongsToMany(RegimeTva::class, 'entreprise_regime_tva')
            ->withPivot(['date_debut', 'date_fin', 'actif'])
            ->withTimestamps();
    }

    /**
     * Régime TVA actif de l'entreprise
     */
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
}

