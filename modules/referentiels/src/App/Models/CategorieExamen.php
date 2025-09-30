<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Asnec\Users\App\Models\User;

class CategorieExamen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'categorie_examens';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'libelle',
        'department_id',
        'status',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        // Attributs à cacher si nécessaire
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeActif($query)
    {
        return $query->where('status', true);
    }

    /**
     * Scope pour filtrer par département
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope pour rechercher dans code et libellé
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('code', 'like', "%{$term}%")
              ->orWhere('libelle', 'like', "%{$term}%");
        });
    }

    /**
     * Scope pour vérifier l'unicité du code
     */
    public function scopeByCode($query, $code)
    {
        return $query->where('code', $code);
    }

    // Relations

    /**
     * Relation avec le département
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Utilisateur qui a créé l'enregistrement
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Utilisateur qui a modifié l'enregistrement
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Mutateur pour s'assurer que le code est en majuscules
     */
    public function setCodeAttribute($value)
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }

    /**
     * Mutateur pour nettoyer le libellé
     */
    public function setLibelleAttribute($value)
    {
        $this->attributes['libelle'] = trim($value);
    }
}