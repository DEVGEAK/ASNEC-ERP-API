<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeEquipement extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id_type_equipement';
    protected $table = 'type_equipements';
    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean'
    ];

    /**
     * Relations
     */
    public function equipements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Equipement::class, 'type_equipement_id', 'id_type_equipement');
    }

    public function equipementsActifs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Equipement::class, 'type_equipement_id', 'id_type_equipement')->where('actif', true);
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

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('code_type_equipement', 'like', "%{$search}%")
              ->orWhere('libelle', 'like', "%{$search}%");
        });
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