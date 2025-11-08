<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeTaxe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'type_taxes';

    protected $fillable = [
        'code',
        'name',
        'description',
        'actif',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Scope pour récupérer uniquement les types actifs
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Relation avec les taxes
     */
    public function taxes()
    {
        return $this->hasMany(Taxe::class, 'type_taxe_id');
    }
}

