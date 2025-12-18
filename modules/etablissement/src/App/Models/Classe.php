<?php

namespace Asnec\Etablissement\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Classe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'classes';

    protected $guarded = [];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function niveau(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_id');
    }

    public function inscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Inscription::class, 'classe_id');
    }

    /**
     * Obtenir les élèves de la classe via les inscriptions actives
     */
    public function eleves(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(
            Eleve::class,
            Inscription::class,
            'classe_id', // Foreign key on inscriptions table
            'id', // Foreign key on eleves table
            'id', // Local key on classes table
            'eleve_id' // Local key on inscriptions table
        )->whereIn('inscriptions.statut_inscription', ['inscription', 'reinscription']);
    }
}

