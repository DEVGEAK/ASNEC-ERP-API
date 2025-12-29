<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Comptabilite\App\Models\Taxe;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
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
        'type',
        'compte_base_id',
        'compte_stock_plan_comptable_id',
        'compte_variation_stock_plan_comptable_id',
        'compte_plan_comptable_vente_id',
        'compte_plan_comptable_achat_id',
        'compte_defaut_vente_id',
        'compte_defaut_achat_id',
        'created_by',
        'updated_by',
    ];

    /**
     * Les attributs qui doivent être castés
     */
    protected $casts = [
        'type' => 'string',
        'compte_base_id' => 'integer',
        'compte_stock_plan_comptable_id' => 'integer',
        'compte_variation_stock_plan_comptable_id' => 'integer',
        'compte_plan_comptable_vente_id' => 'integer',
        'compte_plan_comptable_achat_id' => 'integer',
        'compte_defaut_vente_id' => 'integer',
        'compte_defaut_achat_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Asnec\Stocks\database\factories\CategoriePrestationFactory::new();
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

    public function prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Prestation::class, 'categorie_prestation_id');
    }
    
    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Article::class, 'categorie_prestation_id');
    }
    
    public function services(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Service::class, 'categorie_prestation_id');
    }

    public function categoriesBienServices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Asnec\Referentiels\App\Models\CategoryBienService::class, 'categorie_prestation_id');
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
     * Relation avec les taxes (many-to-many)
     * Filtre uniquement les taxes avec parent_id null et charge leurs enfants
     */
    public function taxes(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Taxe::class, 'taxe_categorie_prestation', 'categorie_prestation_id', 'taxe_id')
            ->whereNull('parent_id')
            ->with('enfants')
            ->withTimestamps();
    }

    /**
     * Relation avec le compte comptable de base (HT)
     */
    public function compteBasePlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_base_id');
    }

    /**
     * Relation avec le compte comptable pour le stock
     */
    public function compteStockPlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_stock_plan_comptable_id');
    }

    /**
     * Relation avec le compte comptable pour la variation de stock
     */
    public function compteVariationStockPlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_variation_stock_plan_comptable_id');
    }

    /**
     * Relation avec le compte comptable pour la vente
     */
    public function compteVentePlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_plan_comptable_vente_id');
    }

    /**
     * Relation avec le compte comptable pour l'achat
     */
    public function compteAchatPlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_plan_comptable_achat_id');
    }

    /**
     * Relation avec le compte comptable par défaut pour la vente
     */
    public function compteDefautVentePlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_defaut_vente_id');
    }

    /**
     * Relation avec le compte comptable par défaut pour l'achat
     */
    public function compteDefautAchatPlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_defaut_achat_id');
    }
}

