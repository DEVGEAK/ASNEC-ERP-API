<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FactureHistoriqueService implements IFactureHistoriqueService
{
    /**
     * Enregistrer une action dans l'historique
     */
    public function log(int $factureId, string $action, array $data = [], ?int $userId = null)
    {
        $userId = $userId ?? Auth::id();
        
        // TODO: Créer une table historique_factures si nécessaire
        // Pour l'instant, on peut utiliser les relations existantes (opportunités, leads)
        
        $facture = Facture::findOrFail($factureId);
        
        // Si le document est lié à une opportunité, logger dans l'historique de l'opportunité
        if ($facture->opportunite_id) {
            $this->logOpportunite($facture, $action, $data, $userId);
        }
        
        // Si le document est lié à un lead, logger dans l'historique du lead
        if ($facture->lead_id) {
            $this->logLead($facture, $action, $data, $userId);
        }
        
        return true;
    }

    /**
     * Récupérer l'historique d'un document
     */
    public function getHistorique(int $factureId)
    {
        // TODO: Implémenter selon la structure de la table historique
        return collect([]);
    }

    /**
     * Logger dans l'historique de l'opportunité
     */
    private function logOpportunite(Facture $facture, string $action, array $data, int $userId)
    {
        if (!class_exists(\Asnec\Crm\App\Models\HistoriqueOpportunite::class)) {
            return;
        }

        $description = $data['description'] ?? "Action: {$action}";
        
        \Asnec\Crm\App\Models\HistoriqueOpportunite::log(
            $facture->opportunite_id,
            $action,
            null,
            null,
            null,
            array_merge($data, [
                'entity_type' => 'facture',
                'entity_id' => $facture->id,
                'description' => $description,
            ])
        );
    }

    /**
     * Logger dans l'historique du lead
     */
    private function logLead(Facture $facture, string $action, array $data, int $userId)
    {
        if (!class_exists(\Asnec\Crm\App\Models\HistoriqueLead::class)) {
            return;
        }

        $description = $data['description'] ?? "Action: {$action}";
        
        \Asnec\Crm\App\Models\HistoriqueLead::log(
            $facture->lead_id,
            $action,
            $description,
            array_merge($data, [
                'entity_type' => 'facture',
                'entity_id' => $facture->id,
            ])
        );
    }
}

