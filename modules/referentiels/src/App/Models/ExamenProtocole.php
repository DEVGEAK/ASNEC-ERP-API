<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamenProtocole extends Model
{
    protected $table = 'examen_protocole';
    protected $guarded = [];

    protected $casts = [
        'ordre' => 'integer',
    ];

    public function protocole(): BelongsTo
    {
        return $this->belongsTo(Protocole::class, 'protocole_id');
    }

    public function prestation(): BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }
}
