<?php

namespace Asnec\Budgetaire\App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ressource extends Model
{
    protected $fillable = [
        'titre',
        'description',
        'montant',
        'type',
        'element_document_id',
        'created_by'
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function elementDocument(): BelongsTo
    {
        return $this->belongsTo(ElementDocument::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
} 