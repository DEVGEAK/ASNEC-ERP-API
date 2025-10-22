<?php

namespace Asnec\Referentiels\App\Models;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpportuniteAgent extends Model
{
    use HasFactory;

    protected $table = 'opportunites_agents';
    protected $guarded = [];

    protected $casts = [
        'date_assignation' => 'date',
        'actif' => 'boolean',
    ];

    public function opportunite()
    {
        return $this->belongsTo(Opportunite::class, 'opportunite_id');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }
}

