<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ComiteGestion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "comite_gestions";

    protected $guarded = [];

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function comite_gestion_agents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ComiteGestionAgent::class, "comite_gestion_id");
    }
}
