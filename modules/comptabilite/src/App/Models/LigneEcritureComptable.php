<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Asnec\Users\App\Models\User;

class LigneEcritureComptable extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lignes_ecritures_comptables';

    protected $fillable = [
        'ecriture_comptable_id',
        'compte_id',
        'numero_compte',
        'debit',
        'credit',
        'libelle',
        'reference',
        'date_ecriture',
        'taxe_id',
        'prestation_id',
        'notes',
        'ordre',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
        'date_ecriture' => 'date',
        'ordre' => 'integer',
    ];

    /**
     * Relation avec l'écriture comptable
     */
    public function ecritureComptable()
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_comptable_id');
    }

    /**
     * Relation avec le compte comptable
     */
    public function compte()
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_id');
    }

    /**
     * Utilisateur ayant créé la ligne
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Utilisateur ayant modifié la ligne
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope pour les lignes de débit
     */
    public function scopeDebit($query)
    {
        return $query->where('debit', '>', 0);
    }

    /**
     * Scope pour les lignes de crédit
     */
    public function scopeCredit($query)
    {
        return $query->where('credit', '>', 0);
    }
}

