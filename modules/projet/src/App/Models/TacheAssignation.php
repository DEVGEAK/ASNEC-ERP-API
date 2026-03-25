<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TacheAssignation extends Model
{
    use HasFactory;

    protected $table = 'taches_assignation';

    protected $fillable = [
        'tache_id',
        'user_id',
        'assigned_by',
        'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function tache()
    {
        return $this->belongsTo(Tache::class, 'tache_id');
    }
}
