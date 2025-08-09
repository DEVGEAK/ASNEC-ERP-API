<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Budgetaire\App\Models\LigneBudgetaire;
use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentEngagement extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function lignesBesoin(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LigneBesoin::class, 'document_engagement_id');
    }

    public function expressionBesoin(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ExpressionBesoin::class, 'document_engagement_id');
    }

    public function Historique_documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentHistorique::class, 'document_engagement_id');
    }

    public function workflow_documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WorkflowDocument::class, 'document_engagement_id');
    }

    public function files(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentEngagementFile::class, 'document_engagement_id');
    }

    public function ligne_budgetaire(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LigneBudgetaire::class, 'ligne_budgetaire_id');
    }

    public function fournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'fournisseur_id');
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentEngagement::class, 'parent_id');
    }

    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentEngagement::class, 'parent_id');
    }

}
