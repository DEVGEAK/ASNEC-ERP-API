<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PropositionHypotheseSymptome extends Pivot
{
    protected $table = 'proposition_hypothese_symptome';

    protected $casts = [
        'poids' => 'decimal:2',
        'presence_obligatoire' => 'boolean',
        'ordre_importance' => 'integer',
    ];

    public $incrementing = true;
}
