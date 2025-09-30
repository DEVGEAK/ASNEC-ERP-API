<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegleInterpretation extends Model
{
    use HasFactory;

    protected $table = 'regles_interpretation';

    protected $fillable = [
        'parametre_analyse_id',
        'examen_id',
        'nom_regle',
        'condition_sql',
        'interpretation',
        'niveau_alerte',
        'couleur',
        'message_technique',
        'message_clinique',
        'action_recommandee',
        'ordre_priorite',
        'actif'
    ];

    protected $casts = [
        'ordre_priorite' => 'integer',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour niveau_alerte
     */
    public const NIVEAU_ALERTE_OPTIONS = ['Normal', 'Attention', 'Alerte', 'Critique'];

    /**
     * Relations
     */
    public function parametreAnalyse(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ParametreAnalyse::class, 'parametre_analyse_id');
    }

    public function examen(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Examen::class, 'examen_id');
    }

    /**
     * Scopes
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeByNiveau($query, $niveau)
    {
        return $query->where('niveau_alerte', $niveau);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('ordre_priorite');
    }
}