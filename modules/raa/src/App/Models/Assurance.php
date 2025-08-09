<?php

namespace Asnec\Raa\App\Models;

use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assurance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'assurances';

    protected $guarded = [];

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'assureur_id');
    }

    public function patient_assurances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PatientAssurance::class, 'assurance_id');
    }

    public function assurance_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AssurancePrestation::class, 'assurance_id');
    }

    public function type_patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypePatient::class, 'type_patient_id');
    }

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }
}
