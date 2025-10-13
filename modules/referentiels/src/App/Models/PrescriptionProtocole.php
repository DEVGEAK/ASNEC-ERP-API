<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionProtocole extends Model
{
    protected $table = 'prescriptions_protocole';
    
    protected $guarded = [];

    public function protocole(): BelongsTo
    {
        return $this->belongsTo(Protocole::class, 'protocole_id');
    }

    public function prestation(): BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }
}