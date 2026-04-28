<?php

namespace Asnec\Settings\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentEntreprise extends Model
{
    use HasFactory;

    protected $table = 'documents_entreprise';

    protected $fillable = [
        'entreprise_id',
        'type_document',
        'nom_fichier',
        'chemin_fichier',
        'extension',
        'taille',
        'description',
        'date_document',
        'date_expiration',
    ];

    protected $casts = [
        'taille' => 'integer',
        'date_document' => 'date',
        'date_expiration' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }
}
