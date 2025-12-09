<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoriqueFacture extends Model
{
    use HasFactory;

    protected $table = 'historique_factures';

    /**
     * Désactiver updated_at car l'historique ne doit pas être modifié
     */
    public $timestamps = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'facture_id',
        'action',
        'description',
        'user_id',
        'donnees',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'donnees' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Relation avec la facture
     */
    public function facture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    /**
     * Relation avec l'utilisateur qui a effectué l'action
     */
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Users\App\Models\User::class, 'user_id');
    }
}
