<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Raa\App\Models\InfosSanitairePatient\InformationSanitaire;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AntecedentType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ant_types";

    protected $guarded = [];

    public function parent()
    {
        return $this->belongsTo(AntecedentType::class, "parent_id");
    }

    public function enfants()
    {
        return $this->hasMany(AntecedentType::class, "parent_id");
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }
}
