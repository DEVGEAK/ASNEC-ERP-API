<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TacheDependance extends Model
{
    use HasFactory;

    protected $table = 'tache_dependances';

    public $timestamps = false;

    protected $fillable = [
        'tache_id',
        'tache_predecesseur_id',
        'type',
        'decalage_jours',
    ];

    protected $casts = [
        'decalage_jours' => 'integer',
        'created_at'     => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function tache()
    {
        return $this->belongsTo(Tache::class, 'tache_id');
    }

    public function predecesseur()
    {
        return $this->belongsTo(Tache::class, 'tache_predecesseur_id');
    }
}
