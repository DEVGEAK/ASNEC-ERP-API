<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Illuminate\Http\Request;

class FacturePaiementController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Recalculer les montants d'un document
     */
    public function recalculateMontants(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->factureService->recalculateMontants($id);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($id);
            
            return $this->sendSuccessResponse("Montants recalculés avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour l'état de paiement
     */
    public function updateEtatPaiement(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->factureService->updateEtatPaiement($id);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($id);
            
            return $this->sendSuccessResponse("État de paiement mis à jour", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

