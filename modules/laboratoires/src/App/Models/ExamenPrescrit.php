<?php

namespace Asnec\Laboratoires\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamenPrescrit extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'prestation_id',
        'prescription_examen_id',
        'statut',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'statut' => 'string'
    ];

    /**
     * Relation avec la prestation
     */
    public function prestation(): BelongsTo
    {
        return $this->belongsTo(\Asnec\Referentiels\App\Models\Prestation::class, 'prestation_id');
    }

    /**
     * Relation avec la prescription d'examen
     */
    public function prescription_examen(): BelongsTo
    {
        return $this->belongsTo(PrescriptionExamen::class, 'prescription_examen_id');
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
