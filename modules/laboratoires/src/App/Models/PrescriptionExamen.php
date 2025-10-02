<?php

namespace Asnec\Laboratoires\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PrescriptionExamen extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'prescripteur_id',
        'prescripteur',
        'telephone_prescripteur',
        'consultation_id',
        'reception_id',
        'date_prescription',
        'renseignements_cliniques',
        'diagnostic_provisoire',
        'traitement_en_cours',
        'niveau_priorite',
        'statut_paiement',
        'statut',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'date_prescription' => 'datetime',
        'niveau_priorite' => 'string',
        'statut_paiement' => 'string',
        'statut' => 'string'
    ];

    /**
     * Relation avec le prescripteur (agent)
     */
    public function prescripteur(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Agent::class, 'prescripteur_id');
    }

    /**
     * Relation avec la consultation
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(\Asnec\Consultations\App\Models\Consultation::class, 'consultation_id');
    }

    /**
     * Relation avec la réception
     */
    public function reception(): BelongsTo
    {
        return $this->belongsTo(\Asnec\Raa\App\Models\Reception::class, 'reception_id');
    }

    /**
     * Relation avec les examens prescrits
     */
    public function examens_prescrits(): HasMany
    {
        return $this->hasMany(ExamenPrescrit::class, 'prescription_examen_id');
    }

    /**
     * Relation avec l'utilisateur créateur
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur modificateur
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }
}
