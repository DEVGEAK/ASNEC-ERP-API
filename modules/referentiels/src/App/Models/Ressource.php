<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ressource extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $table = "ressources";

    public function categorie_ressource(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategorieRessource::class, "categorie_ressource_id");
    }
}
