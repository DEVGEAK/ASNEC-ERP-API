<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Asnec\Comptabilite\App\Models\Caisse;
use Asnec\Users\App\Models\User;

class MouvementCaisse extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mouvements_caisse';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'identifiant',
        'caisse_id',
        'date_operation',
        'heure_operation',
        'type_operation',
        'libelle',
        'montant',
        'sens',
        'solde_apres',
        'categorie_depense',
        'piece_justificative',
        'numero_piece',
        'tiers_id',
        'ecriture_comptable_id',
        'saisi_par',
        'valide_par',
        'statut',
        'notes',
        'date_creation',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'montant' => 'decimal:2',
        'solde_apres' => 'decimal:2',
        'date_operation' => 'date',
        'heure_operation' => 'datetime',
        'date_creation' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->identifiant)) {
                $model->identifiant = self::generateIdentifiant();
            }
            if (empty($model->date_creation)) {
                $model->date_creation = now();
            }
            if (empty($model->saisi_par)) {
                $model->saisi_par = auth()->id();
            }
            if (empty($model->heure_operation)) {
                $model->heure_operation = now()->format('H:i:s');
            }
        });
    }

    /**
     * Génère un identifiant unique
     */
    private static function generateIdentifiant(): string
    {
        do {
            $identifiant = 'MOV-CAI-' . strtoupper(Str::random(8));
        } while (self::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }

    /**
     * Relation avec la caisse
     */
    public function caisse()
    {
        return $this->belongsTo(Caisse::class, 'caisse_id');
    }

    /**
     * Relation avec le tiers (bénéficiaire/payeur)
     * Note: Référence vers tiers dans CRM
     */
    public function tiers()
    {
        return $this->belongsTo('Asnec\Crm\App\Models\Tier', 'tiers_id');
    }

    /**
     * Relation avec l'écriture comptable
     * Note: Référence vers écritures comptables (si ce module existe)
     */
    public function ecritureComptable()
    {
        return $this->belongsTo('Asnec\Comptabilite\App\Models\EcritureComptable', 'ecriture_comptable_id');
    }

    /**
     * Relation avec l'utilisateur qui a saisi
     */
    public function saisiPar()
    {
        return $this->belongsTo(User::class, 'saisi_par');
    }

    /**
     * Relation avec l'utilisateur qui a validé
     */
    public function validePar()
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    /**
     * Scope pour récupérer les mouvements validés
     */
    public function scopeValides($query)
    {
        return $query->where('statut', 'validee');
    }

    /**
     * Scope pour récupérer les mouvements en brouillon
     */
    public function scopeBrouillons($query)
    {
        return $query->where('statut', 'brouillon');
    }

    /**
     * Scope pour récupérer les mouvements annulés
     */
    public function scopeAnnules($query)
    {
        return $query->where('statut', 'annulee');
    }

    /**
     * Scope pour récupérer les mouvements par caisse
     */
    public function scopeByCaisse($query, $caisseId)
    {
        return $query->where('caisse_id', $caisseId);
    }

    /**
     * Scope pour récupérer les mouvements par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_operation', $type);
    }

    /**
     * Scope pour récupérer les mouvements par sens
     */
    public function scopeBySens($query, $sens)
    {
        return $query->where('sens', $sens);
    }

    /**
     * Scope pour récupérer les mouvements par statut
     */
    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope pour récupérer les mouvements par période
     */
    public function scopeByPeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_operation', [$dateDebut, $dateFin]);
    }
}

