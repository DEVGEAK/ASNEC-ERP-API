<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Interfaces\IPropositionCommercialeService;
use Asnec\Facturation\App\Interfaces\IFacturationDocumentService;
use Illuminate\Support\Facades\Auth;

class PropositionCommercialeService implements IPropositionCommercialeService
{
    protected IFacturationDocumentService $factureService;

    public function __construct(IFacturationDocumentService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Récupérer toutes les propositions commerciales (pro-forma)
     */
    public function getAllPropositionsCommerciales()
    {
        return $this->factureService->getAll(['type' => 'proforma'], 1000)->items();
    }

    /**
     * Récupérer les propositions d'une opportunité spécifique
     */
    public function getPropositionsByOpportunite(int $opportuniteId)
    {
        return $this->factureService->getByOpportunite($opportuniteId)
            ->where('type', 'proforma');
    }

    /**
     * Récupérer une proposition commerciale par son ID
     */
    public function getPropositionCommercialeById(int $id)
    {
        $facture = $this->factureService->get($id);
        if ($facture->type !== 'proforma') {
            throw new \Exception("Le document n'est pas un devis");
        }
        return $facture;
    }

    /**
     * Créer une nouvelle proposition commerciale (facture pro-forma)
     */
    public function createPropositionCommerciale(array $data)
    {
        // Forcer le type à proforma
        $data['type'] = 'proforma';
        
        // Forcer le tag à 'client' car une proposition commerciale est toujours pour un client
        $data['tag'] = 'client';
        
        // Utiliser les colonnes actuelles (etat_validation_interne, statut_envoie_devis) - pas de colonne status
        if (!isset($data['etat_validation_interne'])) {
            $data['etat_validation_interne'] = 'brouillon';
            $data['statut_envoie_devis'] = 'en_attente';
        }
        unset($data['status']); // La table factures n'a pas de colonne status

        return $this->factureService->create($data);
    }

    /**
     * Mettre à jour une proposition commerciale
     */
    public function updatePropositionCommerciale(int $id, array $data)
    {
        unset($data['status']); // La table factures n'a pas de colonne status

        return $this->factureService->update($id, $data);
    }

    /**
     * Supprimer une proposition commerciale
     */
    public function deletePropositionCommerciale(int $id)
    {
        return $this->factureService->delete($id);
    }

    /**
     * Ajouter une prestation à une proposition
     */
    public function addPrestation(int $propositionId, array $data)
    {
        return $this->factureService->addPrestation($propositionId, $data);
    }

    /**
     * Mettre à jour une prestation
     */
    public function updatePrestation(int $prestationId, array $data)
    {
        return $this->factureService->updatePrestation($prestationId, $data);
    }

    /**
     * Supprimer une prestation
     */
    public function deletePrestation(int $prestationId)
    {
        return $this->factureService->removePrestation($prestationId);
    }

    /**
     * Convertir une proposition en facture définitive
     */
    public function convertToFacture(int $id)
    {
        return $this->factureService->convertToFacture($id);
    }
}
