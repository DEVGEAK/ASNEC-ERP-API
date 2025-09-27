<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipement extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id_equipement';
    protected $table = 'equipements';
    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
        'date_installation' => 'date',
        'date_derniere_maintenance' => 'date',
        'date_prochaine_maintenance' => 'date'
    ];

    /**
     * Les valeurs autorisées pour les enums
     */
    public const STATUT_OPTIONS = ['fonctionnel', 'maintenance', 'hors_service', 'en_panne', 'en_test'];

    /**
     * Relations
     */
    public function typeEquipement(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypeEquipement::class, 'type_equipement_id', 'id_type_equipement');
    }

    public function methodesAnalyses(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            MethodeAnalyse::class,
            'equipement_methode',
            'id_equipement',
            'id_methode'
        )->withPivot(['is_active'])->withTimestamps();
    }

    public function methodesAnalysesActives(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->methodesAnalyses()->wherePivot('is_active', true);
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Scopes
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeInactif($query)
    {
        return $query->where('actif', false);
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeByType($query, $typeId)
    {
        return $query->where('type_equipement_id', $typeId);
    }

    public function scopeEnMaintenance($query)
    {
        return $query->where('statut', 'maintenance');
    }

    public function scopeHorsService($query)
    {
        return $query->where('statut', 'hors_service');
    }

    public function scopeMaintenanceDue($query)
    {
        return $query->where('date_prochaine_maintenance', '<=', now()->addDays(30))
                    ->where('statut', 'actif');
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('code_equipement', 'like', "%{$search}%")
              ->orWhere('libelle', 'like', "%{$search}%")
              ->orWhere('marque', 'like', "%{$search}%")
              ->orWhere('modele', 'like', "%{$search}%")
              ->orWhere('numero_serie', 'like', "%{$search}%")
              ->orWhere('localisation', 'like', "%{$search}%");
        });
    }

    /**
     * Accessors
     */
    public function getFormattedStatutAttribute()
    {
        return match($this->statut) {
            'fonctionnel' => 'Fonctionnel',
            'maintenance' => 'En maintenance',
            'hors_service' => 'Hors service',
            'en_panne' => 'En panne',
            'en_test' => 'En test',
            default => $this->statut
        };
    }

    public function getMaintenanceOverdueAttribute()
    {
        return $this->date_prochaine_maintenance && 
               $this->date_prochaine_maintenance < now() && 
               $this->statut === 'fonctionnel';
    }

    public function getDaysUntilMaintenanceAttribute()
    {
        if (!$this->date_prochaine_maintenance) {
            return null;
        }

        return now()->diffInDays($this->date_prochaine_maintenance, false);
    }

    /**
     * Boot method pour gérer les événements du modèle
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
            }
            // Génération automatique du code si absent
            if (empty($model->code_equipement)) {
                $model->code_equipement = self::generateSystemCode();
            }
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
        });
    }

    /**
     * Génère un code système unique pour l'équipement
     */
    public static function generateSystemCode(): string
    {
        $prefix = 'EQP';
        $last = self::withTrashed()->orderBy('id_equipement', 'desc')->first();
        $nextNumber = $last ? ((int) $last->id_equipement + 1) : 1;
        return $prefix . str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }
}
