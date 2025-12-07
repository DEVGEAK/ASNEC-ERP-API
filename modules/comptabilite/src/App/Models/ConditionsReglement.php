<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConditionsReglement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'conditions_reglement';

    protected $guarded = [];

    protected $casts = [
        'nombre_jours' => 'integer',
        'fin_mois' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->code = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $lastCondition = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastCondition ? $lastCondition->id + 1 : 1;

        return 'CR' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleted_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    public function scopeByNombreJours($query, $jours)
    {
        return $query->where('nombre_jours', $jours);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActif($query)
    {
        return $query->where('status', 'actif');
    }

    public function scopeInactif($query)
    {
        return $query->where('status', 'inactif');
    }

    public function scopeFinMois($query)
    {
        return $query->where('fin_mois', true);
    }

    public function scopePasFinMois($query)
    {
        return $query->where('fin_mois', false);
    }
}

