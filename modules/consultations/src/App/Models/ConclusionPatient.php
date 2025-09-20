<?php

namespace Asnec\Consultations\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConclusionPatient extends Model
{
    use HasFactory;

    protected $table = 'conclusion_patients';

    protected $fillable = [
        'name',
        'slug',
        'tag',
    ];

    public function consultations()
    {
        return $this->hasMany(Consultation::class, 'conclusion_patient_id');
    }
}
