<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ObjetRelance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'objet_relances';

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
    ];

    /**
     * Relation avec l'utilisateur qui a créé
     */
    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié
     */
    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Relation avec les suivis de relances
     */
    public function suivis(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SuiviRelanceTiers::class, 'objet_relance_id');
    }

    /**
     * Scope pour récupérer les objets actifs
     */
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour rechercher par nom
     */
    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    /**
     * Obtenir le nombre de suivis associés
     */
    public function getNombreSuivisAttribute(): int
    {
        return $this->suivis()->count();
    }

    /**
     * Obtenir le nombre de suivis actifs (planifiés ou reportés)
     */
    public function getNombreSuivisActifsAttribute(): int
    {
        return $this->suivis()->whereIn('statut', ['PLANIFIE', 'REPORTE'])->count();
    }
}