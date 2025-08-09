<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InitialisationBudget extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "initialisation_budgets";

    protected $guarded = [];

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function documents_strategique(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentStrategique::class, "documents_strategique_id");
    }

    public function ligne_budgetaire_element_document()
    {
        return $this->hasMany(LigneBudgetaireElementDocument::class, "initialisation_budget_id");
    }
}
