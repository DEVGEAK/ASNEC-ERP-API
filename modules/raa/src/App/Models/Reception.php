<?php

namespace Asnec\Raa\App\Models;

use Asnec\Consultations\App\Models\Consultation;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reception extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'receptions';

    protected $guarded = [];

    public function factures(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Facture::class, 'reception_id');
    }

    public function admissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Admission::class, 'reception_id');
    }

    public function admission()
    {
        return $this->hasOne(Admission::class, 'reception_id');
    }

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Reception::class, "parent_id");
    }

    public function enfants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reception::class, "parent_id");
    }

    public function consultations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Consultation::class, "reception_id");
    }

    public function structure_reference(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, "structure_id_reference");
    }

    public function archived_by(){
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function structure_partenaire(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'structure_partenaire_id');
    }

    public function prescriptions_examens(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Asnec\Laboratoires\App\Models\PrescriptionExamen::class, 'reception_id');
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Modules\Raa\Database\factories\ReceptionFactory::new();
    }
}
