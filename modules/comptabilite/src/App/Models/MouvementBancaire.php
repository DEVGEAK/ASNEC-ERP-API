<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Asnec\Comptabilite\App\Models\CompteBancaire;
use Asnec\Users\App\Models\User;

class MouvementBancaire extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mouvements_bancaires';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'identifiant',
        'compte_bancaire_id',
        'date_operation',
        'date_valeur',
        'type_operation',
        'libelle',
        'reference_bancaire',
        'montant',
        'sens',
        'solde_apres',
        'moyen_paiement_id',
        'tiers_id',
        'ecriture_comptable_id',
        'est_rapproche',
        'date_rapprochement',
        'rapproche_par',
        'releve_bancaire_id',
        'notes',
        'date_import',
        'date_creation',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'montant' => 'decimal:2',
        'solde_apres' => 'decimal:2',
        'est_rapproche' => 'boolean',
        'date_operation' => 'date',
        'date_valeur' => 'date',
        'date_rapprochement' => 'date',
        'date_import' => 'datetime',
        'date_creation' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->identifiant)) {
                $model->identifiant = self::generateIdentifiant();
            }
            if (empty($model->date_creation)) {
                $model->date_creation = now();
            }
        });
    }

    /**
     * Génère un identifiant unique
     */
    private static function generateIdentifiant(): string
    {
        do {
            $identifiant = 'MOV-BAN-' . strtoupper(Str::random(8));
        } while (self::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }

    /**
     * Relation avec le compte bancaire
     */
    public function compteBancaire()
    {
        return $this->belongsTo(CompteBancaire::class, 'compte_bancaire_id');
    }

    /**
     * Relation avec le moyen de paiement
     * Note: Référence vers modes_reglement dans référentiels
     */
    public function moyenPaiement()
    {
        return $this->belongsTo('App\Models\ModeReglement', 'moyen_paiement_id');
    }

    /**
     * Relation avec le tiers (client/fournisseur)
     * Note: Référence vers tiers dans CRM
     */
    public function tiers()
    {
        return $this->belongsTo('Asnec\Crm\App\Models\Tier', 'tiers_id');
    }

    /**
     * Relation avec l'écriture comptable
     * Note: Référence vers écritures comptables (si ce module existe)
     */
    public function ecritureComptable()
    {
        return $this->belongsTo('Asnec\Comptabilite\App\Models\EcritureComptable', 'ecriture_comptable_id');
    }

    /**
     * Relation avec l'utilisateur qui a rapproché
     */
    public function rapprochePar()
    {
        return $this->belongsTo(User::class, 'rapproche_par');
    }

    /**
     * Relation avec le relevé bancaire
     * Note: Référence vers relevés bancaires (si ce modèle existe)
     */
    public function releveBancaire()
    {
        return $this->belongsTo('Asnec\Comptabilite\App\Models\ReleveBancaire', 'releve_bancaire_id');
    }

    /**
     * Scope pour récupérer les mouvements non rapprochés
     */
    public function scopeNonRapproches($query)
    {
        return $query->where('est_rapproche', false);
    }

    /**
     * Scope pour récupérer les mouvements rapprochés
     */
    public function scopeRapproches($query)
    {
        return $query->where('est_rapproche', true);
    }

    /**
     * Scope pour récupérer les mouvements par compte bancaire
     */
    public function scopeByCompteBancaire($query, $compteBancaireId)
    {
        return $query->where('compte_bancaire_id', $compteBancaireId);
    }

    /**
     * Scope pour récupérer les mouvements par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_operation', $type);
    }

    /**
     * Scope pour récupérer les mouvements par sens
     */
    public function scopeBySens($query, $sens)
    {
        return $query->where('sens', $sens);
    }

    /**
     * Scope pour récupérer les mouvements par période
     */
    public function scopeByPeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_operation', [$dateDebut, $dateFin]);
    }
}

