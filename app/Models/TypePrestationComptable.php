<?php

namespace App\Models;

use Asnec\Budget\App\Models\PlanComptable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypePrestationComptable extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'types_prestations_comptables';

    protected $guarded = [];

    protected $casts = [
        'tva' => 'boolean',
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

        return 'TPC' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    // Relations
    public function compteVente()
    {
        return $this->belongsTo(PlanComptable::class, 'compte_vente_id');
    }

    public function compteAchat()
    {
        return $this->belongsTo(PlanComptable::class, 'compte_achat_id');
    }

    public function compteStock()
    {
        return $this->belongsTo(PlanComptable::class, 'compte_stock_id');
    }

    // Scopes
    public function scopeByNature($query, $nature)
    {
        return $query->where('nature', $nature);
    }

    public function scopeService($query)
    {
        return $query->where('nature', 'SERVICE');
    }

    public function scopeArticle($query)
    {
        return $query->where('nature', 'ARTICLE');
    }

    public function scopeAvecTva($query)
    {
        return $query->where('tva', true);
    }

    public function scopeSansTva($query)
    {
        return $query->where('tva', false);
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }
}
