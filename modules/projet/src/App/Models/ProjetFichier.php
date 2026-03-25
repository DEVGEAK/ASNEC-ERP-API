<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjetFichier extends Model
{
    use SoftDeletes;

    protected $table    = 'projet_fichiers';
    public    $timestamps = false;

    protected $fillable = [
        'projet_id', 'uploaded_by',
        'nom_original', 'nom_stockage', 'chemin', 'mime_type', 'taille',
    ];

    protected $casts = [
        'taille'     => 'integer',
        'created_at' => 'datetime',
    ];

    protected $appends = ['url', 'taille_formatee'];

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->chemin);
    }

    public function getTailleFormateeAttribute(): string
    {
        $b = $this->taille;
        if ($b < 1024)    return $b . ' B';
        if ($b < 1048576) return round($b / 1024, 1) . ' KB';
        return round($b / 1048576, 1) . ' MB';
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
