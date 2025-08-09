<?php

namespace Asnec\Budgetaire\App\Models;

use App\Models\Agent;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ComiteGestionAgent extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "comite_gestion_agent";

    protected $guarded = [];

    public function agent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Agent::class, "agent_id");
    }

    public function comite_gestion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ComiteGestion::class, "comite_gestion_id");
    }

}
