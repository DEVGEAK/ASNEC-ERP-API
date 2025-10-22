<?php

namespace Asnec\Referentiels\App\Models;

use App\Models\Agent;
use Asnec\Users\app\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadAgent extends Model
{
    use HasFactory;

    protected $table = 'leads_agents';
    protected $guarded = [];

    protected $casts = [
        'date_assignation' => 'datetime',
        'actif' => 'boolean',
    ];

    /**
     * Relation avec Lead
     */
    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /**
     * Relation avec Agent
     */
    public function agent()
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    /**
     * Audit - Créé par
     */
    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Audit - Modifié par
     */
    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

