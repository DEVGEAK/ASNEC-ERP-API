<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParametreAnalyse extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'parametres_analyse';

    protected $fillable = [
        'code',
        'libelle',
        'unite',
        'type_resultat_id',
        'decimales',
        'methode_analyse_id',
        'description',
        'actif',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'decimales' => 'integer',
        'actif' => 'boolean'
    ];

    /**
     * Relations
     */
    public function typeResultat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypeResultat::class, 'type_resultat_id');
    }

    public function methodeAnalyse(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MethodeAnalyse::class, 'methode_analyse_id');
    }

    public function configuration(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ParametreConfiguration::class, 'parametre_analyse_id');
    }

    public function valeursReference(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ValeurReference::class, 'parametre_analyse_id');
    }

    public function valeursCritiques(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ValeurCritique::class, 'parametre_analyse_id');
    }

    public function reglesInterpretation(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RegleInterpretation::class, 'parametre_analyse_id');
    }

    public function modelesCommentaires(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ModeleCommentaire::class, 'parametre_analyse_id');
    }

    public function examens(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            Examen::class,
            'examen_parametres',
            'parametre_id',
            'examen_id'
        )->withPivot([
            'groupe_id',
            'ordre_affichage',
            'obligatoire',
            'afficher_dans_rapport',
            'largeur_colonne'
        ])->withTimestamps();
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

    public function scopeByType($query, $typeId)
    {
        return $query->where('type_resultat_id', $typeId);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('code', 'like', "%{$search}%")
              ->orWhere('libelle', 'like', "%{$search}%");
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

    /**
     * Boot method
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