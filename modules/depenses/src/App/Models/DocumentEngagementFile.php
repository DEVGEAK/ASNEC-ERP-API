<?php

namespace Asnec\Depenses\App\Models;

use App\Models\File;
use Asnec\Budgetaire\App\Models\ElementDocument;
use Asnec\Budgetaire\App\Models\LigneBudgetaire;
use Illuminate\Database\Eloquent\Model;

class DocumentEngagementFile extends Model
{
    protected $guarded = [];

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function document_engagement()
    {
        return $this->belongsTo(DocumentEngagement::class);
    }

    public function element_document()
    {
        return $this->belongsTo(ElementDocument::class);
    }

    public function ligne_budgetaire()
    {
        return $this->belongsTo(LigneBudgetaire::class);
    }
}