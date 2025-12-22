<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Users\App\Models\User;

class AcompteImputation extends Model
{
    use HasFactory;

    protected $table = 'acompte_imputations';

    protected $fillable = [
        'paiement_id',
        'facture_id',
        'montant_impute',
        'date_imputation',
        'ecriture_comptable_id',
        'impute_par',
        'notes',
    ];

    protected $casts = [
        'montant_impute' => 'decimal:2',
        'date_imputation' => 'date',
    ];

    /**
     * Relation avec le paiement (acompte)
     */
    public function paiement()
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    /**
     * Relation avec la facture
     */
    public function facture()
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    /**
     * Relation avec l'écriture comptable d'imputation
     */
    public function ecritureComptable()
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_comptable_id');
    }

    /**
     * Relation avec l'utilisateur ayant effectué l'imputation
     */
    public function imputePar()
    {
        return $this->belongsTo(User::class, 'impute_par');
    }
}
