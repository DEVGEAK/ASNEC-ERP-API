<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reduction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'reductions';

    protected $fillable = [
        'facture_id',
        'created_by',
        'updated_by',
    ];

    /**
     * Relation avec la facture
     */
    public function facture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    /**
     * Relation avec les prestations de réduction
     */
    public function reduction_prestations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReductionPrestation::class, 'reduction_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé la réduction
     */
    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a mis à jour la réduction
     */
    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'updated_by');
    }
}

