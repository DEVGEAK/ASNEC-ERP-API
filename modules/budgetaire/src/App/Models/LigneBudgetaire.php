<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LigneBudgetaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ligne_budgetaires";

    protected $guarded = [];

    public function ligne_budget_elements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LigneBudgetaireElementDocument::class, "ligne_budgetaire_id");
    }

    public function paragraphe(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Paragraphe::class);
    }
}
