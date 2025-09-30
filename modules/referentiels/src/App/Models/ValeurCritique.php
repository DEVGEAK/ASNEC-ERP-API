<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ValeurCritique extends Model
{
    use HasFactory;

    protected $table = 'valeurs_critiques';

    protected $fillable = [
        'parametre_analyse_id',
        'valeur_critique_min',
        'valeur_critique_max',
        'niveau_alerte',
        'action_requise',
        'delai_notification_minutes'
    ];

    protected $casts = [
        'valeur_critique_min' => 'decimal:2',
        'valeur_critique_max' => 'decimal:2',
        'delai_notification_minutes' => 'integer'
    ];

    /**
     * Les valeurs autorisées pour niveau_alerte
     */
    public const NIVEAU_ALERTE_OPTIONS = ['Attention', 'Alerte', 'Critique'];

    /**
     * Relations
     */
    public function parametreAnalyse(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ParametreAnalyse::class, 'parametre_analyse_id');
    }

    /**
     * Scopes
     */
    public function scopeByNiveau($query, $niveau)
    {
        return $query->where('niveau_alerte', $niveau);
    }
}