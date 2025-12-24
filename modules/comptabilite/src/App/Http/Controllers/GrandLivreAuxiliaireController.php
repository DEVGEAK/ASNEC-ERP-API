<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Services\GrandLivreAuxiliaireService;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GrandLivreAuxiliaireController extends ApiResponse
{
    protected GrandLivreAuxiliaireService $grandLivreAuxiliaireService;

    public function __construct(GrandLivreAuxiliaireService $grandLivreAuxiliaireService)
    {
        $this->grandLivreAuxiliaireService = $grandLivreAuxiliaireService;
    }

    /**
     * Générer le Grand Livre Auxiliaire
     * 
     * GET /api/v1/comptabilite/grand-livre-auxiliaire
     * 
     * Paramètres :
     * - entreprise_id (required|integer)
     * - date_debut (required|date)
     * - date_fin (required|date)
     * - compte_id (optional|integer)
     * - comptes_ids (optional|array)
     * - classe_compte (optional|string)
     * - numero_compte (optional|string)
     * - avec_soldes_nuls (optional|boolean, default: false)
     * - tri (optional|string|in:date,numero_piece, default: date)
     */
    public function generer(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|integer|exists:entreprises,id',
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after_or_equal:date_debut',
                'compte_id' => 'nullable|integer|exists:plan_comptable,id',
                'comptes_ids' => 'nullable|array',
                'comptes_ids.*' => 'integer|exists:plan_comptable,id',
                'classe_compte' => 'nullable|string|in:1,2,3,4,5,6,7,8',
                'numero_compte' => 'nullable|string|max:50',
                'avec_soldes_nuls' => 'nullable',
                'tri' => 'nullable|string|in:date,numero_piece'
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

            $result = $this->grandLivreAuxiliaireService->genererGrandLivreAuxiliaire(
                $validated['entreprise_id'],
                $validated['date_debut'],
                $validated['date_fin'],
                $validated['compte_id'] ?? null,
                $validated['comptes_ids'] ?? null,
                $validated['classe_compte'] ?? null,
                $validated['numero_compte'] ?? null,
                $avecSoldesNuls,
                $validated['tri'] ?? 'date'
            );

            return $this->sendSuccessResponse('Grand Livre Auxiliaire généré avec succès', $result);

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}