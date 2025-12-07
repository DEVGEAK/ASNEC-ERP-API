<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Http\Requests\Facture\FactureEnvoiRequest;
use Illuminate\Support\Facades\Auth;

class FactureEnvoiController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Envoyer un devis au client
     */
    public function envoyerDevis(FactureEnvoiRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            $options = $request->validated();
            
            $facture = $this->factureService->envoyerDevis($id, $userId, $options);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Devis envoyé avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer une facture au client
     */
    public function envoyerFacture(FactureEnvoiRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            $options = $request->validated();
            
            $facture = $this->factureService->envoyerFacture($id, $userId, $options);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Facture envoyée avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

