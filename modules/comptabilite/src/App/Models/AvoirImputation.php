<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AvoirImputation extends Model
{
    use HasFactory;

    protected $table = 'avoir_imputations';

    protected $fillable = [
        'avoir_id',
        'facture_id',
        'montant_impute',
        'date_imputation',
        'ecriture_comptable_id',
        'impute_par',
        'notes'
    ];

    protected $casts = [
        'date_imputation' => 'date',
        'montant_impute' => 'decimal:2'
    ];

    public function avoir()
    {
        return $this->belongsTo(Facture::class, 'avoir_id');
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    public function ecritureComptable()
    {
        return $this->belongsTo(EcritureComptable::class, 'ecriture_comptable_id');
    }

    public function imputePar()
    {
        return $this->belongsTo(\App\Models\User::class, 'impute_par');
    }
}
