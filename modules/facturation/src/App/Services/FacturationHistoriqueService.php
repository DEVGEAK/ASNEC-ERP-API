<?php

namespace Asnec\Facturation\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\HistoriqueFacture;
use Asnec\Facturation\App\Interfaces\IFacturationHistoriqueService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class FacturationHistoriqueService implements IFacturationHistoriqueService
{
    public function log(int $factureId, string $action, array $data = [], ?int $userId = null)
    {
        $userId = $userId ?? Auth::id();
        $facture = Facture::findOrFail($factureId);
        $description = $data['description'] ?? $this->getDefaultDescription($action);

        HistoriqueFacture::create([
            'facture_id' => $factureId,
            'action' => $action,
            'description' => $description,
            'user_id' => $userId,
            'donnees' => $data,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);

        if ($facture->opportunite_id) {
            $this->logOpportunite($facture, $action, $data);
        }

        if ($facture->lead_id) {
            $this->logLead($facture, $action, $data);
        }

        return true;
    }

    public function getHistorique(int $factureId)
    {
        return HistoriqueFacture::where('facture_id', $factureId)
            ->with(['user'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function getDefaultDescription(string $action): string
    {
        $descriptions = [
            'created' => 'Document cree',
            'updated' => 'Document modifie',
            'deleted' => 'Document supprime',
            'validation_interne' => 'Document valide par la hierarchie',
            'validation_externe' => 'Document valide/refuse par le client',
            'annulation' => 'Document annule',
            'archivage' => 'Document archive',
            'devis_envoye' => 'Devis envoye au client',
            'facture_envoyee' => 'Facture envoyee au client',
            'converted_to_facture' => 'Devis converti en facture',
            'created_from_devis' => 'Facture creee a partir du devis',
        ];

        return $descriptions[$action] ?? "Action: {$action}";
    }

    private function logOpportunite(Facture $facture, string $action, array $data): void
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

    private function logLead(Facture $facture, string $action, array $data): void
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
