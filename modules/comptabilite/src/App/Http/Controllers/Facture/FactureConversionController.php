<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Http\Requests\Facture\FactureConversionRequest;

class FactureConversionController extends ApiResponse
{
    protected IFactureService $factureService;

    public function __construct(IFactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    /**
     * Convertir un devis en facture
     */
    public function convertToFacture(FactureConversionRequest $request, int $devisId): \Illuminate\Http\JsonResponse
    {
        try {
            $options = $request->validated();
            
            $facture = $this->factureService->convertToFacture($devisId, $options);
            
            // Recharger la facture avec toutes ses relations
            $facture = $this->factureService->get($facture->id);
            
            return $this->sendSuccessResponse("Devis converti en facture avec succès", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

