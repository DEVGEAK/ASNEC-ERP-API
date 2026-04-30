<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\ControleComptesService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ControleComptesController extends ApiResponse
{
    public function __construct(private ControleComptesService $service) {}

    /**
     * GET /api/v1/comptabilite/controle-comptes
     * Params: entreprise_id, date_debut, date_fin
     */
    public function verifier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'date_debut'    => 'required|date',
            'date_fin'      => 'required|date|after_or_equal:date_debut',
        ]);

        try {
            $result = $this->service->verifier(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin']
            );
            return $this->sendSuccessResponse('Contrôle effectué', $result);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
