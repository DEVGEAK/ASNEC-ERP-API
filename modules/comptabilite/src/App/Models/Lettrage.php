<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lettrage extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lettrages';

    protected $fillable = [
        'numero_lettre',
        'entreprise_id',
        'tiers_id',
        'compte_comptable_id',
        'type',
        'date_lettrage',
        'montant_total',
        'montant_debit',
        'montant_credit',
        'solde',
        'statut',
        'valide_par',
        'date_validation',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date_lettrage' => 'date',
        'date_validation' => 'datetime',
        'montant_total' => 'decimal:2',
        'montant_debit' => 'decimal:2',
        'montant_credit' => 'decimal:2',
        'solde' => 'decimal:2',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec le tiers
     */
    public function tiers()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec le compte comptable
     */
    public function compteComptable()
    {
        return $this->belongsTo(PlanComptable::class, 'compte_comptable_id');
    }

    /**
     * Relation avec les écritures lettrées
     */
    public function ecritures()
    {
        return $this->belongsToMany(
            EcritureComptable::class,
            'lettrage_ecritures',
            'lettrage_id',
            'ecriture_comptable_id'
        )->withPivot('montant_lettre', 'sens', 'date_lettrage')
          ->withTimestamps();
    }

    /**
     * Relation avec les détails de lettrage (table pivot)
     */
    public function lettrageEcritures()
    {
        return $this->hasMany(LettrageEcriture::class, 'lettrage_id');
    }

    /**
     * Utilisateur ayant validé le lettrage
     */
    public function validePar()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'valide_par');
    }

    /**
     * Utilisateur ayant créé le lettrage
     */
    public function creePar()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'created_by');
    }

    /**
     * Utilisateur ayant modifié le lettrage
     */
    public function modifiePar()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'updated_by');
    }
}
