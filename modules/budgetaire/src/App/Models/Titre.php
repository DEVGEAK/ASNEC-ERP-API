<?php

namespace Asnec\Budgetaire\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Titre extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "titres";

    protected $guarded = [];

    public function chapitres()
    {
        return $this->hasMany(Chapitre::class);
    }
    
}
