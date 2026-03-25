<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Phase extends Model
{
    use HasFactory;

    protected $table = 'phases';

    protected $fillable = [
        'projet_id',
        'responsable_id',
        'nom',
        'description',
        'ordre',
        'statut',
        'couleur',
        'date_debut_prevue',
        'date_fin_prevue',
        'date_debut_reelle',
        'date_fin_reelle',
    ];

    protected $casts = [
        'ordre'            => 'integer',
        'date_debut_prevue'  => 'date',
        'date_fin_prevue'    => 'date',
        'date_debut_reelle'  => 'date',
        'date_fin_reelle'    => 'date',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeOrdonnes($query)
    {
        return $query->orderBy('ordre');
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function taches()
    {
        return $this->hasMany(Tache::class, 'phase_id');
    }

    public function jalons()
    {
        return $this->hasMany(Jalon::class, 'phase_id');
    }
}
