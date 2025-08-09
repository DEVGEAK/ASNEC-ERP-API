<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Consultations\App\Models\OrdonanceConsultation;
use Asnec\Consultations\App\Models\PrescriptionSoin;
use Asnec\Raa\App\Models\AssurancePrestation;
use Asnec\Raa\App\Models\InfosSanitairePatient\Antecedent;
use Asnec\Raa\App\Models\InfosSanitairePatient\AntOrdonnance;
use Asnec\Raa\App\Models\Paiement;
use Asnec\Raa\App\Models\PaiementPrestation;
use Asnec\Raa\App\Models\PrestationTarification;
use Asnec\Raa\App\Models\ReductionPrestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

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
            ->withPivot(['status', 'type_tarif', 'date_debut', 'date_fin'])
            ->withTimestamps()
            ->orderBy('prestation_tarification.created_at', 'desc')
            ->limit(1);
    }

    public function tarifications(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Tarification::class, 'prestation_tarification',
            'prestation_id', 'tarification_id')
            ->withPivot(['status', 'type_tarif', 'date_debut', 'date_fin'])
            ->withTimestamps();
    }

    public function categorie_prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CategoriePrestation::class);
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

    public function prescription_soins(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PrescriptionSoin::class, "prestation_id");
    }

    public function ordonance(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrdonanceConsultation::class, "prestation_id");
    }
}
