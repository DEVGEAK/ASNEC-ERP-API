<?php

namespace Asnec\Referentiels\App\Controllers;

use Asnec\Referentiels\App\Interfaces\SymptomeAnalysisInterface;
use Asnec\Referentiels\App\Requests\AnalyseSymptomesRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/**
 * Contrôleur pour l'analyse des symptômes et récupération d'assistants de consultation
 *
 * Ce contrôleur expose deux actions principales :
 * 1. Obtenir les 3 hypothèses de pathologies les plus probables à partir des symptômes
 * 2. Obtenir l'assistant de consultation complet pour une pathologie spécifique
 */
class SymptomeAnalysisController extends Controller
{
    /**
     * Service d'analyse des symptômes
     */
    protected SymptomeAnalysisInterface $symptomeAnalysisService;

    /**
     * Constructor
     */
    public function __construct(SymptomeAnalysisInterface $symptomeAnalysisService)
    {
        $this->symptomeAnalysisService = $symptomeAnalysisService;
    }

    /**
     * Obtient les 3 hypothèses de pathologies les plus probables
     *
     * Analyse les symptômes fournis et retourne uniquement les 3 pathologies
     * les plus probables avec leur score et informations de base.
     *
     * @param AnalyseSymptomesRequest $request Request validée contenant les symptômes
     * @return JsonResponse Response JSON avec les 3 hypothèses les plus probables
     *
     * @example
     * POST /api/v1/referentiels/assistants-consultation/hypotheses-probables
     * Body: {
     *     "symptomes_ids": [1, 2, 3, 5]
     * }
     *
     * Response: {
     *     "success": true,
     *     "message": "Hypothèses de pathologies récupérées avec succès",
     *     "data": {
     *         "symptomes_analyses": [1, 2, 3, 5],
     *         "nombre_symptomes": 4,
     *         "hypotheses": [
     *             {
     *                 "pathologie_id": 10,
     *                 "pathologie": {...},
     *                 "score": 8.5,
     *                 "pourcentage_correspondance": 85.5,
     *                 "type_presomption": "FORTE"
     *             },
     *             ...
     *         ]
     *     }
     * }
     */
    public function getHypothesesProbables(AnalyseSymptomesRequest $request): JsonResponse
    {
        try {
            // Récupérer les symptômes validés
            $symptomesIds = $request->input('symptomes_ids');

            Log::info('Requête d\'obtention des hypothèses probables', [
                'symptomes_count' => count($symptomesIds),
                'symptomes_ids' => $symptomesIds
            ]);

            // Appeler le service pour obtenir les 3 hypothèses les plus probables
            $hypotheses = $this->symptomeAnalysisService->getTopHypotheses($symptomesIds, 3);

            // Construire la réponse
            $response = [
                'success' => true,
                'message' => $hypotheses->isEmpty()
                    ? 'Aucune hypothèse ne correspond aux symptômes saisis'
                    : 'Hypothèses de pathologies récupérées avec succès',
                'data' => [
                    'hypotheses' => $hypotheses->toArray(),
                ]
            ];

            Log::info('Hypothèses récupérées avec succès', [
                'nombre_hypotheses' => $hypotheses->count()
            ]);

            return response()->json($response, 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'obtention des hypothèses', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l\'obtention des hypothèses',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne du serveur'
            ], 500);
        }
    }

    /**
     * Obtient l'assistant de consultation complet pour une pathologie
     *
     * Retourne toutes les informations de l'assistant de consultation associé
     * à la pathologie, incluant les protocoles complets avec médicaments, examens et soins.
     *
     * @param int $pathologieId ID de la pathologie
     * @return JsonResponse Response JSON avec l'assistant de consultation complet
     *
     * @example
     * GET /api/v1/referentiels/assistants-consultation/par-pathologie/{pathologieId}
     *
     * Response: {
     *     "success": true,
     *     "message": "Assistant de consultation récupéré avec succès",
     *     "data": {
     *         "assistant_consultation": {
     *             "id": 1,
     *             "nom": "Assistant Paludisme",
     *             "pathologie": {...},
     *             "protocole": {
     *                 "medicaments": [...],
     *                 "examens": [...],
     *                 "soins": [...],
     *                 "medicaments_alternatifs": [...]
     *             }
     *         }
     *     }
     * }
     */
    public function getAssistantConsultationByPathologie(int $pathologieId): JsonResponse
    {
        try {
            Log::info('Requête d\'obtention de l\'assistant de consultation', [
                'pathologie_id' => $pathologieId
            ]);

            // Appeler le service pour obtenir l'assistant de consultation
            $assistantConsultation = $this->symptomeAnalysisService->getAssistantConsultationByPathologie($pathologieId);

            if (!$assistantConsultation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun assistant de consultation trouvé pour cette pathologie',
                ], 404);
            }

            // Construire la réponse
            $response = [
                'success' => true,
                'message' => 'Assistant de consultation récupéré avec succès',
                'data' => $assistantConsultation
            ];

            Log::info('Assistant de consultation récupéré avec succès', [
                'pathologie_id' => $pathologieId,
                'assistant_id' => $assistantConsultation['id'] ?? null
            ]);

            return response()->json($response, 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'obtention de l\'assistant de consultation', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'pathologie_id' => $pathologieId
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l\'obtention de l\'assistant de consultation',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne du serveur'
            ], 500);
        }
    }
}

