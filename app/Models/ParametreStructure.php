<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParametreStructure extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'parametre_structure';

    protected $fillable = [
        // INFORMATIONS GÉNÉRALES
        'nom_structure',
        'sigle',
        'type_structure',
        'statut_juridique',
        'description',
        'logo',
        'slogan',

        // IDENTIFIANTS OFFICIELS
        'rccm',
        'scient',
        'siet',
        'niu',
        'numero_contribuable',
        'numero_autorisation',
        'date_creation',
        'date_autorisation',

        // ADRESSE ET LOCALISATION
        'adresse_complete',
        'ville',
        'region',
        'pays',
        'code_postal',
        'boite_postale',
        'latitude',
        'longitude',

        // CONTACTS
        'telephone_principal',
        'telephone_secondaire',
        'whatsapp',
        'fax',
        'email_principal',
        'email_secondaire',
        'site_web',
        'facebook',
        'linkedin',
        'twitter',

        // INFORMATIONS BANCAIRES
        'nom_banque_principale',
        'rib_principal',
        'iban_principal',
        'swift_principal',
        'nom_banque_secondaire',
        'rib_secondaire',
        'iban_secondaire',
        'swift_secondaire',
        'mobile_money',
        'mobile_money2',

        // RESPONSABLES
        'nom_responsable',
        'fonction_responsable',

        // PARAMÈTRES SYSTÈME
        'devise_principale',
        'langue_principale',
        'fuseau_horaire',
        'format_date',
        'format_heure',

        // PARAMÈTRES MÉTIER
        'heure_ouverture',
        'heure_fermeture',

        // MÉTA-DONNÉES
        'is_active',
        'is_principale',
        'configuration_modules',
    ];

    protected $casts = [
        'date_creation' => 'date',
        'date_autorisation' => 'date',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'heure_ouverture' => 'datetime:H:i',
        'heure_fermeture' => 'datetime:H:i',
        'is_active' => 'boolean',
        'status_system' => 'boolean',
        'is_principale' => 'boolean',
        'configuration_modules' => 'array',
    ];

    protected $hidden = [
        'status_system', // Champ système non exposé dans l'API
    ];

    /**
     * Types de structures disponibles
     */
    public static function getTypesStructure(): array
    {
        return [
            'entreprise' => 'Entreprise',
            'hopital' => 'Hôpital',
            'laboratoire' => 'Laboratoire',
            'clinique' => 'Clinique',
            'pharmacie' => 'Pharmacie',
            'autre' => 'Autre',
        ];
    }

    /**
     * Statuts juridiques disponibles
     */
    public static function getStatutsJuridiques(): array
    {
        return [
            'SARL' => 'SARL',
            'SA' => 'SA',
            'ETS' => 'ETS',
            'SARLU' => 'SARLU',
            'autre' => 'Autre',
        ];
    }

    /**
     * Devises disponibles
     */
    public static function getDevises(): array
    {
        return [
            'XAF' => 'Franc CFA',
            'EUR' => 'Euro',
            'USD' => 'Dollar US',
            'XOF' => 'Franc CFA (BCEAO)',
        ];
    }

    /**
     * Langues disponibles
     */
    public static function getLangues(): array
    {
        return [
            'fr' => 'Français',
            'en' => 'Anglais',
            'ar' => 'Arabe',
        ];
    }

    /**
     * Fuseaux horaires disponibles
     */
    public static function getFuseauxHoraires(): array
    {
        return [
            'Africa/Ndjamena' => 'N\'Djaména (GMT+1)',
            'Africa/Lagos' => 'Lagos (GMT+1)',
            'Africa/Casablanca' => 'Casablanca (GMT+1)',
            'Europe/Paris' => 'Paris (GMT+1/+2)',
        ];
    }

    /**
     * Scope pour filtrer les structures actives
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour filtrer les structures principales
     */
    public function scopePrincipale($query)
    {
        return $query->where('is_principale', true);
    }

    /**
     * Scope pour filtrer par type de structure
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_structure', $type);
    }

    /**
     * Récupérer le logo URL complet
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }

        // Si c'est déjà une URL complète, la retourner telle quelle
        if (filter_var($this->logo, FILTER_VALIDATE_URL)) {
            return $this->logo;
        }

        // Sinon, construire l'URL depuis le storage
        return asset('storage/' . $this->logo);
    }
}