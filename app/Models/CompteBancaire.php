<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompteBancaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'compte_bancaires';

    protected $guarded = [];

    protected $casts = [
        'solde_initial' => 'decimal:2',
        'decouvert_autorise' => 'decimal:2',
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
        $lastCompte = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastCompte ? $lastCompte->id + 1 : 1;

        return 'CB' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function typeCompte()
    {
        return $this->belongsTo(TypeCompteBancaire::class, 'type_compte_id');
    }

    public function scopeActif($query)
    {
        return $query->where('status', 'actif');
    }

    public function scopeInactif($query)
    {
        return $query->where('status', 'inactif');
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    public function scopeByBanque($query, $banque)
    {
        return $query->where('nom_banque', 'LIKE', "%{$banque}%");
    }

    public function scopeByType($query, $typeId)
    {
        return $query->where('type_compte_id', $typeId);
    }

    public function getSoldeActuelAttribute()
    {
        return $this->solde_initial;
    }

    public function getDecouvertRestantAttribute()
    {
        return $this->decouvert_autorise;
    }
}
