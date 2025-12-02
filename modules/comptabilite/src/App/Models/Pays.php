<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\app\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pays extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pays';
    protected $guarded = [];

    public function villes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Ville::class, 'pays_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function delete_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "delete_by");
    }

    public function versionPlanComptables(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            VersionPlanComptable::class,
            'version_plan_comptable_pays',
            'pays_id',
            'version_plan_comptable_id'
        );
    }
}

