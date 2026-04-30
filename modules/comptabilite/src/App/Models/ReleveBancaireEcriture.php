<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Model;

class ReleveBancaireEcriture extends Model
{
    protected $table = 'releve_bancaire_ecritures';

    protected $fillable = [
        'releve_bancaire_id',
        'ecriture_comptable_id',
        'date_pointage',
        'pointe_par',
    ];

    protected $casts = [
        'date_pointage' => 'datetime',
    ];

    public function releve()
    {
        return $this->belongsTo(ReleveBancaire::class, 'releve_bancaire_id');
    }

    public function ecriture()
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_comptable_id');
    }
}
