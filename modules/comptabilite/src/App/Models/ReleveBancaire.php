<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReleveBancaire extends Model
{
    protected $table = 'releves_bancaires';

    protected $fillable = [
        'entreprise_id',
        'compte_bancaire_id',
        'date_debut',
        'date_fin',
        'solde_ouverture',
        'solde_fermeture',
        'statut',
        'valide_par',
        'date_validation',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date_debut'       => 'date',
        'date_fin'         => 'date',
        'solde_ouverture'  => 'decimal:2',
        'solde_fermeture'  => 'decimal:2',
        'date_validation'  => 'datetime',
    ];

    public function compteBancaire()
    {
        return $this->belongsTo(CompteBancaire::class, 'compte_bancaire_id');
    }

    public function pointages()
    {
        return $this->hasMany(ReleveBancaireEcriture::class, 'releve_bancaire_id');
    }

    public function ecrituresPointees()
    {
        return $this->belongsToMany(
            EcritureComptable::class,
            'releve_bancaire_ecritures',
            'releve_bancaire_id',
            'ecriture_comptable_id'
        )->withPivot('date_pointage', 'pointe_par')->withTimestamps();
    }
}
