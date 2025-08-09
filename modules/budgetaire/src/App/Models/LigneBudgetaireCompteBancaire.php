<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LigneBudgetaireCompteBancaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "ligne_compte_banc";

    protected $guarded = [];

    public function compte_bancaire(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CompteBancaire::class, "compte_bancaire_id");
    }
}
