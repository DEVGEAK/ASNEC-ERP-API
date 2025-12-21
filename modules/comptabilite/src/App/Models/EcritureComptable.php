<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Asnec\Users\App\Models\User;

class EcritureComptable extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ecritures_comptables';

    protected $fillable = [
        'identifiant',
        'numero',
        'entreprise_id',
        'journal_id',
        'exercice_id',
        'facture_id',
        'tiers_id',
        'type_ecriture',
        'numero_piece',
        'date_comptable',
        'date_piece',
        'libelle',
        'statut',
        'est_equilibree',
        'piece_justificative',
        'type_piece',
        'total_debit',
        'total_credit',
        'ecart',
        'paiement_id',
        'montant_lettre',
        'montant_non_lettre',
        'statut_lettrage',
        'date_lettrage',
        'validee_par',
        'date_validation',
        'pointage_par',
        'date_pointage',
        'notes',
        'date_creation',
        'cree_par',
    ];

    protected $casts = [
        'date_comptable' => 'date',
        'date_piece' => 'date',
        'date_validation' => 'datetime',
        'date_pointage' => 'datetime',
        'date_creation' => 'datetime',
        'date_lettrage' => 'datetime',
        'est_equilibree' => 'boolean',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'ecart' => 'decimal:2',
        'montant_lettre' => 'decimal:2',
        'montant_non_lettre' => 'decimal:2',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec le journal comptable
     */
    public function journal()
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    /**
     * Relation avec l'exercice comptable
     */
    public function exercice()
    {
        return $this->belongsTo(ExerciceComptable::class, 'exercice_id');
    }

    /**
     * Relation avec la facture
     */
    public function facture()
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    /**
     * Relation avec le tiers (client ou fournisseur)
     */
    public function tiers()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec le paiement (si l'écriture provient d'un paiement)
     */
    public function paiement()
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    /**
     * Relation avec les lignes d'écriture
     */
    public function lignes()
    {
        return $this->hasMany(LigneEcritureComptable::class, 'ecriture_comptable_id')->orderBy('ordre');
    }

    /**
     * Utilisateur ayant créé l'écriture
     */
    public function creePar()
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Utilisateur ayant validé l'écriture
     */
    public function valideePar()
    {
        return $this->belongsTo(User::class, 'validee_par');
    }

    /**
     * Utilisateur ayant pointé l'écriture
     */
    public function pointagePar()
    {
        return $this->belongsTo(User::class, 'pointage_par');
    }

    /**
     * Scope pour les écritures validées
     */
    public function scopeValidees($query)
    {
        return $query->where('statut', 'validee');
    }

    /**
     * Scope pour les écritures équilibrées
     */
    public function scopeEquilibrees($query)
    {
        return $query->where('est_equilibree', true);
    }

    /**
     * Vérifier si l'écriture est équilibrée
     */
    public function verifierEquilibre(): bool
    {
        $totalDebit = $this->lignes()->sum('debit');
        $totalCredit = $this->lignes()->sum('credit');
        
        $this->total_debit = $totalDebit;
        $this->total_credit = $totalCredit;
        $this->ecart = abs($totalDebit - $totalCredit);
        $this->est_equilibree = ($this->ecart == 0);
        
        return $this->est_equilibree;
    }

    /**
     * Relation avec les lettrages (via table pivot)
     */
    public function lettrages()
    {
        return $this->belongsToMany(
            Lettrage::class,
            'lettrage_ecritures',
            'ecriture_comptable_id',
            'lettrage_id'
        )->withPivot('montant_lettre', 'sens', 'date_lettrage')
          ->withTimestamps();
    }

    /**
     * Relation avec les détails de lettrage (table pivot)
     */
    public function lettrageEcritures()
    {
        return $this->hasMany(LettrageEcriture::class, 'ecriture_comptable_id');
    }
}

