<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjetEtiquette extends Model
{
    use HasFactory;

    protected $table = 'projet_etiquettes';

    protected $fillable = [
        'projet_id',
        'nom',
        'couleur',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function taches()
    {
        return $this->belongsToMany(Tache::class, 'tache_etiquettes', 'etiquette_id', 'tache_id');
    }
}
