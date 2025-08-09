<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ElementDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "element_documents";

    protected $guarded = [];

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function document_situations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentSituation::class, "element_document_id");
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ElementDocument::class, "parent_id");
    }

    public function enfants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ElementDocument::class, "parent_id");
    }

    public function document_strategique(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentStrategique::class, "documents_strategique_id");
    }

    public function ressources(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Ressource::class, 'element_document_ressource', 'element_document_id', 'ressource_id')
            ->withPivot('qte')
            ->withTimestamps();
    }

    public function ligne_budget_elements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LigneBudgetaireElementDocument::class, "element_document_id");
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, "department_id");
    }
}
