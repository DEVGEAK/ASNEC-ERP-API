<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\app\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SecteurActiviteTiers extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'secteur_activites_tiers';
    protected $guarded = [];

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
}

