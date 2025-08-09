<?php

namespace Asnec\Budgetaire\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ElementDocumentRessource extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "element_document_ressource";

    protected $guarded = [];

    public function element_document(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ElementDocument::class, "element_document_id");
    }

    public function ressource(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Ressource::class, "ressource_id");
    }
}
