<?php

namespace Asnec\Consultations\App\Models;

use App\Models\Agent;
use Asnec\Raa\App\Models\Patient;
use Asnec\Raa\App\Models\Reception;
use Asnec\Referentiels\App\Models\Department;
use Asnec\Referentiels\App\Models\Plainte;
use Asnec\Referentiels\App\Models\Symptome;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Consultation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'consultations';

    protected $guarded = [];

    protected $casts = [
        'date_cons' => 'date',
        'date_fin' => 'datetime',
        'date_debut' => 'datetime',
        'duree_secondes' => 'integer'
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, "agent_id");
    }

    public function reception(): BelongsTo
    {
        return $this->belongsTo(Reception::class, "reception_id");
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, "patient_id");
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, "department_id");
    }

    public function created_by(): BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function updated_by(): BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    public function parametreVitaux(): HasOne
    {
        return $this->hasOne(ParametreVitaux::class);
    }

    public function prescriptionSoins(): HasMany
    {
        return $this->hasMany(PrescriptionSoin::class);
    }

    public function prescriptionExamens(): HasMany
    {
        return $this->hasMany(PrescriptionExamen::class);
    }

    public function diagnostiques(): HasMany
    {
        return $this->hasMany(DiagnostiqueConsultation::class);
    }

    public function hypotheses(): HasMany
    {
        return $this->hasMany(HypotheseConsultation::class);
    }

    public function ordonnances(): HasMany
    {
        return $this->hasMany(Ordonnance::class);
    }

    public function references(): HasMany
    {
        return $this->hasMany(Reference::class);
    }

    public function plaintes(): HasMany
    {
        return $this->hasMany(PlainteConsultation::class);
    }

    public function symptomes(): HasMany
    {
        return $this->hasMany(SymptomeConsultation::class);
    }

    public function files(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\File::class, 'consultation_file', 'consultation_id', 'file_id')->withTimestamps();
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function conclusionPatient(): BelongsTo
    {
        return $this->belongsTo(ConclusionPatient::class, 'conclusion_patient_id');
    }

    public function plainte(): BelongsTo
    {
        return $this->belongsTo(Plainte::class, 'plainte_id');
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Asnec\Consultations\Database\factories\ConsultationFactory::new();
    }
}
