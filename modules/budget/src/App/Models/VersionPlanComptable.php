<?php

namespace Asnec\Budget\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VersionPlanComptable extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'version_plan_comptable';

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_version_plan_comptable_sys = self::generateCode();
        });
    }

    public static function generateCode()
    {
        $lastVersion = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNumber = $lastVersion ? $lastVersion->id + 1 : 1;
        
        return 'VPC' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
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

    public function planComptables(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PlanComptable::class, 'version_plan_comptable_id');
    }

    public function pays(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            \Asnec\Comptabilite\App\Models\Pays::class,
            'version_plan_comptable_pays',
            'version_plan_comptable_id',
            'pays_id'
        );
    }

    public function scopeByName($query, $name)
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    public function scopeByCodeVersion($query, $code)
    {
        return $query->where('code_version_plan_comptable', $code);
    }

    public function scopeByCodeVersionSys($query, $code)
    {
        return $query->where('code_version_plan_comptable_sys', $code);
    }
}