<?php

namespace Asnec\Etablissement\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InscriptionPrestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inscription_prestation';

    protected $guarded = [];

    protected $casts = [
        'qte' => 'integer',
        'montant' => 'integer',
        'statut' => 'string',
    ];

    public function inscription(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Inscription::class, 'inscription_id');
    }

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }
}

