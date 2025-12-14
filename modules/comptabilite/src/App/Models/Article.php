<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'articles';

    protected $guarded = [];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Asnec\Comptabilite\database\factories\ArticleFactory::new();
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_article_sys = self::generateSystemCode();
        });
    }

    public static function generateSystemCode()
    {
        $prefix = 'ART';
        $lastArticle = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastArticle ? $lastArticle->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'destine_vente' => 'boolean',
        'perissable' => 'boolean',
        'acompte_autorise' => 'boolean',
        'is_active' => 'boolean',
        'stock_minimum' => 'integer'
    ];

    public function categoriePrestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategoriePrestation::class, 'categorie_prestation_id');
    }

    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function scopeActifs($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('categorie_prestation_id', $categoryId);
    }

    public function scopeDestineVente($query, $destineVente = true)
    {
        return $query->where('destine_vente', $destineVente);
    }

    public function scopePerissable($query, $perissable = true)
    {
        return $query->where('perissable', $perissable);
    }
}

