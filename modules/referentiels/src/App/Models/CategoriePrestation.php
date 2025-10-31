<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Comptabilite\App\Models\TauxTva;
use Asnec\Budget\App\Models\PlanComptable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CategoriePrestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code_categorie_prestation_sys',
        'code_categorie_prestation',
        'name',
        'slug',
        'taux_tva_vente_id',
        'taux_tva_achat_id',
        'compte_plan_comptable_vente_id',
        'compte_plan_comptable_achat_id',
        'created_by',
        'updated_by',
    ];

    /**
     * Les attributs qui doivent être castés
     */
    protected $casts = [
        'taux_tva_vente_id' => 'integer',
        'taux_tva_achat_id' => 'integer',
        'compte_plan_comptable_vente_id' => 'integer',
        'compte_plan_comptable_achat_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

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

    /**
     * Relation avec le taux de TVA pour les ventes
     */
    public function tauxTvaVente(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TauxTva::class, 'taux_tva_vente_id');
    }

    /**
     * Relation avec le taux de TVA pour les achats
     */
    public function tauxTvaAchat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TauxTva::class, 'taux_tva_achat_id');
    }

    /**
     * Relation avec le compte comptable pour les ventes
     */
    public function comptePlanComptableVente(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptable::class, 'compte_plan_comptable_vente_id');
    }

    /**
     * Relation avec le compte comptable pour les achats
     */
    public function comptePlanComptableAchat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptable::class, 'compte_plan_comptable_achat_id');
    }
}
