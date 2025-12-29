<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Asnec\Users\App\Models\User;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;

class JournalComptable extends Model
{
    use HasFactory;

    protected $table = 'journaux_comptables';

    protected $fillable = [
        'identifiant',
        'entreprise_id',
        'code',
        'libelle',
        'description',
        'type_journal',
        'compte_contrepartie_id',
        'compte_tresorerie_id',
        'compte_defaut_tresorerie_id',
        'prefixe_piece',
        'numero_piece_actuel',
        'format_numero',
        'autoriser_saisie_manuelle',
        'obliger_equilibre',
        'obliger_piece_justificative',
        'exercice_id',
        'ordre_affichage',
        'couleur',
        'icone',
        'actif',
        'cloture',
        'date_creation',
        'cree_par',
        'date_modification',
        'modifie_par',
        'date_cloture',
        'cloture_par',
    ];

    protected $casts = [
        'autoriser_saisie_manuelle' => 'boolean',
        'obliger_equilibre' => 'boolean',
        'obliger_piece_justificative' => 'boolean',
        'actif' => 'boolean',
        'cloture' => 'boolean',
        'numero_piece_actuel' => 'integer',
        'ordre_affichage' => 'integer',
        'date_creation' => 'datetime',
        'date_modification' => 'datetime',
        'date_cloture' => 'datetime',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec l'exercice comptable
     */
    public function exercice(): BelongsTo
    {
        return $this->belongsTo(ExerciceComptable::class, 'exercice_id');
    }

    /**
     * Relation avec le compte de contrepartie
     * Note: Référence vers plan_comptable (PlanComptableInstance)
     */
    public function compteContrepartie(): BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_contrepartie_id');
    }

    /**
     * Relation avec le compte de trésorerie (banque/caisse)
     * Note: Référence vers plan_comptable (PlanComptableInstance) pour le compte de trésorerie
     * Exemples: 512000 (Banque), 531000 (Caisse), etc.
     */
    public function compteTresorerie(): BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_tresorerie_id');
    }

    /**
     * Relation avec le compte de trésorerie par défaut selon le type de journal
     * Note: Référence vers plan_comptable (PlanComptableInstance)
     * Exemples: 571 (Caisse par défaut), 521 (Banque par défaut)
     */
    public function compteDefautTresorerie(): BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_defaut_tresorerie_id');
    }

    /**
     * Utilisateur ayant créé le journal
     */
    public function creePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Utilisateur ayant modifié le journal
     */
    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }

    /**
     * Utilisateur ayant clôturé le journal
     */
    public function cloturePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cloture_par');
    }

    /**
     * Scope pour obtenir les journaux actifs
     */
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour obtenir les journaux par type
     */
    public function scopeParType($query, $type)
    {
        return $query->where('type_journal', $type);
    }

    /**
     * Scope pour obtenir les journaux non clôturés
     */
    public function scopeNonClotures($query)
    {
        return $query->where('cloture', false);
    }

    /**
     * Générer le prochain numéro de pièce
     */
    public function genererNumeroPiece(): string
    {
        $numero = $this->numero_piece_actuel;
        $format = $this->format_numero ?? '{CODE}-{YEAR}-{NUM:5}';
        
        $numeroPiece = str_replace(
            ['{CODE}', '{YEAR}', '{NUM:5}'],
            [$this->code, date('Y'), str_pad($numero, 5, '0', STR_PAD_LEFT)],
            $format
        );
        
        // Incrémenter le compteur
        $this->increment('numero_piece_actuel');
        
        return $numeroPiece;
    }
}

