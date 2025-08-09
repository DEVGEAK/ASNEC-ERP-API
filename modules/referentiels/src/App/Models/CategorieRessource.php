<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategorieRessource extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $table = "categorie_ressources";

    public function ressources(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Ressource::class, "ressource_id");
    }
}
