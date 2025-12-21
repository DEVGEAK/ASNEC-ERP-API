<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Comptabilite\App\Interfaces\ILettrageService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class LettrageController extends Controller
{
    protected ILettrageService $lettrageService;

    public function __construct(ILettrageService $lettrageService)
    {
        $this->lettrageService = $lettrageService;
    }

    /**
     * Effectuer un lettrage automatique
     * 
     * POST /api/v1/comptabilite/lettrage/automatique
     */
    public function lettrerAutomatiquement(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tiers_id' => 'required|integer|exists:tiers,id',
            'compte_comptable_id' => 'required|integer|exists:plan_comptable,id',
        ], [
            'tiers_id.required' => 'Le tiers_id est obligatoire',
            'tiers_id.exists' => 'Le tiers spécifié n\'existe pas',
            'compte_comptable_id.required' => 'Le compte_comptable_id est obligatoire',
            'compte_comptable_id.exists' => 'Le compte comptable spécifié n\'existe pas',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $resultat = $this->lettrageService->lettrerAutomatiquement(
                $request->input('tiers_id'),
                $request->input('compte_comptable_id')
            );

            $statusCode = $resultat['success'] ? 200 : 400;

            return response()->json($resultat, $statusCode);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du lettrage automatique : ' . $e->getMessage()
            ], 500);
        }
    }
}
