<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TacheFichier extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tache_fichier';

    public $timestamps = false;

    protected $fillable = [
        'tache_id',
        'uploaded_by',
        'nom_original',
        'nom_stockage',
        'chemin',
        'mime_type',
        'taille',
    ];

    protected $casts = [
        'taille'     => 'integer',
        'created_at' => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function tache()
    {
        return $this->belongsTo(Tache::class, 'tache_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function getTailleFormateeAttribute(): string
    {
        $bytes = $this->taille;
        if ($bytes < 1024)       return $bytes . ' B';
        if ($bytes < 1048576)    return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 1) . ' MB';
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
