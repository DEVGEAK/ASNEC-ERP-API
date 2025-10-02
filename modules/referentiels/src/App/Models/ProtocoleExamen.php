<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProtocoleExamen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'protocoles_examens';

    protected $fillable = [
        'examen_id',
        'type_protocole', // Nouveau champ
        'titre',
        'description',
        'instructions', // Nouveau champ
        'ordre', // Nouveau champ
        'etapes_protocole',
        'duree_estimee_minutes',
        'niveau_complexite',
        'materiel_requis',
        'precautions_particulieres',
        'ordre_execution',
        'actif',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'etapes_protocole' => 'json',
        'materiel_requis' => 'json',
        'duree_estimee_minutes' => 'integer',
        'ordre' => 'integer', // Nouveau champ
        'ordre_execution' => 'integer',
        'actif' => 'boolean'
    ];

    /**
     * Les valeurs autorisées pour les enums
     */
    public const NIVEAU_COMPLEXITE_OPTIONS = ['Simple', 'Moyen', 'Complexe', 'Expert'];

    /**
     * Relations
     */
    public function examen(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Examen::class, 'examen_id');
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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

    public function scopeByNiveauComplexite($query, $niveau)
    {
        return $query->where('niveau_complexite', $niveau);
    }

    public function scopeByExamen($query, $examenId)
    {
        return $query->where('examen_id', $examenId);
    }

    public function scopeOrderByExecution($query)
    {
        return $query->orderBy('ordre_execution')->orderBy('titre');
    }

    /**
     * Accessors et Mutators
     */
    public function setTitreAttribute($value)
    {
        $this->attributes['titre'] = ucfirst(trim($value));
    }

    public function setNiveauComplexiteAttribute($value)
    {
        if (!in_array($value, self::NIVEAU_COMPLEXITE_OPTIONS)) {
            throw new \InvalidArgumentException("Niveau de complexité invalide: {$value}");
        }
        $this->attributes['niveau_complexite'] = $value;
    }

    public function setEtapesProtocoleAttribute($value)
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('Format JSON invalide pour les étapes du protocole');
            }
            $this->attributes['etapes_protocole'] = json_encode($decoded);
        } else {
            $this->attributes['etapes_protocole'] = json_encode($value);
        }
    }

    public function setMaterielRequisAttribute($value)
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('Format JSON invalide pour le matériel requis');
            }
            $this->attributes['materiel_requis'] = json_encode($decoded);
        } else {
            $this->attributes['materiel_requis'] = json_encode($value);
        }
    }

    /**
     * Méthodes utilitaires
     */
    public function getDureeFormattee(): string
    {
        if (!$this->duree_estimee_minutes) {
            return 'Non définie';
        }

        $heures = intval($this->duree_estimee_minutes / 60);
        $minutes = $this->duree_estimee_minutes % 60;

        if ($heures > 0) {
            return $minutes > 0
                ? "{$heures}h{$minutes}min"
                : "{$heures}h";
        }

        return "{$minutes}min";
    }

    public function getNombreEtapes(): int
    {
        if (!$this->etapes_protocole) {
            return 0;
        }

        $etapes = is_string($this->etapes_protocole)
            ? json_decode($this->etapes_protocole, true)
            : $this->etapes_protocole;

        return is_array($etapes) ? count($etapes) : 0;
    }

    public function getEtapesOrdered(): array
    {
        if (!$this->etapes_protocole) {
            return [];
        }

        $etapes = is_string($this->etapes_protocole)
            ? json_decode($this->etapes_protocole, true)
            : $this->etapes_protocole;

        if (!is_array($etapes)) {
            return [];
        }

        // Trier par ordre si présent
        usort($etapes, function($a, $b) {
            $ordreA = isset($a['ordre']) ? (int)$a['ordre'] : 999;
            $ordreB = isset($b['ordre']) ? (int)$b['ordre'] : 999;
            return $ordreA <=> $ordreB;
        });

        return $etapes;
    }

    public function getMaterielList(): array
    {
        if (!$this->materiel_requis) {
            return [];
        }

        $materiel = is_string($this->materiel_requis)
            ? json_decode($this->materiel_requis, true)
            : $this->materiel_requis;

        return is_array($materiel) ? $materiel : [];
    }

    public function isComplexe(): bool
    {
        return in_array($this->niveau_complexite, ['Complexe', 'Expert']);
    }

    public function getIndicateurComplexite(): string
    {
        return match($this->niveau_complexite) {
            'Simple' => '🟢',
            'Moyen' => '🟡',
            'Complexe' => '🟠',
            'Expert' => '🔴',
            default => '⚪'
        };
    }

    /**
     * Validation métier
     */
    public function validateEtapesProtocole(): array
    {
        $errors = [];
        $etapes = $this->getEtapesOrdered();

        // Les étapes sont optionnelles pour les protocoles TEXTE_LIBRE
        if (empty($etapes)) {
            return $errors; // Pas d'erreur si aucune étape
        }

        foreach ($etapes as $index => $etape) {
            $etapeNum = $index + 1;

            if (empty($etape['titre'])) {
                $errors[] = "L'étape {$etapeNum} doit avoir un titre";
            }

            if (empty($etape['description'])) {
                $errors[] = "L'étape {$etapeNum} doit avoir une description";
            }

            if (isset($etape['duree_minutes']) && (!is_numeric($etape['duree_minutes']) || $etape['duree_minutes'] < 0)) {
                $errors[] = "L'étape {$etapeNum} a une durée invalide";
            }
        }

        return $errors;
    }

    public function validateDureeCoherence(): array
    {
        $errors = [];
        $etapes = $this->getEtapesOrdered();

        $dureeEtapes = 0;
        foreach ($etapes as $etape) {
            if (isset($etape['duree_minutes']) && is_numeric($etape['duree_minutes'])) {
                $dureeEtapes += (int)$etape['duree_minutes'];
            }
        }

        if ($this->duree_estimee_minutes && $dureeEtapes > 0) {
            $ecart = abs($this->duree_estimee_minutes - $dureeEtapes);
            $tolerance = max(5, $this->duree_estimee_minutes * 0.2); // 20% ou 5 min minimum

            if ($ecart > $tolerance) {
                $errors[] = "La durée estimée ({$this->duree_estimee_minutes} min) diffère significativement de la somme des étapes ({$dureeEtapes} min)";
            }
        }

        return $errors;
    }

    /**
     * Événements du modèle
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($protocole) {
            // Validation des étapes avant sauvegarde
            $errorsEtapes = $protocole->validateEtapesProtocole();
            $errorsDuree = $protocole->validateDureeCoherence();

            $allErrors = array_merge($errorsEtapes, $errorsDuree);

            if (!empty($allErrors)) {
                throw new \InvalidArgumentException('Erreurs de validation: ' . implode(', ', $allErrors));
            }

            // Assigner l'ordre d'exécution si non défini
            if (!$protocole->ordre_execution && $protocole->examen_id) {
                $maxOrdre = static::where('examen_id', $protocole->examen_id)->max('ordre_execution');
                $protocole->ordre_execution = ($maxOrdre ?? 0) + 1;
            }
        });
    }
}