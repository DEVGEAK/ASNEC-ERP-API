<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureMarquageEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FactureMarquageEnvoiController extends ApiResponse
{
    protected IFactureMarquageEnvoiService $marquageEnvoiService;
    protected IFactureService $factureService;

    public function __construct(
        IFactureMarquageEnvoiService $marquageEnvoiService,
        IFactureService $factureService
    ) {
        $this->marquageEnvoiService = $marquageEnvoiService;
        $this->factureService = $factureService;
    }

    /**
     * Marquer un devis comme envoyé
     * 
     * Route: POST /comptabilite/factures/{id}/marquer-envoie-devis
     */
    public function marquerEnvoieDevis(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return $this->sendErrorResponse('Utilisateur non authentifié', [], 401);
            }

            $facture = $this->marquageEnvoiService->marquerEnvoieDevis($id, $userId);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Devis marqué comme envoyé avec succès", $facture);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors du marquage d\'envoi du devis', [
                'facture_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Marquer une facture comme envoyée
     * 
     * Route: POST /comptabilite/factures/{id}/marquer-envoie-facture
     */
    public function marquerEnvoieFacture(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return $this->sendErrorResponse('Utilisateur non authentifié', [], 401);
            }

            $facture = $this->marquageEnvoiService->marquerEnvoieFacture($id, $userId);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Facture marquée comme envoyée avec succès", $facture);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors du marquage d\'envoi de la facture', [
                'facture_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }
}

