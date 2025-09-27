<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CategoriePrestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Asnec\Referentiels\database\factories\CategoriePrestationFactory::new();
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_categorie_prestation_sys = self::generateSystemCode();
            if (isset($model->name) && empty($model->slug)) {
                $model->slug = Str::slug($model->name);
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('name') && empty($model->slug)) {
                $model->slug = Str::slug($model->name);
            }
        });
    }

    public static function generateSystemCode()
    {
        $prefix = 'CAT_PREST';
        $lastCategory = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastCategory ? $lastCategory->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function prestations(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Prestation::class, CategoryBienService::class, 'categorie_prestation_id', 'categories_bien_service_id');
    }

    public function categoriesBienServices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CategoryBienService::class, 'categorie_prestation_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
