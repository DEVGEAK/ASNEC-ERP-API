<?php

namespace Asnec\Raa\App\Models;

use App\Models\Personne;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Raa\App\Models\InfosSanitairePatient\InformationSanitaire;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Profession;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function rendez_vous(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RendezVous::class);
    }

    public function receptions()
    {
        return $this->hasMany(Reception::class, "patient_id");
    }

    public function information_sanitaires(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(InformationSanitaire::class, "patient_id");
    }

    public function personne(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Personne::class);
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function getFullNameAttribute(): string
    {
        return $this->personne->nom . ' ' . $this->personne->prenom;
    }

    public function factures(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function admissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Admission::class);
    }

    public function type_patients(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TypePatient::class);
    }

    public function current_type(): \Illuminate\Database\Eloquent\Relations\HasMany {
        return $this->hasMany(TypePatient::class)
            ->orderBy('created_at', 'desc')
            ->limit(1);
    }

    public function patient_assurances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PatientAssurance::class, 'patient_id');
    }

    public function assurances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Assurance::class, 'patient_id');
    }

    public function profession(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Profession::class, 'profession_id');
    }

    public function consultations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Consultation::class, "patient_id");
    }

    /**
     * Historique des créations et modifications du patient
     */
    public function historique_create_edits()
    {
        return $this->hasMany(HistoriqueCreateEdit::class, 'patient_id');
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Modules\Raa\Database\factories\PatientFactory::new();
    }
}
