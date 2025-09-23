<?php

namespace Asnec\Referentiels\App\Models;

use App\Traits\AuthUserTrait;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceEquipement extends Model
{
    use HasFactory, SoftDeletes, AuthUserTrait;

    protected $table = 'maintenance_equipements';

    protected $fillable = [
        'numero_maintenance',
        'equipement_id',
        'numero_serie',
        'type_maintenance',
        'nature_intervention',
        'criticite',
        'titre',
        'description_probleme',
        'description_intervention',
        'date_planifiee',
        'duree_prevue_heures',
        'frequence_jours',
        'date_debut_reel',
        'date_fin_reel',
        'duree_reelle_heures',
        'statut',
        'cout_estime',
        'cout_reel',
        'pieces_utilisees',
        'outils_necessaires',
        'resultat',
        'observations',
        'recommandations',
        'maintenance_parent_id',
        'is_sous_maintenance',
        'technicien_responsable_id',
        'equipe_intervention',
        'validateur_id',
        'date_validation',
        'prochaine_maintenance_prevue',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'date_planifiee' => 'datetime',
        'date_debut_reel' => 'datetime',
        'date_fin_reel' => 'datetime',
        'date_validation' => 'datetime',
        'prochaine_maintenance_prevue' => 'datetime',
        'duree_prevue_heures' => 'decimal:2',
        'duree_reelle_heures' => 'decimal:2',
        'cout_estime' => 'decimal:2',
        'cout_reel' => 'decimal:2',
        'is_sous_maintenance' => 'boolean',
        'pieces_utilisees' => 'array',
        'equipe_intervention' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relations
    public function equipement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Equipement::class, 'equipement_id', 'id_equipement');
    }

    public function maintenanceParent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MaintenanceEquipement::class, 'maintenance_parent_id');
    }

    public function sousMaintenances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MaintenanceEquipement::class, 'maintenance_parent_id');
    }

    public function technicienResponsable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'technicien_responsable_id');
    }

    public function validateur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'validateur_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Scopes
    public function scopeByStatut($query, string $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type_maintenance', $type);
    }

    public function scopeByCriticite($query, string $criticite)
    {
        return $query->where('criticite', $criticite);
    }

    public function scopeByEquipement($query, int $equipementId)
    {
        return $query->where('equipement_id', $equipementId);
    }

    public function scopeByTechnicien($query, int $technicienId)
    {
        return $query->where('technicien_responsable_id', $technicienId);
    }

    public function scopePlanifiees($query)
    {
        return $query->where('statut', 'planifiee');
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeTerminees($query)
    {
        return $query->where('statut', 'terminee');
    }

    public function scopePreventives($query)
    {
        return $query->where('type_maintenance', 'preventive');
    }

    public function scopeCorrectives($query)
    {
        return $query->where('type_maintenance', 'corrective');
    }

    public function scopeEnRetard($query)
    {
        return $query->where('date_planifiee', '<', now())
                    ->whereNotIn('statut', ['terminee', 'annulee']);
    }

    public function scopeProchaines($query, int $jours = 7)
    {
        return $query->where('date_planifiee', '<=', now()->addDays($jours))
                    ->where('date_planifiee', '>=', now())
                    ->whereIn('statut', ['planifiee']);
    }

    public function scopeMaintenancesParent($query)
    {
        return $query->whereNull('maintenance_parent_id');
    }

    public function scopeSousMaintenances($query)
    {
        return $query->whereNotNull('maintenance_parent_id');
    }

    public function scopeRecurrentes($query)
    {
        return $query->where('type_maintenance', 'preventive')
                    ->whereNotNull('frequence_jours');
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function($q) use ($search) {
            $q->where('numero_maintenance', 'LIKE', "%{$search}%")
              ->orWhere('titre', 'LIKE', "%{$search}%")
              ->orWhere('description_probleme', 'LIKE', "%{$search}%")
              ->orWhere('numero_serie', 'LIKE', "%{$search}%")
              ->orWhereHas('equipement', function($eq) use ($search) {
                  $eq->where('libelle', 'LIKE', "%{$search}%")
                     ->orWhere('code_equipement', 'LIKE', "%{$search}%");
              });
        });
    }

    // Méthodes utilitaires
    public function isModifiable(): bool
    {
        return !in_array($this->statut, ['terminee', 'annulee']);
    }

    public function canStart(): bool
    {
        return $this->statut === 'planifiee' &&
               $this->technicien_responsable_id &&
               $this->date_planifiee <= now();
    }

    public function canComplete(): bool
    {
        return $this->statut === 'en_cours';
    }

    public function canCancel(): bool
    {
        return !in_array($this->statut, ['terminee', 'annulee']);
    }

    public function canValidate(): bool
    {
        return $this->statut === 'terminee' && !$this->date_validation;
    }

    public function isEnRetard(): bool
    {
        return $this->date_planifiee < now() &&
               !in_array($this->statut, ['terminee', 'annulee']);
    }

    public function getDureeReelleAttribute(): ?float
    {
        if ($this->date_debut_reel && $this->date_fin_reel) {
            return $this->date_debut_reel->diffInHours($this->date_fin_reel, true);
        }
        return $this->duree_reelle_heures;
    }

    public function getProgressAttribute(): int
    {
        return match($this->statut) {
            'planifiee' => 0,
            'en_cours' => 50,
            'terminee' => 100,
            'annulee' => 0,
            'reportee' => 25,
            default => 0
        };
    }

    // Génération automatique du numéro de maintenance
    public static function generateNumeroMaintenance(): string
    {
        $year = date('Y');
        $prefix = "MNT-{$year}-";

        // Compter le nombre de maintenances de l'année
        $count = self::where('numero_maintenance', 'LIKE', $prefix . '%')->count() + 1;

        return $prefix . str_pad($count, 6, '0', STR_PAD_LEFT);
    }

    // Event handlers
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($maintenance) {
            if (empty($maintenance->numero_maintenance)) {
                $maintenance->numero_maintenance = self::generateNumeroMaintenance();
            }
            if (auth()->check()) {
                $maintenance->created_by = auth()->id();
            }
        });

        static::updating(function ($maintenance) {
            if (auth()->check()) {
                $maintenance->updated_by = auth()->id();
            }
        });
    }

    // Getters pour les options
    public static function getTypeMaintenances(): array
    {
        return [
            'preventive' => 'Préventive',
            'corrective' => 'Corrective',
            'predictive' => 'Prédictive',
            'conditionnelle' => 'Conditionnelle'
        ];
    }

    public static function getNatureInterventions(): array
    {
        return [
            'inspection' => 'Inspection',
            'nettoyage' => 'Nettoyage',
            'reparation' => 'Réparation',
            'remplacement' => 'Remplacement',
            'calibrage' => 'Calibrage',
            'mise_a_jour' => 'Mise à jour'
        ];
    }

    public static function getCriticites(): array
    {
        return [
            'critique' => 'Critique',
            'haute' => 'Haute',
            'moyenne' => 'Moyenne',
            'basse' => 'Basse'
        ];
    }

    public static function getStatuts(): array
    {
        return [
            'planifiee' => 'Planifiée',
            'en_cours' => 'En cours',
            'terminee' => 'Terminée',
            'annulee' => 'Annulée',
            'reportee' => 'Reportée'
        ];
    }

    public static function getResultats(): array
    {
        return [
            'reussi' => 'Réussi',
            'echec' => 'Échec',
            'partiel' => 'Partiel'
        ];
    }

    // Accessors pour les labels
    public function getTypeMaintenanceLabel(): string
    {
        return self::getTypeMaintenances()[$this->type_maintenance] ?? $this->type_maintenance;
    }

    public function getNatureInterventionLabel(): string
    {
        return self::getNatureInterventions()[$this->nature_intervention] ?? $this->nature_intervention;
    }

    public function getCriticiteLabel(): string
    {
        return self::getCriticites()[$this->criticite] ?? $this->criticite;
    }

    public function getStatutLabel(): string
    {
        return self::getStatuts()[$this->statut] ?? $this->statut;
    }

    public function getResultatLabel(): ?string
    {
        return $this->resultat ? (self::getResultats()[$this->resultat] ?? $this->resultat) : null;
    }
}