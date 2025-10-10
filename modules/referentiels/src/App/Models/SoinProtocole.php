<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoinProtocole extends Model
{
    protected $table = 'soin_protocole';
    protected $guarded = [];

    protected $casts = [
        'frequence_par_jour' => 'integer',
        'duree_jours' => 'integer',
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
