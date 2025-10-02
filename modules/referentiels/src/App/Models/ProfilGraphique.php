<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProfilGraphique extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'profils_graphiques';

    protected $fillable = [
        'examen_prescrit_id',
        'type_profil',
        'image_path',
        'donnees_courbe',
        'interpretation',
        'actif',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'donnees_courbe' => 'json',
        'actif' => 'boolean'
    ];

    /**
     * Types de profils autorisés (électrophorèse)
     */
    public const TYPES_PROFILS = ['AA', 'AS', 'SS', 'AC', 'SC', 'CC', 'Autre'];

    /**
     * Relations
     */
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

    public function scopeByTypeProfil($query, $type)
    {
        return $query->where('type_profil', $type);
    }

    public function scopeByExamenPrescrit($query, $examenPrescritId)
    {
        return $query->where('examen_prescrit_id', $examenPrescritId);
    }

    /**
     * Accesseurs
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image_path) {
            return null;
        }

        // Retourner l'URL complète de l'image
        return url('storage/' . $this->image_path);
    }

    public function getPointsCourbe(): array
    {
        if (!$this->donnees_courbe || !is_array($this->donnees_courbe)) {
            return [];
        }

        return $this->donnees_courbe['points'] ?? [];
    }

    public function getMetadonneesCourbe(): array
    {
        if (!$this->donnees_courbe || !is_array($this->donnees_courbe)) {
            return [];
        }

        return [
            'echelle_x' => $this->donnees_courbe['echelle_x'] ?? null,
            'echelle_y' => $this->donnees_courbe['echelle_y'] ?? null,
            'unite_x' => $this->donnees_courbe['unite_x'] ?? null,
            'unite_y' => $this->donnees_courbe['unite_y'] ?? null,
            'titre' => $this->donnees_courbe['titre'] ?? null
        ];
    }

    /**
     * Mutateurs
     */
    public function setTypeProfilAttribute($value)
    {
        if (!in_array($value, self::TYPES_PROFILS)) {
            throw new \InvalidArgumentException("Type de profil invalide: {$value}");
        }
        $this->attributes['type_profil'] = $value;
    }

    /**
     * Méthodes utilitaires
     */
    public function isTypeAnormal(): bool
    {
        return in_array($this->type_profil, ['AS', 'SS', 'AC', 'SC', 'CC']);
    }

    public function getColoreProfil(): string
    {
        return match($this->type_profil) {
            'AA' => '#28a745', // Vert (normal)
            'AS' => '#ffc107', // Jaune (trait)
            'SS' => '#dc3545', // Rouge (maladie)
            'AC' => '#fd7e14', // Orange
            'SC' => '#e83e8c', // Rose
            'CC' => '#6610f2', // Violet
            default => '#6c757d' // Gris
        };
    }

    public function getInterpretationComplete(): array
    {
        $interpretation = [
            'type_profil' => $this->type_profil,
            'couleur' => $this->getColoreProfil(),
            'anormal' => $this->isTypeAnormal(),
            'message' => $this->interpretation ?? ''
        ];

        // Messages prédéfinis selon le type
        $interpretation['message_type'] = match($this->type_profil) {
            'AA' => 'Profil normal - Hémoglobine A normale',
            'AS' => 'Trait drépanocytaire - Porteur sain',
            'SS' => 'Drépanocytose majeure - Maladie',
            'AC' => 'Trait C - Porteur sain',
            'SC' => 'Maladie SC - Forme modérée',
            'CC' => 'Maladie C - Forme rare',
            default => 'Profil à interpréter'
        };

        return $interpretation;
    }

    /**
     * Validation métier
     */
    public function validateDonneesCourbe(): array
    {
        $errors = [];

        // Permettre des profils sans données de courbe (création vide)
        if (!$this->donnees_courbe) {
            return $errors; // Pas d'erreur, optionnel
        }

        $donnees = $this->donnees_courbe;

        // Si des données sont fournies, valider la structure
        if (isset($donnees['points'])) {
            if (!is_array($donnees['points'])) {
                $errors[] = 'Les points de la courbe doivent être un tableau';
            } elseif (!empty($donnees['points'])) {
                // Valider seulement s'il y a des points
                foreach ($donnees['points'] as $index => $point) {
                    if (!isset($point['x']) || !isset($point['y'])) {
                        $errors[] = "Point {$index}: coordonnées x,y requises";
                    }
                    if (!is_numeric($point['x']) || !is_numeric($point['y'])) {
                        $errors[] = "Point {$index}: coordonnées doivent être numériques";
                    }
                }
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

        static::saving(function ($profil) {
            // Validation des données avant sauvegarde
            $errors = $profil->validateDonneesCourbe();

            if (!empty($errors)) {
                throw new \InvalidArgumentException('Erreurs de validation: ' . implode(', ', $errors));
            }
        });
    }
}