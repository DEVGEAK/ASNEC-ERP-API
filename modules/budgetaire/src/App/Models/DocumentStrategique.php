<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentStrategique extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "documents_strategiques";

    protected $guarded = [];

    public function created_by()
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentStrategique::class, "parent_id");
    }

    public function enfants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentStrategique::class, "parent_id");
    }

    public function document_situations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DocumentSituation::class, "documents_strategique_id");
    }

    public function elements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ElementDocument::class, "documents_strategique_id");
    }
}
