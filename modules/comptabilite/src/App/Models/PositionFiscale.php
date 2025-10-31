<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Asnec\Users\App\Models\User;

class PositionFiscale extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'positions_fiscales';

    protected $fillable = [
        'identifiant',
        'entreprise_id',
        'code_position',
        'libelle',
        'description',
        'type_position',
        'tva_applicable',
        'taux_tva_defaut_id',
        'auto_liquidation',
        'mention_obligatoire_facture',
        'pays_concernes',
        'actif',
        'date_creation',
        'cree_par',
        'date_modification',
        'modifie_par',
    ];

    protected $casts = [
        'tva_applicable' => 'boolean',
        'auto_liquidation' => 'boolean',
        'actif' => 'boolean',
        'pays_concernes' => 'array',
        'date_creation' => 'datetime',
        'date_modification' => 'datetime',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Taux de TVA par défaut
     */
    public function tauxTvaDefaut(): BelongsTo
    {
        return $this->belongsTo(TauxTva::class, 'taux_tva_defaut_id');
    }

    /**
     * Utilisateur créateur
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Utilisateur modificateur
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }

    /**
     * Scope pour obtenir les positions actives
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope par type (client, fournisseur, mixte)
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_position', $type);
    }

    /**
     * Scope pour les positions avec TVA applicable
     */
    public function scopeAvecTva($query)
    {
        return $query->where('tva_applicable', true);
    }

    /**
     * Scope pour les positions sans TVA
     */
    public function scopeSansTva($query)
    {
        return $query->where('tva_applicable', false);
    }

    /**
     * Scope par code position
     */
    public function scopeByCode($query, $code)
    {
        return $query->where('code_position', $code);
    }

    /**
     * Scope par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Vérifie si un pays est concerné par cette position
     */
    public function concernePays(string $codePays): bool
    {
        if (empty($this->pays_concernes)) {
            return false;
        }

        return in_array($codePays, $this->pays_concernes);
    }
}
