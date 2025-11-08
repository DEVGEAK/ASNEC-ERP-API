<?php

namespace Asnec\Crm\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RaisonGagne extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'raison_gagne';

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
    ];

    /**
     * Relation avec l'utilisateur qui a créé
     */
    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié
     */
    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope pour récupérer les raisons actives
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
     * Relation avec les leads gagnés
     */
    public function leads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Lead::class, 'raison_gagne_id');
    }

    /**
     * Relation avec les opportunités gagnées
     */
    public function opportunites(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Opportunite::class, 'raison_gagne_id');
    }
}

