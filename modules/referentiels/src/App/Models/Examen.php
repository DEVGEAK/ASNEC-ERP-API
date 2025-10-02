<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Examen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'examens';

    protected $fillable = [
        'prestation_id',
        'code',
        'libelle',
        'categorie_examen_id',
        'abreviation',
        'description',
        'type_examen',
        'delai_rendu_heures',
        'a_jeun_requis',
        'instructions_patient',
        'instructions_prelevement',
        'necessite_validation_biologiste',
        'template_rapport',
        'actif',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'delai_rendu_heures' => 'integer',
        'a_jeun_requis' => 'boolean',
        'necessite_validation_biologiste' => 'boolean',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour les enums
     */
    public const TYPE_EXAMEN_OPTIONS = ['Simple', 'Composite', 'Calcule', 'Tableau', 'Graphique'];

    /**
     * Relations
     */
    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function categorieExamen(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategorieExamen::class, 'categorie_examen_id');
    }

    public function parametres(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            ParametreAnalyse::class,
            'examen_parametres',
            'examen_id',
            'parametre_id'
        )->withPivot([
            'groupe_id',
            'ordre_affichage',
            'obligatoire',
            'afficher_dans_rapport',
            'largeur_colonne'
        ])->withTimestamps();
    }

    public function conditionsPreanalytiques(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ConditionPreanalytique::class, 'examen_id');
    }

    public function modelesCommentaires(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ModeleCommentaire::class, 'examen_id');
    }

    public function reglesInterpretation(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RegleInterpretation::class, 'examen_id');
    }

    public function protocolesExamens(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProtocoleExamen::class, 'examen_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scopes
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeInactif($query)
    {
        return $query->where('actif', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type_examen', $type);
    }

    public function scopeByCategorie($query, $categorieId)
    {
        return $query->where('categorie_examen_id', $categorieId);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('code', 'like', "%{$search}%")
              ->orWhere('libelle', 'like', "%{$search}%")
              ->orWhere('abreviation', 'like', "%{$search}%");
        });
    }

    /**
     * Mutators
     */
    public function setCodeAttribute($value)
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }

    public function setLibelleAttribute($value)
    {
        $this->attributes['libelle'] = trim($value);
    }

    public function setAbreviationAttribute($value)
    {
        $this->attributes['abreviation'] = $value ? strtoupper(trim($value)) : null;
    }

    /**
     * Accessors
     */
    public function getFormattedDelaiAttribute()
    {
        if (!$this->delai_rendu_heures) {
            return '24 heures (défaut)';
        }

        if ($this->delai_rendu_heures < 24) {
            return $this->delai_rendu_heures . ' heure(s)';
        }

        $jours = floor($this->delai_rendu_heures / 24);
        $heures = $this->delai_rendu_heures % 24;

        return $jours . ' jour(s)' . ($heures > 0 ? ' et ' . $heures . ' heure(s)' : '');
    }

    public function getFormattedTypeExamenAttribute()
    {
        return ucfirst($this->type_examen);
    }

    /**
     * Boot method pour gérer les événements du modèle
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
            }
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });
    }
}