<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Taxe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'taxes';

    protected $fillable = [
        'entreprise_id',
        'code_taxe',
        'nom_taxe',
        'type_taxe_id',
        'parent_id',
        'taux',
        'taux_applicable_parent',
        'compte_collecte_id',
        'compte_deduction_id',
        'compte_refund_collecte_id',
        'periodicite',
        'description',
        'statut',
        'est_comptabilisable',
        'date_debut_validite',
        'date_fin_validite',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'taux' => 'decimal:2',
        'taux_applicable_parent' => 'decimal:2',
        'est_comptabilisable' => 'boolean',
        'date_debut_validite' => 'date',
        'date_fin_validite' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec le type de taxe
     */
    public function typeTaxe()
    {
        return $this->belongsTo(TypeTaxe::class, 'type_taxe_id');
    }

    /**
     * Relation avec la taxe parente
     */
    public function parent()
    {
        return $this->belongsTo(Taxe::class, 'parent_id');
    }

    /**
     * Relation avec les taxes enfants
     */
    public function enfants()
    {
        return $this->hasMany(Taxe::class, 'parent_id');
    }

    /**
     * Scope pour récupérer uniquement les taxes actives
     */
    public function scopeActif($query)
    {
        return $query->where('statut', 'ACTIF');
    }

    /**
     * Scope pour filtrer par entreprise
     */
    public function scopeByEntreprise($query, int $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Scope pour filtrer par type de taxe
     */
    public function scopeByTypeTaxe($query, int $typeTaxeId)
    {
        return $query->where('type_taxe_id', $typeTaxeId);
    }

    /**
     * Relation avec les catégories de prestations (many-to-many)
     */
    public function categoriePrestations()
    {
        return $this->belongsToMany(
            \Asnec\Referentiels\App\Models\CategoriePrestation::class,
            'taxe_categorie_prestation',
            'taxe_id',
            'categorie_prestation_id'
        )->withTimestamps();
    }

    /**
     * Relation avec le compte comptable de collecte
     */
    public function compteCollecte()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_collecte_id');
    }

    /**
     * Relation avec le compte comptable de déduction
     */
    public function compteDeduction()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_deduction_id');
    }

    /**
     * Relation avec le compte comptable de collecte pour avoirs
     */
    public function compteRefundCollecte()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_refund_collecte_id');
    }
}

