<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamenParametre extends Model
{
    use HasFactory;

    protected $table = 'examen_parametres';

    protected $fillable = [
        'examen_id',
        'parametre_id',
        'groupe_id',
        'ordre_affichage',
        'obligatoire',
        'afficher_dans_rapport',
        'largeur_colonne'
    ];

    protected $casts = [
        'ordre_affichage' => 'integer',
        'obligatoire' => 'boolean',
        'afficher_dans_rapport' => 'boolean',
        'largeur_colonne' => 'integer'
    ];

    /**
     * Relations
     */
    public function examen(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Examen::class, 'examen_id');
    }

    public function parametre(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ParametreAnalyse::class, 'parametre_id');
    }

    public function groupe(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GroupeParametre::class, 'groupe_id');
    }

    /**
     * Scopes
     */
    public function scopeObligatoire($query)
    {
        return $query->where('obligatoire', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('ordre_affichage');
    }

    public function scopeVisibleDansRapport($query)
    {
        return $query->where('afficher_dans_rapport', true);
    }
}