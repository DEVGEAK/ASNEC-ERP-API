<?php

namespace Asnec\Crm\App\Models;

use App\Models\Agent;
use Asnec\Users\app\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'crm_equipes';
    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
    ];

    /**
     * Relation avec les agents (via table pivot)
     */
    public function agents()
    {
        return $this->belongsToMany(Agent::class, 'crm_equipe_agent', 'equipe_id', 'agent_id')
                    ->withPivot('role_equipe')
                    ->withTimestamps();
    }

    /**
     * Relation avec les leads
     */
    public function leads()
    {
        return $this->hasMany(Lead::class, 'equipe_id');
    }

    /**
     * Relation avec les opportunités
     */
    public function opportunites()
    {
        return $this->hasMany(Opportunite::class, 'equipe_id');
    }

    /**
     * Relation avec le créateur
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec le modificateur
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Relation avec le supprimeur
     */
    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Scope pour les équipes actives
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope par type d'équipe
     */
    public function scopeType($query, $type)
    {
        return $query->where('type', $type);
    }
}
