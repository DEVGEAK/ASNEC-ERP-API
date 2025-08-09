<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Budgetaire\App\Models\LigneBudgetaire;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mandat extends Model
{
    use SoftDeletes, HasFactory;

    protected $guarded = [];

    protected $casts = [
        'date_mandat' => 'date',
        'montant' => 'decimal:2'
    ];

    public function documentEngagement(): BelongsTo
    {
        return $this->belongsTo(DocumentEngagement::class, 'document_engagement_id');
    }

    public function ligneBudgetaire(): BelongsTo
    {
        return $this->belongsTo(LigneBudgetaire::class, 'ligne_budgetaire_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Mandat::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Mandat::class, 'parent_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
