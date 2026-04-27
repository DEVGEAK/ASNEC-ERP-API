<?php

namespace Asnec\Projet\App\Models;

use Asnec\Base\App\Models\Equipe;
use App\Models\Agent;
use Illuminate\Database\Eloquent\Model;

class ProjetEquipeAgent extends Model
{
    protected $table = 'prj_equipe_agent';

    protected $fillable = [
        'projet_id',
        'tache_id',
        'equipe_id',
        'agent_id',
        'role_projet',
        'qualification',
        'description',
        'statut',
    ];

    protected $attributes = [
        'statut' => 'actif',
    ];

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function tache()
    {
        return $this->belongsTo(\Asnec\Projet\App\Models\Tache::class, 'tache_id');
    }

    public function equipe()
    {
        return $this->belongsTo(Equipe::class, 'equipe_id');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }
}
