<?php

namespace Asnec\Tickets\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $table = 'documents';

    protected $fillable = [
        'titre', 'nom_original', 'nom_stockage', 'chemin', 'mime_type', 'taille',
        'module', 'source_type', 'source_id',
        'tags', 'favori', 'archive', 'uploaded_by',
    ];

    protected $casts = [
        'tags'    => 'array',
        'favori'  => 'boolean',
        'archive' => 'boolean',
        'taille'  => 'integer',
    ];

    public function uploadeur()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function tickets()
    {
        return $this->belongsToMany(Ticket::class, 'ticket_documents', 'document_id', 'ticket_id')
                    ->withTimestamps();
    }
}
