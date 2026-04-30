<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\DeclarationTvaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DeclarationTvaController extends ApiResponse
{
    public function __construct(private DeclarationTvaService $service) {}

    /**
     * GET /api/v1/comptabilite/declaration-tva
     * Params: entreprise_id, date_debut, date_fin
     */
    public function generer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'date_debut'    => 'required|date',
            'date_fin'      => 'required|date|after_or_equal:date_debut',
        ]);

        try {
            $result = $this->service->generer(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin']
            );
            return $this->sendSuccessResponse('Déclaration TVA générée', $result);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
