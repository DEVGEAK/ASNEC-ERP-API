<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeCompteBancaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'type_compte_bancaires';

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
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
        $lastType = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastType ? $lastType->id + 1 : 1;

        return 'TCB' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function comptes()
    {
        return $this->hasMany(CompteBancaire::class, 'type_compte_id');
    }

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeInactif($query)
    {
        return $query->where('actif', false);
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }
}
