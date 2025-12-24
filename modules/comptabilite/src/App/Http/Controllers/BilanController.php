<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Services\BilanService;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BilanController extends ApiResponse
{
    protected BilanService $bilanService;

    public function __construct(BilanService $bilanService)
    {
        $this->bilanService = $bilanService;
    }

    /**
     * Générer le Bilan
     * 
     * GET /api/v1/comptabilite/bilan
     * 
     * Paramètres :
     * - entreprise_id (required|integer)
     * - date_cloture (required|date)
     * - avec_soldes_nuls (optional|boolean, default: false)
     * - niveau_detail (optional|integer|min:1|max:5, default: 2)
     * - format (optional|string|in:simplifie,detaille,fonctionnel, default: simplifie)
     * - comparatif (optional|boolean, default: false)
     */
    public function generer(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|integer|exists:entreprises,id',
                'date_cloture' => 'required|date',
                'avec_soldes_nuls' => 'nullable',
                'niveau_detail' => 'nullable|integer|min:1|max:5',
                'format' => 'nullable|string|in:simplifie,detaille,fonctionnel',
                'comparatif' => 'nullable'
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

            // Convertir comparatif en booléen
            $comparatif = false;
            if (isset($validated['comparatif'])) {
                $value = $validated['comparatif'];
                if (is_bool($value)) {
                    $comparatif = $value;
                } elseif (is_string($value)) {
                    $comparatif = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                } elseif (is_numeric($value)) {
                    $comparatif = (bool)$value;
                }
            }

            $result = $this->bilanService->genererBilan(
                $validated['entreprise_id'],
                $validated['date_cloture'],
                $avecSoldesNuls,
                $validated['niveau_detail'] ?? 2,
                $validated['format'] ?? 'simplifie',
                $comparatif
            );

            return $this->sendSuccessResponse('Bilan généré avec succès', $result);

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}