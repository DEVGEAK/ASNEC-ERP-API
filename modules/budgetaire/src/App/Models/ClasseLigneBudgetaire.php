<?php

namespace Asnec\Budgetaire\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClasseLigneBudgetaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "classe_lignes_budgetaires";

    protected $guarded = [];

    public function categorie_ligne_budgetaires(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CategorieLigneBudgetaire::class, "classe_lignes_budgetaire_d");
    }
}
