<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Asnec\Users\App\Models\User;

class TaxeSpecifique extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'taxes_specifiques';

    protected $fillable = [
        'identifiant',
        'entreprise_id',
        'code_taxe',
        'libelle_taxe',
        'type_taxe',
        'base_calcul',
        'taux_pourcentage',
        'montant_forfaitaire',
        'compte_charge_id',
        'compte_dette_id',
        'periodicite',
        'date_echeance_type',
        'deductible',
        'actif',
        'date_creation',
        'cree_par',
        'date_modification',
        'modifie_par',
    ];

    protected $casts = [
        'taux_pourcentage' => 'decimal:2',
        'montant_forfaitaire' => 'decimal:2',
        'deductible' => 'boolean',
        'actif' => 'boolean',
        'date_creation' => 'datetime',
        'date_modification' => 'datetime',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Utilisateur créateur
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Utilisateur modificateur
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }

    /**
     * Scope pour obtenir les taxes actives
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope par type de taxe
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_taxe', $type);
    }

    /**
     * Scope pour les taxes déductibles
     */
    public function scopeDeductible($query)
    {
        return $query->where('deductible', true);
    }

    /**
     * Scope par périodicité
     */
    public function scopeByPeriodicite($query, $periodicite)
    {
        return $query->where('periodicite', $periodicite);
    }

    /**
     * Scope par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Scope par code
     */
    public function scopeByCode($query, $code)
    {
        return $query->where('code_taxe', $code);
    }

    /**
     * Calcule le montant de la taxe en fonction de la base
     */
    public function calculerMontant(float $base): float
    {
        if ($this->montant_forfaitaire) {
            return $this->montant_forfaitaire;
        }

        if ($this->taux_pourcentage) {
            return $base * ($this->taux_pourcentage / 100);
        }

        return 0;
    }

    /**
     * Vérifie si la taxe est forfaitaire
     */
    public function estForfaitaire(): bool
    {
        return $this->montant_forfaitaire !== null && $this->montant_forfaitaire > 0;
    }

    /**
     * Vérifie si la taxe est au taux
     */
    public function estAuTaux(): bool
    {
        return $this->taux_pourcentage !== null && $this->taux_pourcentage > 0;
    }
}
