<?php

namespace Asnec\Budgetaire\App\Models;

use App\Models\Agent;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentSituation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "document_situations";

    protected $guarded = [];

    public function document_strategique(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentStrategique::class, "documents_strategique_id");
    }

    public function element_document(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ElementDocument::class, "element_document_id");
    }
}
