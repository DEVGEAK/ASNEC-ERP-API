<?php

namespace Asnec\Agenda\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Asnec\Users\App\Models\User;

class EvenementAgenda extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'evenements_agenda';

    protected $fillable = [
        'titre',
        'description',
        'date_debut',
        'date_fin',
        'toute_journee',
        'source_type',
        'source_id',
        'module_source',
        'type',
        'statut',
        'priorite',
        'user_id',
        'participants',
        'lead_id',
        'opportunite_id',
        'tiers_id',
        'couleur',
        'icone',
        'est_recurrent',
        'regles_recurrence',
        'lieu',
        'lien_visio',
    ];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin' => 'datetime',
        'toute_journee' => 'boolean',
        'participants' => 'array',
        'est_recurrent' => 'boolean',
        'regles_recurrence' => 'array',
    ];

    protected $appends = ['couleur_type', 'icone_type'];

    // Couleurs par défaut selon le type
    private const COULEURS_TYPE = [
        'activite' => '#3B82F6', // Bleu
        'relance' => '#F59E0B',  // Orange
        'reunion' => '#10B981',  // Vert
        'rdv' => '#8B5CF6',      // Violet
        'conge' => '#EC4899',    // Rose
        'autre' => '#6B7280',    // Gris
    ];

    // Icônes par défaut selon le type
    private const ICONES_TYPE = [
        'activite' => 'i-heroicons-calendar-days',
        'relance' => 'i-heroicons-bell-alert',
        'reunion' => 'i-heroicons-user-group',
        'rdv' => 'i-heroicons-calendar',
        'conge' => 'i-heroicons-sun',
        'autre' => 'i-heroicons-bookmark',
    ];

    /**
     * Accesseur pour la couleur (utilise celle définie ou celle par défaut)
     */
    public function getCouleurTypeAttribute()
    {
        return $this->couleur ?? self::COULEURS_TYPE[$this->type] ?? self::COULEURS_TYPE['autre'];
    }

    /**
     * Accesseur pour l'icône (utilise celle définie ou celle par défaut)
     */
    public function getIconeTypeAttribute()
    {
        return $this->icone ?? self::ICONES_TYPE[$this->type] ?? self::ICONES_TYPE['autre'];
    }

    /**
     * Relation polymorphique vers la source (Activité, Relance, etc.)
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Relation vers l'utilisateur créateur
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relation vers les rappels
     */
    public function rappels(): HasMany
    {
        return $this->hasMany(Rappel::class, 'evenement_agenda_id');
    }

    /**
     * Relation vers le lead (si lié)
     */
    public function lead()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Lead::class, 'lead_id');
    }

    /**
     * Relation vers l'opportunité (si liée)
     */
    public function opportunite()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Opportunite::class, 'opportunite_id');
    }

    /**
     * Relation vers le tiers (si lié)
     */
    public function tiers()
    {
        return $this->belongsTo(\Asnec\Crm\App\Models\Tiers::class, 'tiers_id');
    }

    /**
     * Scope pour filtrer par date
     */
    public function scopeEntreDates($query, $dateDebut, $dateFin)
    {
        return $query->where(function($q) use ($dateDebut, $dateFin) {
            $q->whereBetween('date_debut', [$dateDebut, $dateFin])
              ->orWhereBetween('date_fin', [$dateDebut, $dateFin])
              ->orWhere(function($q2) use ($dateDebut, $dateFin) {
                  // Événements qui englobent toute la période
                  $q2->where('date_debut', '<=', $dateDebut)
                     ->where('date_fin', '>=', $dateFin);
              });
        });
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeParType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour filtrer par utilisateur
     */
    public function scopeParUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope pour les événements du mois
     */
    public function scopeDuMois($query, $year, $month)
    {
        // Formater le mois avec un zéro devant si nécessaire
        $monthFormatted = str_pad($month, 2, '0', STR_PAD_LEFT);
        $debut = "$year-$monthFormatted-01 00:00:00";
        $fin = date('Y-m-t 23:59:59', strtotime($debut));

        return $query->entreDates($debut, $fin);
    }

    /**
     * Vérifier si l'événement est en retard
     */
    public function estEnRetard(): bool
    {
        if (in_array($this->statut, ['termine', 'annule'])) {
            return false;
        }
        
        return $this->date_debut < now();
    }
}

