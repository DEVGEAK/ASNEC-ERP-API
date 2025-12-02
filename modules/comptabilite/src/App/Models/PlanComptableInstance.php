<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanComptableInstance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'plan_comptable';

    protected $guarded = [];

    protected $casts = [
        'niveau' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_plan_comptable_sys = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $lastPlanComptable = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNumber = $lastPlanComptable ? $lastPlanComptable->id + 1 : 1;
        
        return 'PCI' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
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

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'parent_id');
    }

    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PlanComptableInstance::class, 'parent_id');
    }

    public function modelePlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptable::class, 'modele_plan_comptable_id');
    }

    public function categorie(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategoriePlanComptable::class, 'categorie_plan_comptable_id');
    }

    public function versionPlanComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(VersionPlanComptable::class, 'version_plan_comptable_id');
    }

    public function scopeByNiveau($query, $niveau)
    {
        return $query->where('niveau', $niveau);
    }

    public function scopeByCode($query, $code)
    {
        return $query->where('code', $code);
    }

    public function scopeByCodePlanComptable($query, $codePlanComptable)
    {
        return $query->where('code_plan_comptable', $codePlanComptable);
    }

    public function scopeByCodePlanComptableSys($query, $codePlanComptableSys)
    {
        return $query->where('code_plan_comptable_sys', $codePlanComptableSys);
    }

    public function scopeByModelePlanComptable($query, $modeleId)
    {
        return $query->where('modele_plan_comptable_id', $modeleId);
    }

    public function scopeParents($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeChildren($query)
    {
        return $query->whereNotNull('parent_id');
    }

    public function scopeByLibelle($query, $libelle)
    {
        return $query->where('libelle', 'LIKE', "%{$libelle}%");
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByNature($query, $nature)
    {
        return $query->where('nature', $nature);
    }

    public function scopeByCategoriePlanComptable($query, $categorieId)
    {
        return $query->where('categorie_plan_comptable_id', $categorieId);
    }
}

