<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConditionPreanalytique extends Model
{
    use HasFactory;

    protected $table = 'conditions_preanalytiques';

    protected $fillable = [
        'examen_id',
        'type_condition',
        'description',
        'obligatoire',
        'message_patient'
    ];

    protected $casts = [
        'obligatoire' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour type_condition
     */
    public const TYPE_CONDITION_OPTIONS = [
        'JEJUNE',
        'HEURE_PRELEVEMENT',
        'MEDICAMENT',
        'ACTIVITE_PHYSIQUE',
        'HYDRATATION',
        'AUTRE'
    ];

    /**
     * Relations
     */
    public function examen(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Examen::class, 'examen_id');
    }

    /**
     * Scopes
     */
    public function scopeObligatoire($query)
    {
        return $query->where('obligatoire', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type_condition', $type);
    }
}