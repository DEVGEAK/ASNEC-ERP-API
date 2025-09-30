<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Asnec\Users\App\Models\User;

class ExamenTypePrelevementContenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'examen_type_prelevement_contenant';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'libelle',
        'examen_id',
        'type_prelevement_id',
        'contenant_id',
        'quantite',
        'ordre_priorite',
        'obligatoire',
        'commentaire',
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
            'obligatoire' => 'boolean',
            'quantite' => 'integer',
            'ordre_priorite' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Scope pour filtrer par examen
     */
    public function scopeByExamen($query, $examenId)
    {
        return $query->where('examen_id', $examenId);
    }

    /**
     * Scope pour filtrer par type de prélèvement
     */
    public function scopeByTypePrelevement($query, $typePrelevementId)
    {
        return $query->where('type_prelevement_id', $typePrelevementId);
    }

    /**
     * Scope pour filtrer par contenant
     */
    public function scopeByContenant($query, $contenantId)
    {
        return $query->where('contenant_id', $contenantId);
    }

    /**
     * Scope pour filtrer les éléments obligatoires
     */
    public function scopeObligatoire($query)
    {
        return $query->where('obligatoire', true);
    }

    /**
     * Scope pour ordonner par priorité
     */
    public function scopeOrderByPriorite($query)
    {
        return $query->orderBy('ordre_priorite', 'asc');
    }

    /**
     * Scope pour rechercher dans libellé et commentaire
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('libelle', 'like', "%{$term}%")
              ->orWhere('commentaire', 'like', "%{$term}%");
        });
    }

    // Relations

    /**
     * Relation avec l'examen
     * TODO: Créer le modèle Examen quand il sera disponible
     */
    // public function examen()
    // {
    //     return $this->belongsTo(Examen::class, 'examen_id');
    // }

    /**
     * Relation avec le type de prélèvement
     */
    public function typePrelevement()
    {
        return $this->belongsTo(TypePrelevement::class, 'type_prelevement_id');
    }

    /**
     * Relation avec le contenant
     */
    public function contenant()
    {
        return $this->belongsTo(Contenant::class, 'contenant_id', 'id_contenant');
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
     * Mutateur pour s'assurer que la quantité est positive
     */
    public function setQuantiteAttribute($value)
    {
        $this->attributes['quantite'] = max(1, (int)$value);
    }

    /**
     * Mutateur pour s'assurer que l'ordre de priorité est positif
     */
    public function setOrdrePrioriteAttribute($value)
    {
        $this->attributes['ordre_priorite'] = max(1, (int)$value);
    }
}