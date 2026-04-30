<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\BalanceAgeeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BalanceAgeeController extends ApiResponse
{
    public function __construct(private BalanceAgeeService $service) {}

    /**
     * GET /api/v1/comptabilite/balance-agee
     * Params: entreprise_id, tiers_type (CLIENT|FOURNISSEUR), date_reference?, search?
     */
    public function generer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entreprise_id'  => 'required|integer|exists:entreprises,id',
            'tiers_type'     => 'required|in:CLIENT,FOURNISSEUR',
            'date_reference' => 'nullable|date',
            'search'         => 'nullable|string|max:100',
            'tiers_id'       => 'nullable|integer|exists:tiers,id',
        ]);

        try {
            $result = $this->service->generer(
                $validated['entreprise_id'],
                $validated['tiers_type'],
                $validated
            );
            return $this->sendSuccessResponse('Balance âgée générée', $result);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * GET /api/v1/comptabilite/balance-agee/tiers/{tiersId}
     * Params: entreprise_id, tiers_type, date_reference?
     */
    public function detailTiers(Request $request, int $tiersId): JsonResponse
    {
        $validated = $request->validate([
            'entreprise_id'  => 'required|integer|exists:entreprises,id',
            'tiers_type'     => 'required|in:CLIENT,FOURNISSEUR',
            'date_reference' => 'nullable|date',
        ]);

        try {
            $factures = $this->service->detailTiers(
                $validated['entreprise_id'],
                $tiersId,
                $validated['tiers_type'],
                $validated['date_reference'] ?? null
            );
            return $this->sendSuccessResponse('Détail du tiers', $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
