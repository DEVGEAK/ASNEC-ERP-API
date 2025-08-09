<?php

namespace Asnec\Depenses\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BonCaisse extends Model
{
    protected $fillable = [
        'ref',
        'date_emission',
        'montant',
        'mandat_id',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'date_emission' => 'date',
        'montant' => 'decimal:2'
    ];

    /**
     * Relation avec le mandat
     */
    public function mandat(): BelongsTo
    {
        return $this->belongsTo(Mandat::class);
    }

    /**
     * Relation avec l'utilisateur qui a créé le bon de caisse
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a mis à jour le bon de caisse
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
