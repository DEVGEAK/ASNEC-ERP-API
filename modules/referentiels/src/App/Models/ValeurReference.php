<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ValeurReference extends Model
{
    use HasFactory;

    protected $table = 'valeurs_reference';

    protected $fillable = [
        'parametre_analyse_id',
        'sexe',
        'age_min',
        'age_max',
        'condition_physiologique',
        'semaine_grossesse',
        'valeur_min',
        'valeur_max',
        'valeur_texte',
        'unite',
        'population',
        'commentaire',
        'actif'
    ];

    protected $casts = [
        'age_min' => 'integer',
        'age_max' => 'integer',
        'semaine_grossesse' => 'integer',
        'valeur_min' => 'decimal:2',
        'valeur_max' => 'decimal:2',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour sexe
     */
    public const SEXE_OPTIONS = ['M', 'F', 'Tous'];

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
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeBySexe($query, $sexe)
    {
        return $query->where(function ($q) use ($sexe) {
            $q->where('sexe', $sexe)->orWhere('sexe', 'Tous');
        });
    }

    public function scopeByAge($query, $age)
    {
        return $query->where(function ($q) use ($age) {
            $q->where(function ($subQ) use ($age) {
                $subQ->whereNull('age_min')->whereNull('age_max');
            })->orWhere(function ($subQ) use ($age) {
                $subQ->where('age_min', '<=', $age)->where('age_max', '>=', $age);
            });
        });
    }
}