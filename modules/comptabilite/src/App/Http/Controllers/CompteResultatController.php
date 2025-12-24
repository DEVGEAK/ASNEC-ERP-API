<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Services\CompteResultatService;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CompteResultatController extends ApiResponse
{
    protected CompteResultatService $compteResultatService;

    public function __construct(CompteResultatService $compteResultatService)
    {
        $this->compteResultatService = $compteResultatService;
    }

    /**
     * Générer le Compte de Résultat
     * 
     * GET /api/v1/comptabilite/compte-resultat
     * 
     * Paramètres :
     * - entreprise_id (required|integer)
     * - date_debut (required|date)
     * - date_fin (required|date)
     * - niveau_detail (optional|integer|min:1|max:5, default: 3)
     * - avec_soldes_nuls (optional|boolean, default: false)
     * - format (optional|string|in:simplifie,detaille,fiscal, default: simplifie)
     */
    public function generer(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|integer|exists:entreprises,id',
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after_or_equal:date_debut',
                'niveau_detail' => 'nullable|integer|min:1|max:5',
                'avec_soldes_nuls' => 'nullable',
                'format' => 'nullable|string|in:simplifie,detaille,fiscal'
            ]);

            // Convertir avec_soldes_nuls en booléen
            $avecSoldesNuls = false;
            if (isset($validated['avec_soldes_nuls'])) {
                $value = $validated['avec_soldes_nuls'];
                if (is_bool($value)) {
                    $avecSoldesNuls = $value;
                } elseif (is_string($value)) {
                    $avecSoldesNuls = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                } elseif (is_numeric($value)) {
                    $avecSoldesNuls = (bool)$value;
                }
            }

            $result = $this->compteResultatService->genererCompteResultat(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin'],
                $validated['niveau_detail'] ?? 3,
                $avecSoldesNuls,
                $validated['format'] ?? 'simplifie'
            );

            return $this->sendSuccessResponse('Compte de Résultat généré avec succès', $result);

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}