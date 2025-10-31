<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banque extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'banques';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'identifiant',
        'code_banque',
        'nom_banque',
        'sigle',
        'code_swift',
        'code_banque_centrale',
        'pays_id',
        'adresse',
        'telephone',
        'site_web',
        'logo',
        'est_active',
        'ordre_affichage',
        'date_creation',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'est_active' => 'boolean',
        'ordre_affichage' => 'integer',
        'date_creation' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation avec le pays (table pays du module CRM)
     */
    public function pays()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Pays::class, 'pays_id');
    }

    /**
     * Scope pour récupérer uniquement les banques actives
     */
    public function scopeActif($query)
    {
        return $query->where('est_active', true);
    }

    /**
     * Scope par pays
     */
    public function scopeByPays($query, $paysId)
    {
        return $query->where('pays_id', $paysId);
    }
}
