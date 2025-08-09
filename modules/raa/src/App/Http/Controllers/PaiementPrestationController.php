<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StorePaiementRequest;
use Asnec\Raa\App\Services\PaiementService;

class PaiementPrestationController extends ApiResponse
{
    protected PaiementService $paiementService;

    public function __construct(PaiementService $paiementService)
    {
        $this->paiementService = $paiementService;
    }

    public function createPaiementPrestation(StorePaiementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validated();
            $paiement =  $this->paiementService->createPaiement($validated['paiement'], $validated['prestations']);
            return $this->sendSuccessResponse('Paiement créé avec succès', $paiement);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
