<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MethodeAnalyse extends Model
{
    use HasFactory, SoftDeletes;

    // protected $primaryKey = 'id'; // Utilise la clé primaire par défaut 'id'
    protected $guarded = [];

    protected $casts = [
        'duree_analyse_minutes' => 'integer',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour les enums
     */
    public const TYPE_ANALYSE_OPTIONS = ['hématologie', 'biochimie', 'microbiologie'];

    /**
     * Relations
     */
    public function typePrelevements(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            TypePrelevement::class,
            'type_prelevement_methode',
            'id',
            'id_type_prelevement'
        )->withPivot(['is_active'])->withTimestamps();
    }

    public function typePrelevementsActifs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->typePrelevements()->wherePivot('is_active', true);
    }

    public function equipements(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            Equipement::class,
            'equipement_methode',
            'id',
            'id_equipement'
        )->withPivot(['is_active'])->withTimestamps();
    }

    public function equipementsActifs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->equipements()->wherePivot('is_active', true);
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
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
        return $query->where('type_analyse', $type);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('code_methode', 'like', "%{$search}%")
              ->orWhere('libelle', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * Accessors
     */
    public function getFormattedDureeAnalyseAttribute()
    {
        if (!$this->duree_analyse_minutes) {
            return 'Non définie';
        }

        $hours = intval($this->duree_analyse_minutes / 60);
        $minutes = $this->duree_analyse_minutes % 60;

        if ($hours > 0) {
            return $hours . 'h' . ($minutes > 0 ? ' ' . $minutes . 'min' : '');
        }

        return $this->duree_analyse_minutes . ' min';
    }

    public function getFormattedTypeAnalyse()
    {
        return ucfirst($this->type_analyse);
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

        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
        });
    }
}