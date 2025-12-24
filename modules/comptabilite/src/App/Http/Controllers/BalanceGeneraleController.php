<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Services\BalanceGeneraleService;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BalanceGeneraleController extends ApiResponse
{
    protected BalanceGeneraleService $balanceGeneraleService;

    public function __construct(BalanceGeneraleService $balanceGeneraleService)
    {
        $this->balanceGeneraleService = $balanceGeneraleService;
    }

    /**
     * Générer la Balance Générale
     * 
     * GET /api/v1/comptabilite/balance-generale
     * 
     * Paramètres :
     * - entreprise_id (required|integer)
     * - date_debut (required|date)
     * - date_fin (required|date)
     * - avec_solde_nul (optional|boolean, default: false)
     * - niveau_detail (optional|integer)
     */
    public function generer(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|integer|exists:entreprises,id',
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after_or_equal:date_debut',
                'avec_solde_nul' => 'nullable',
                'niveau_detail' => 'nullable|integer|min:1|max:10'
            ]);

            // Convertir avec_solde_nul en booléen (peut être string "true"/"false" ou booléen)
            $avecSoldeNul = false;
            if (isset($validated['avec_solde_nul'])) {
                $value = $validated['avec_solde_nul'];
                if (is_bool($value)) {
                    $avecSoldeNul = $value;
                } elseif (is_string($value)) {
                    $avecSoldeNul = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                } elseif (is_numeric($value)) {
                    $avecSoldeNul = (bool)$value;
                }
            }

            $result = $this->balanceGeneraleService->genererBalanceGenerale(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin'],
                $avecSoldeNul,
                $validated['niveau_detail'] ?? null
            );

            return $this->sendSuccessResponse('Balance Générale générée avec succès', $result);

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}