<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjetMembre extends Model
{
    use HasFactory;

    protected $table = 'projets_membres';

    protected $fillable = [
        'projet_id',
        'user_id',
        'role',
        'date_ajout',
        'date_retrait',
    ];

    protected $casts = [
        'date_ajout'   => 'date',
        'date_retrait' => 'date',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActifs($query)
    {
        return $query->whereNull('date_retrait');
    }

    public function scopeParRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }
}
