<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReductionPrestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'reduction_prestation';

    protected $fillable = [
        'reduction_id',
        'prestation_id',
        'status',
        'date_approuve',
        'date_refus',
        'montant_reduction',
        'motif_refus',
        'motif_acceptation',
        'refused_by',
        'approuved_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date_approuve' => 'datetime',
        'date_refus' => 'datetime',
        'montant_reduction' => 'double',
    ];

    /**
     * Relation avec la prestation
     */
    public function prestation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    /**
     * Relation avec la réduction
     */
    public function reduction(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Reduction::class, 'reduction_id');
    }

    /**
     * Relation avec l'utilisateur qui a refusé
     */
    public function refusedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'refused_by');
    }

    /**
     * Relation avec l'utilisateur qui a approuvé
     */
    public function approuvedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'approuved_by');
    }

    /**
     * Relation avec l'utilisateur qui a créé
     */
    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a mis à jour
     */
    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'updated_by');
    }
}

