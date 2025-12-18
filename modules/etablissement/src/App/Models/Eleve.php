<?php

namespace Asnec\Etablissement\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Eleve extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'eleves';

    protected $guarded = [];

    protected $casts = [
        'date_naissance' => 'date',
        'date_inscription' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->code)) {
                $model->code = self::generateCode();
            }
        });
    }

    public static function generateCode()
    {
        $prefix = 'ELE';
        $lastEleve = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastEleve ? $lastEleve->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function etablissement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'etablissement_id');
    }

    public function inscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Inscription::class, 'eleve_id');
    }

    /**
     * Obtenir l'inscription active de l'élève
     */
    public function inscriptionActive(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Inscription::class, 'eleve_id')
            ->whereIn('statut_inscription', ['inscription', 'reinscription'])
            ->latest('annee_scolaire_id');
    }

    /**
     * Obtenir la classe actuelle via l'inscription active
     */
    public function getClasseAttribute()
    {
        return $this->inscriptionActive?->classe;
    }
}

