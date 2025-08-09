<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LigneBudgetaireElementDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ligne_budgt_el_document";

    protected $guarded = [];

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }
    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function element_document()
    {
        return $this->belongsTo(ElementDocument::class, "element_document_id");
    }

    public function ligne_budgetaire()
    {
        return $this->belongsTo(LigneBudgetaire::class, "ligne_budgetaire_id");
    }

    public function initialisation_budget()
    {
        return $this->belongsTo(InitialisationBudget::class, "initialisation_budget_id");
    }
}
