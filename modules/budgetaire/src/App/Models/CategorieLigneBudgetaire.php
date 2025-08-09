<?php

namespace Asnec\Budgetaire\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategorieLigneBudgetaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "categorie_ligne_budgets";

    protected $guarded = [];

    public function ligne_budgetaires(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LigneBudgetaire::class, "classe_lignes_budgetaire_d");
    }

    public function classes()
    {
        return $this->belongsTo(ClasseLigneBudgetaire::class, "classe_lignes_budgetaires");
    }
}
