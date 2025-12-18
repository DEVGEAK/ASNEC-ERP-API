<?php

namespace Asnec\Etablissement\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NiveauMatiere extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'niveaux_matieres';

    protected $guarded = [];

    protected $casts = [
        'coefficient' => 'decimal:2',
    ];

    public function niveau(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_id');
    }

    public function matiere(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }
}

