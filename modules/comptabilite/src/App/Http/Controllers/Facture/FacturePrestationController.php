<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Http\Requests\Facture\FacturePrestationRequest;

class FacturePrestationController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Ajouter une prestation à un document
     */
    public function store(FacturePrestationRequest $request, int $factureId): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationData = $request->validated();
            
            $prestation = $this->factureService->addPrestation($factureId, $prestationData);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($factureId);
            
            return $this->sendSuccessResponse("Prestation ajoutée avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour une prestation
     */
    public function update(FacturePrestationRequest $request, int $prestationId): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validated();
            
            $prestation = $this->factureService->updatePrestation($prestationId, $data);
            
            // Récupérer la facture associée pour la retourner
            $facturePrestation = \Asnec\Comptabilite\App\Models\FacturePrestation::findOrFail($prestationId);
            $factureId = $facturePrestation->facture_id;
            $facture = $this->factureService->get($factureId);
            
            return $this->sendSuccessResponse("Prestation mise à jour avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer une prestation
     */
    public function destroy(int $prestationId): \Illuminate\Http\JsonResponse
    {
        try {
            // Récupérer la facture associée avant suppression
            $facturePrestation = \Asnec\Comptabilite\App\Models\FacturePrestation::findOrFail($prestationId);
            $factureId = $facturePrestation->facture_id;
            
            $this->factureService->removePrestation($prestationId);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($factureId);
            
            return $this->sendSuccessResponse("Prestation supprimée avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

