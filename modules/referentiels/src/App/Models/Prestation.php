<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Consultations\App\Models\MedicamentPrescrit;
use Asnec\Consultations\App\Models\SoinPrescrit;
use Asnec\Consultations\App\Models\ExamenPrescrit;
use Asnec\Raa\App\Models\AssurancePrestation;
use Asnec\Raa\App\Models\InfosSanitairePatient\Antecedent;
use Asnec\Raa\App\Models\InfosSanitairePatient\AntOrdonnance;
use Asnec\Raa\App\Models\Paiement;
use Asnec\Raa\App\Models\PaiementPrestation;
use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Raa\App\Models\ReductionPrestation;
use App\Models\TypePrestationComptable;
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
        return \Asnec\Referentiels\database\factories\PrestationFactory::new();
    }

    public static function generateSystemCode()
    {
        $prefix = 'PREST';
        $lastPrestation = self::withTrashed()->orderBy('id', 'desc')->first();
        $nextNumber = $lastPrestation ? $lastPrestation->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function ant_ordonances()
    {
        return $this->hasMany(AntOrdonnance::class, "prestation_id");
    }

    public function antecedents()
    {
        return $this->hasMany(Antecedent::class, "prestation_id");
    }

    public function departments(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_prestation',
            'prestation_id', 'department_id')->withPivot('is_active');
    }

    public function current_tarification()
    {
        return $this->belongsToMany(Tarification::class, 'prestation_tarification',
            'prestation_id', 'tarification_id')
            ->withPivot(['status', 'type_tarif', 'date_fin'])
            ->withTimestamps()
            ->orderBy('prestation_tarification.created_at', 'desc')
            ->limit(1);
    }

    public function tarifications(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Tarification::class, 'prestation_tarification',
            'prestation_id', 'tarification_id')
            ->withPivot(['status', 'type_tarif', 'date_fin'])
            ->withTimestamps();
    }

    public function categories_bien_service(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategoryBienService::class);
    }

    public function categoriePrestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategoriePrestation::class, 'categorie_prestation_id');
    }

    public function categoriePrestationViaCategory(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(CategoriePrestation::class, CategoryBienService::class, 'id', 'id', 'categories_bien_service_id', 'categorie_prestation_id');
    }

    public function paiements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function type_prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypePrestation::class);
    }

    public function assurance_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AssurancePrestation::class);
    }

    public function prestation_tarifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PrestationTarification::class);
    }

    public function reduction_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReductionPrestation::class);
    }

    public function paiement_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaiementPrestation::class);
    }

    public function soinPrescrits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SoinPrescrit::class, "prestation_id");
    }

    public function medicamentPrescrits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MedicamentPrescrit::class, "prestation_id");
    }

    public function examenPrescrits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExamenPrescrit::class, "prestation_id");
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

    /**
     * Relation vers le type de prestation comptable
     */
    public function typePrestationComptable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypePrestationComptable::class, 'type_prestation_comptable_id');
    }
}
