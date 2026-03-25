<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jalon extends Model
{
    use HasFactory;

    protected $table = 'jalons';

    protected $fillable = [
        'projet_id',
        'phase_id',
        'nom',
        'description',
        'date_cible',
        'date_atteinte',
        'statut',
    ];

    protected $casts = [
        'date_cible'    => 'date',
        'date_atteinte' => 'date',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeAtteints($query)
    {
        return $query->where('statut', 'atteint');
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeManques($query)
    {
        return $query->where('statut', 'manque');
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function phase()
    {
        return $this->belongsTo(Phase::class, 'phase_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function estAtteint(): bool
    {
        return $this->statut === 'atteint';
    }

    public function estDepasse(): bool
    {
        return $this->statut === 'en_attente' && $this->date_cible->isPast();
    }
}
