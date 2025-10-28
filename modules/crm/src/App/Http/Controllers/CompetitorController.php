<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Interfaces\ICompetitorService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CompetitorController extends ApiResponse
{
    protected $competitorService;

    public function __construct(ICompetitorService $competitorService)
    {
        $this->competitorService = $competitorService;
    }

    /**
     * Liste des concurrents
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['niveau_menace', 'actif', 'search']);
            $competitors = $this->competitorService->getAllCompetitors($filters);

            return $this->sendSuccessResponse('Liste des concurrents récupérée avec succès', $competitors);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Afficher un concurrent
     */
    public function show($id): JsonResponse
    {
        try {
            $competitor = $this->competitorService->getCompetitorById($id);
            return $this->sendSuccessResponse('Concurrent récupéré avec succès', $competitor);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer un concurrent
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_concurrent' => 'required|string|max:100|unique:competitors,nom_concurrent',
                'site_web' => 'nullable|url',
                'prix_moyen' => 'nullable|numeric|min:0',
                'forces' => 'nullable|string',
                'faiblesses' => 'nullable|string',
                'niveau_menace' => 'nullable|in:Faible,Moyen,Élevé,Très élevé',
                'argumentaire_contre' => 'nullable|string',
                'notes' => 'nullable|string',
                'actif' => 'nullable|boolean',
            ]);

            $competitor = $this->competitorService->createCompetitor($validated);

            return $this->sendSuccessResponse('Concurrent créé avec succès', $competitor, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendErrorResponse('Données de validation échouées', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un concurrent
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_concurrent' => 'sometimes|string|max:100|unique:competitors,nom_concurrent,' . $id,
                'site_web' => 'nullable|url',
                'prix_moyen' => 'nullable|numeric|min:0',
                'forces' => 'nullable|string',
                'faiblesses' => 'nullable|string',
                'niveau_menace' => 'nullable|in:Faible,Moyen,Élevé,Très élevé',
                'argumentaire_contre' => 'nullable|string',
                'dernier_benchmark' => 'nullable|date',
                'notes' => 'nullable|string',
                'actif' => 'nullable|boolean',
            ]);

            $competitor = $this->competitorService->updateCompetitor($id, $validated);

            return $this->sendSuccessResponse('Concurrent mis à jour avec succès', $competitor);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendErrorResponse('Données de validation échouées', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un concurrent
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->competitorService->deleteCompetitor($id);
            return $this->sendSuccessResponse('Concurrent supprimé avec succès', null);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Liste des concurrents actifs
     */
    public function actifs(): JsonResponse
    {
        try {
            $competitors = $this->competitorService->getCompetitorsActifs();
            return $this->sendSuccessResponse('Concurrents actifs récupérés avec succès', $competitors);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Benchmark des concurrents
     */
    public function benchmark(): JsonResponse
    {
        try {
            $benchmark = $this->competitorService->getBenchmark();
            return $this->sendSuccessResponse('Benchmark récupéré avec succès', $benchmark);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Opportunités d'un concurrent
     */
    public function opportunites($id): JsonResponse
    {
        try {
            $opportunites = $this->competitorService->getOpportunites($id);
            return $this->sendSuccessResponse('Opportunités récupérées avec succès', $opportunites);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Statistiques d'un concurrent
     */
    public function statistiques($id): JsonResponse
    {
        try {
            $stats = $this->competitorService->getStatistiques($id);
            return $this->sendSuccessResponse('Statistiques récupérées avec succès', $stats);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour les statistiques d'un concurrent
     */
    public function updateStatistiques($id): JsonResponse
    {
        try {
            $this->competitorService->updateStatistiques($id);
            return $this->sendSuccessResponse('Statistiques mises à jour avec succès', null);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
