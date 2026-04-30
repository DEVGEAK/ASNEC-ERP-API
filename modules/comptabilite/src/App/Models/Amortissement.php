<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Amortissement extends Model
{
    protected $table = 'amortissements';

    protected $fillable = [
        'immobilisation_id',
        'entreprise_id',
        'exercice_id',
        'annee',
        'date_amortissement',
        'montant_amortissement',
        'valeur_nette_avant',
        'valeur_nette_apres',
        'cumul_amortissements',
        'ecriture_comptable_id',
        'statut',
        'created_by',
    ];

    protected $casts = [
        'date_amortissement' => 'date',
        'montant_amortissement' => 'decimal:2',
        'valeur_nette_avant' => 'decimal:2',
        'valeur_nette_apres' => 'decimal:2',
        'cumul_amortissements' => 'decimal:2',
    ];

    public function immobilisation(): BelongsTo
    {
        return $this->belongsTo(Immobilisation::class, 'immobilisation_id');
    }

    public function ecritureComptable(): BelongsTo
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_comptable_id');
    }
}
