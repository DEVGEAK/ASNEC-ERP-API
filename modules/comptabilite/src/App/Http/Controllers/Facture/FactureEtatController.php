<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Http\Requests\Facture\FactureEtatRequest;
use Illuminate\Support\Facades\Auth;

class FactureEtatController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Valider un document par la hiérarchie
     */
    public function validateInterne(FactureEtatRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            
            $facture = $this->factureService->validateInterne($id, $userId);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Document validé par la hiérarchie", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Valider ou refuser un devis par le client
     */
    public function validateExterne(FactureEtatRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            $etat = $request->validated()['etat'];
            
            $facture = $this->factureService->validateExterne($id, $etat, $userId);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Validation externe effectuée", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Annuler un document
     */
    public function annuler(FactureEtatRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            $raison = $request->validated()['raison'] ?? null;
            
            $facture = $this->factureService->annuler($id, $userId, $raison);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Document annulé", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Archiver un document
     */
    public function archiver(FactureEtatRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $userId = Auth::id();
            
            $facture = $this->factureService->archiver($id, $userId);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Document archivé", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

