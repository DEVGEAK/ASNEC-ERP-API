<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmParametre extends Model
{
    use SoftDeletes;

    protected $table = 'crm_parametres';

    protected $fillable = [
        // Leads - Niveau d'intérêt
        'lead_interet_eleve_couleur',
        'lead_interet_moyen_couleur',
        'lead_interet_faible_couleur',

        // Opportunités - Priorité
        'opportunite_priorite_critique_couleur',
        'opportunite_priorite_haute_couleur',
        'opportunite_priorite_moyenne_couleur',
        'opportunite_priorite_basse_couleur',

        // Métadonnées
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Récupérer la configuration active
     */
    public static function getActive(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Activer ce paramétrage et désactiver les autres
     */
    public function activate(): void
    {
        static::where('id', '!=', $this->id)->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }

    /**
     * Obtenir les couleurs pour les leads
     */
    public function getLeadColors(): array
    {
        return [
            'ELEVE' => $this->lead_interet_eleve_couleur ?? '#10b981',
            'MOYEN' => $this->lead_interet_moyen_couleur ?? '#f97316',
            'FAIBLE' => $this->lead_interet_faible_couleur ?? '#3b82f6',
        ];
    }

    /**
     * Obtenir les couleurs pour les opportunités
     */
    public function getOpportuniteColors(): array
    {
        return [
            'Critique' => $this->opportunite_priorite_critique_couleur ?? '#ef4444',
            'Haute' => $this->opportunite_priorite_haute_couleur ?? '#f97316',
            'Moyenne' => $this->opportunite_priorite_moyenne_couleur ?? '#3b82f6',
            'Basse' => $this->opportunite_priorite_basse_couleur ?? '#6b7280',
        ];
    }
}
