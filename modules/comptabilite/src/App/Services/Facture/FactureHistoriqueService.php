<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\HistoriqueFacture;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class FactureHistoriqueService implements IFactureHistoriqueService
{
    /**
     * Enregistrer une action dans l'historique
     */
    public function log(int $factureId, string $action, array $data = [], ?int $userId = null)
    {
        $userId = $userId ?? Auth::id();
        
        // Vérifier que la facture existe
        $facture = Facture::findOrFail($factureId);
        
        // Extraire la description des données si fournie
        $description = $data['description'] ?? $this->getDefaultDescription($action);
        
        // Récupérer l'IP et le user agent de la requête HTTP
        $ipAddress = Request::ip();
        $userAgent = Request::userAgent();
        
        // Créer l'entrée dans l'historique
        HistoriqueFacture::create([
            'facture_id' => $factureId,
            'action' => $action,
            'description' => $description,
            'user_id' => $userId,
            'donnees' => $data,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
        
        // Continuer à logger dans les historiques CRM si la facture est liée
        // (pour maintenir la compatibilité avec les modules CRM)
        if ($facture->opportunite_id) {
            $this->logOpportunite($facture, $action, $data, $userId);
        }
        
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
        return HistoriqueFacture::where('facture_id', $factureId)
            ->with(['user'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Obtenir une description par défaut selon l'action
     */
    private function getDefaultDescription(string $action): string
    {
        $descriptions = [
            'created' => 'Document créé',
            'updated' => 'Document modifié',
            'deleted' => 'Document supprimé',
            'validation_interne' => 'Document validé par la hiérarchie',
            'validation_externe' => 'Document validé/refusé par le client',
            'annulation' => 'Document annulé',
            'archivage' => 'Document archivé',
            'devis_envoye' => 'Devis envoyé au client',
            'facture_envoyee' => 'Facture envoyée au client',
            'converted_to_facture' => 'Devis converti en facture',
            'created_from_devis' => 'Facture créée à partir du devis',
        ];
        
        return $descriptions[$action] ?? "Action: {$action}";
    }

    /**
     * Logger dans l'historique de l'opportunité (pour compatibilité CRM)
     */
    private function logOpportunite(Facture $facture, string $action, array $data, int $userId)
    {
        if (!class_exists(\Asnec\Crm\App\Models\HistoriqueOpportunite::class)) {
            return;
        }

        $description = $data['description'] ?? $this->getDefaultDescription($action);
        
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
     * Logger dans l'historique du lead (pour compatibilité CRM)
     */
    private function logLead(Facture $facture, string $action, array $data, int $userId)
    {
        if (!class_exists(\Asnec\Crm\App\Models\HistoriqueLead::class)) {
            return;
        }

        $description = $data['description'] ?? $this->getDefaultDescription($action);
        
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

