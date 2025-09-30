<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModeleCommentaire extends Model
{
    use HasFactory;

    protected $table = 'modeles_commentaires';

    protected $fillable = [
        'parametre_analyse_id',
        'examen_id',
        'titre',
        'commentaire',
        'type_commentaire',
        'conditions_affichage',
        'categorie',
        'mots_cles',
        'utilisation_count',
        'actif'
    ];

    protected $casts = [
        'conditions_affichage' => 'array',
        'utilisation_count' => 'integer',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour type_commentaire
     */
    public const TYPE_COMMENTAIRE_OPTIONS = ['Technique', 'Clinique', 'Recommandation', 'Conclusion'];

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

    public function scopeByType($query, $type)
    {
        return $query->where('type_commentaire', $type);
    }

    public function scopeByCategorie($query, $categorie)
    {
        return $query->where('categorie', $categorie);
    }

    public function scopePopular($query)
    {
        return $query->orderBy('utilisation_count', 'desc');
    }
}