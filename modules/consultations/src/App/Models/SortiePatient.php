<?php

namespace Asnec\Consultations\App\Models;

use Asnec\Raa\App\Models\Admission;
use Asnec\Raa\App\Models\Patient;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SortiePatient extends Model
{
    protected $table = 'sortie_patients';

    protected $guarded = [];

    public function consultation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Consultation::class, "consultation_id");
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, "department_id");
    }

    public function admission(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Admission::class, "admission_id");
    }

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class, "patient_id");
    }
}
