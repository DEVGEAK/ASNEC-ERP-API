<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Asnec\Comptabilite\App\Models\PlanComptable;
use Asnec\Comptabilite\App\Models\Devise;
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Users\App\Models\User;

class Caisse extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'caisses';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'identifiant',
        'entreprise_id',
        'code_caisse',
        'libelle_caisse',
        'type_caisse',
        'localisation',
        'compte_comptable_id',
        'journal_id',
        'devise_id',
        'solde_initial',
        'plafond_maximum',
        'responsable_id',
        'necessite_justificatif',
        'inventaire_obligatoire',
        'frequence_inventaire',
        'dernier_inventaire',
        'est_active',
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
        'plafond_maximum' => 'decimal:2',
        'necessite_justificatif' => 'boolean',
        'inventaire_obligatoire' => 'boolean',
        'est_active' => 'boolean',
        'dernier_inventaire' => 'date',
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
            if (empty($model->code_caisse) && !empty($model->libelle_caisse)) {
                $model->code_caisse = self::generateCodeCaisse($model->libelle_caisse);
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
            $identifiant = 'CAI-' . strtoupper(Str::random(8));
        } while (self::where('identifiant', $identifiant)->exists());

        return $identifiant;
    }

    /**
     * Génère un code caisse automatique
     */
    private static function generateCodeCaisse(string $libelleCaisse): string
    {
        // Extraire les premières lettres significatives du libellé
        $words = explode(' ', $libelleCaisse);
        $prefix = '';
        
        foreach ($words as $word) {
            $cleanWord = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $word));
            if (strlen($cleanWord) >= 2) {
                $prefix .= substr($cleanWord, 0, 2);
            }
            if (strlen($prefix) >= 4) {
                break;
            }
        }
        
        if (empty($prefix)) {
            $prefix = 'CAI';
        }
        
        $prefix = substr($prefix, 0, 4);
        
        // Chercher le dernier code avec ce préfixe
        $lastCaisse = self::where('code_caisse', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();
        
        $number = 1;
        if ($lastCaisse && preg_match('/' . $prefix . '(\d+)/', $lastCaisse->code_caisse, $matches)) {
            $number = (int)$matches[1] + 1;
        }
        
        return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Relation avec l'entreprise
     */
    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec le compte comptable (module Budget)
     */
    public function compteComptable()
    {
        return $this->belongsTo(PlanComptable::class, 'compte_comptable_id');
    }

    /**
     * Relation avec le journal comptable
     */
    public function journal()
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    /**
     * Relation avec la devise
     */
    public function devise()
    {
        return $this->belongsTo(Devise::class, 'devise_id');
    }

    /**
     * Relation avec le responsable
     */
    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /**
     * Relation avec le créateur
     */
    public function creePar()
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Scope pour récupérer uniquement les caisses actives
     */
    public function scopeActif($query)
    {
        return $query->where('est_active', true);
    }

    /**
     * Scope pour récupérer les caisses principales
     */
    public function scopePrincipale($query)
    {
        return $query->where('type_caisse', 'principale');
    }

    /**
     * Scope pour récupérer les caisses par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Scope pour récupérer les caisses par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_caisse', $type);
    }

    /**
     * Scope pour récupérer les caisses par responsable
     */
    public function scopeByResponsable($query, $responsableId)
    {
        return $query->where('responsable_id', $responsableId);
    }
}

