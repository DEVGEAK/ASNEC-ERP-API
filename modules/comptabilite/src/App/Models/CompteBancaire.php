<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CompteBancaire extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'comptes_bancaires';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'identifiant',
        'entreprise_id',
        'banque_id',
        'libelle_compte',
        'numero_compte',
        'cle_rib',
        'iban',
        'code_swift_agence',
        'agence',
        'adresse_agence',
        'devise_id',
        'compte_comptable_id',
        'journal_id',
        'type_compte',
        'solde_initial',
        'date_ouverture',
        'date_cloture',
        'est_compte_principal',
        'autoriser_decouvert',
        'montant_decouvert_autorise',
        'taux_agios',
        'synchronisation_bancaire',
        'dernier_rapprochement',
        'est_actif',
        'notes',
        'date_creation',
        'cree_par',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'solde_initial' => 'decimal:2',
        'montant_decouvert_autorise' => 'decimal:2',
        'taux_agios' => 'decimal:2',
        'est_compte_principal' => 'boolean',
        'autoriser_decouvert' => 'boolean',
        'synchronisation_bancaire' => 'boolean',
        'est_actif' => 'boolean',
        'date_ouverture' => 'date',
        'date_cloture' => 'date',
        'dernier_rapprochement' => 'date',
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
            if (empty($model->cree_par)) {
                $model->cree_par = auth()->id();
            }
        });
    }

    /**
     * Génère un identifiant unique
     */
    private static function generateIdentifiant(): string
    {
        do {
            $identifiant = 'CB-' . strtoupper(Str::random(8));
        } while (self::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }

    /**
     * Relation avec l'entreprise
     */
    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec la banque
     */
    public function banque()
    {
        return $this->belongsTo(Banque::class, 'banque_id');
    }

    /**
     * Relation avec la devise
     */
    public function devise()
    {
        return $this->belongsTo(Devise::class, 'devise_id');
    }

    /**
     * Relation avec le compte comptable (module Budget)
     */
    public function compteComptable()
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\PlanComptable::class, 'compte_comptable_id');
    }

    /**
     * Relation avec le journal
     */
    public function journal()
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    /**
     * Scope pour récupérer uniquement les comptes actifs
     */
    public function scopeActif($query)
    {
        return $query->where('est_actif', true);
    }

    /**
     * Scope pour récupérer les comptes principaux
     */
    public function scopePrincipal($query)
    {
        return $query->where('est_compte_principal', true);
    }

    /**
     * Scope par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Scope par banque
     */
    public function scopeByBanque($query, $banqueId)
    {
        return $query->where('banque_id', $banqueId);
    }

    /**
     * Scope par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_compte', $type);
    }
}
