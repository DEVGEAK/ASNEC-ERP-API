<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TacheCommentaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tache_commentaires';

    protected $fillable = [
        'tache_id',
        'user_id',
        'parent_commentaire_id',
        'contenu',
        'edited_at',
    ];

    protected $casts = [
        'edited_at' => 'datetime',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeRacines($query)
    {
        return $query->whereNull('parent_commentaire_id');
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function tache()
    {
        return $this->belongsTo(Tache::class, 'tache_id');
    }

    public function parent()
    {
        return $this->belongsTo(TacheCommentaire::class, 'parent_commentaire_id');
    }

    public function reponses()
    {
        return $this->hasMany(TacheCommentaire::class, 'parent_commentaire_id')->orderBy('created_at');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function estModifie(): bool
    {
        return !is_null($this->edited_at);
    }
}
