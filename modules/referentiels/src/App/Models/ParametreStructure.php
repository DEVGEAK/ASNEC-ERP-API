<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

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
        'status_system',
        'is_principale',
        'configuration_modules',
    ];

    protected $casts = [
        'date_creation' => 'date',
        'date_autorisation' => 'date',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_active' => 'boolean',
        'status_system' => 'boolean',
        'is_principale' => 'boolean',
        'configuration_modules' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = ['logo_url'];

    /**
     * Get the URL of the logo
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }

        return Storage::url($this->logo);
    }

    /**
     * Scope pour les structures actives
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour les structures principales
     */
    public function scopePrincipale($query)
    {
        return $query->where('is_principale', true);
    }

    /**
     * Scope par type de structure
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type_structure', $type);
    }

    /**
     * Scope par ville
     */
    public function scopeInCity($query, string $ville)
    {
        return $query->where('ville', 'like', "%{$ville}%");
    }

    /**
     * Recherche globale
     */
    public function scopeSearch($query, ?string $search)
    {
        if (!$search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('nom_structure', 'like', "%{$search}%")
              ->orWhere('sigle', 'like', "%{$search}%")
              ->orWhere('ville', 'like', "%{$search}%")
              ->orWhere('rccm', 'like', "%{$search}%")
              ->orWhere('niu', 'like', "%{$search}%");
        });
    }
}

