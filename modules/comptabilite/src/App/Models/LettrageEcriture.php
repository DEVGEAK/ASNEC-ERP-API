<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LettrageEcriture extends Model
{
    use HasFactory;

    protected $table = 'lettrage_ecritures';

    protected $fillable = [
        'lettrage_id',
        'ecriture_comptable_id',
        'montant_lettre',
        'sens',
        'date_lettrage',
        'created_by',
    ];

    protected $casts = [
        'montant_lettre' => 'decimal:2',
        'date_lettrage' => 'datetime',
    ];

    /**
     * Relation avec le lettrage
     */
    public function lettrage()
    {
        return $this->belongsTo(Lettrage::class, 'lettrage_id');
    }

    /**
     * Relation avec l'écriture comptable
     */
    public function ecritureComptable()
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_comptable_id');
    }

    /**
     * Utilisateur ayant créé le lettrage
     */
    public function creePar()
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'created_by');
    }
}
