<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\TableauTresorerieService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TableauTresorerieController extends ApiResponse
{
    public function __construct(private TableauTresorerieService $service) {}

    /**
     * GET /api/v1/comptabilite/tableau-tresorerie
     * Params: entreprise_id, date_debut, date_fin, granularite? (mois|semaine)
     */
    public function generer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entreprise_id' => 'required|integer|exists:entreprises,id',
            'date_debut'    => 'required|date',
            'date_fin'      => 'required|date|after_or_equal:date_debut',
            'granularite'   => 'nullable|in:mois,semaine',
        ]);

        try {
            $result = $this->service->generer(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin'],
                $validated['granularite'] ?? 'mois'
            );
            return $this->sendSuccessResponse('Tableau de trésorerie généré', $result);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
