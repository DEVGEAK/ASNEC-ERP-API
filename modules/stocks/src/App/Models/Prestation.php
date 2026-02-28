<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\PaiementPrestation;
use Asnec\Comptabilite\App\Models\ReductionPrestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_prestation = self::generateSystemCode();
        });
    }

    protected static function newFactory()
    {
        return \Asnec\Stocks\database\factories\PrestationFactory::new();
    }

    public static function generateSystemCode()
    {
        $prefix = 'PREST';
        $lastPrestation = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastPrestation ? $lastPrestation->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function departments(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\Asnec\Referentiels\App\Models\Department::class, 'department_prestation',
            'prestation_id', 'department_id')->withPivot('is_active');
    }

    public function current_tarification()
    {
        return $this->belongsToMany(\Asnec\Referentiels\App\Models\Tarification::class, 'prestation_tarification',
            'prestation_id', 'tarification_id')
            ->withPivot(['status', 'type_tarif', 'date_fin'])
            ->withTimestamps()
            ->orderBy('prestation_tarification.created_at', 'desc')
            ->limit(1);
    }

    public function tarifications(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\Asnec\Referentiels\App\Models\Tarification::class, 'prestation_tarification',
            'prestation_id', 'tarification_id')
            ->withPivot(['status', 'type_tarif', 'date_fin'])
            ->withTimestamps();
    }

    public function categoriePrestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Referentiels\App\Models\CategoriePrestation::class, 'categorie_prestation_id');
    }

    public function paiements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function type_prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Referentiels\App\Models\TypePrestation::class);
    }

    public function reduction_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReductionPrestation::class);
    }

    public function paiement_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaiementPrestation::class);
    }

    /**
     * Relation vers l'article associé à cette prestation (relation 1:1)
     */
    public function article(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Article::class, 'prestation_id');
    }

    /**
     * Relation vers le service associé à cette prestation (relation 1:1)
     */
    public function service(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Service::class, 'prestation_id');
    }
}

