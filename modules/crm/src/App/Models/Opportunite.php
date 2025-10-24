<?php

namespace Asnec\Crm\App\Models;

use Asnec\Users\app\Models\User;
use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunite extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'montant_estime' => 'decimal:2',
        'probabilite' => 'integer',
        'date_fermeture_prevue' => 'date',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function client()
    {
        return $this->belongsTo(Tiers::class, 'client_id');
    }

    public function agents()
    {
        return $this->belongsToMany(Agent::class, 'opportunites_agents', 'opportunite_id', 'agent_id')
                    ->withPivot('date_assignation', 'actif', 'note')
                    ->withTimestamps();
    }

    public function relances()
    {
        return $this->hasMany(SuiviRelanceTiers::class, 'opportunite_id');
    }

    /**
     * Relation avec les contacts de l'opportunité
     */
    public function contacts()
    {
        return $this->hasMany(OpportuniteContact::class, 'opportunite_id');
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function delete_by()
    {
        return $this->belongsTo(User::class, 'delete_by');
    }
}

