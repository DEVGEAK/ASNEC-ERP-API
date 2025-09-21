<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id_contenant';
    protected $guarded = [];

    protected $casts = [
        'volume_ml' => 'decimal:2',
        'sterilise' => 'boolean',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour les enums
     */
    public const TYPE_CONTENANT_OPTIONS = ['tube', 'pot', 'flacon'];
    public const ADDITIF_OPTIONS = ['EDTA', 'citrate', 'héparine', 'aucun'];
    public const MATERIAU_OPTIONS = ['plastique', 'verre'];

    /**
     * Relations
     */
    public function typePrelevements(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            TypePrelevement::class,
            'type_prelevement_contenant',
            'id_contenant',
            'id_type_prelevement'
        )->withPivot(['is_active'])->withTimestamps();
    }

    public function typePrelevementsActifs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->typePrelevements()->wherePivot('is_active', true);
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
        return $query->where('type_contenant', $type);
    }

    public function scopeByMateriau($query, $materiau)
    {
        return $query->where('materiau', $materiau);
    }

    public function scopeSterilise($query, $sterilise = true)
    {
        return $query->where('sterilise', $sterilise);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('code_contenant', 'like', "%{$search}%")
              ->orWhere('libelle', 'like', "%{$search}%")
              ->orWhere('couleur_bouchon', 'like', "%{$search}%");
        });
    }

    /**
     * Accessors
     */
    public function getFormattedVolumeAttribute()
    {
        if (!$this->volume_ml) {
            return 'Non défini';
        }

        return $this->volume_ml . ' ml';
    }

    public function getFormattedTypeContenant()
    {
        return ucfirst($this->type_contenant);
    }

    public function getFormattedMateriau()
    {
        return ucfirst($this->materiau);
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