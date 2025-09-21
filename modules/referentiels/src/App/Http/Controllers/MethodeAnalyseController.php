<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Requests\StoreMethodeAnalyseRequest;
use Asnec\Referentiels\App\Http\Requests\UpdateMethodeAnalyseRequest;
use Asnec\Referentiels\App\Models\MethodeAnalyse;
use Asnec\Referentiels\App\Services\MethodeAnalyseService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MethodeAnalyseController extends ApiResponse
{
    protected MethodeAnalyseService $methodeAnalyseService;

    public function __construct(MethodeAnalyseService $methodeAnalyseService)
    {
        $this->methodeAnalyseService = $methodeAnalyseService;
    }

    /**
     * Affiche la liste des méthodes d'analyse
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'type_analyse', 'search']);
            $methodeAnalyses = $this->methodeAnalyseService->filterMethodeAnalyses($filters);
            return $this->sendSuccessResponse("Liste des méthodes d'analyse", $methodeAnalyses);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche une méthode d'analyse spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $methodeAnalyse = $this->methodeAnalyseService->getMethodeAnalyseById($id);
            return $this->sendSuccessResponse("Méthode d'analyse trouvée", $methodeAnalyse);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée une nouvelle méthode d'analyse
     */
    public function store(StoreMethodeAnalyseRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $methodeAnalyse = $this->methodeAnalyseService->createMethodeAnalyse($request->validated());
            return $this->sendSuccessResponse("Méthode d'analyse créée avec succès", $methodeAnalyse, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour une méthode d'analyse existante
     */
    public function update(UpdateMethodeAnalyseRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $methodeAnalyse = $this->methodeAnalyseService->updateMethodeAnalyse($request->validated(), $id);
            return $this->sendSuccessResponse("Méthode d'analyse modifiée avec succès", $methodeAnalyse);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime une méthode d'analyse
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $methodeAnalyse = MethodeAnalyse::findOrFail($id);

                // Marquer comme supprimé par l'utilisateur connecté
                $methodeAnalyse->deleted_by = auth()->id();
                $methodeAnalyse->save();

                // Supprimer la méthode d'analyse (détachement des relations géré dans le service)
                $this->methodeAnalyseService->deleteMethodeAnalyse($id);

                return $this->sendSuccessResponse("Méthode d'analyse supprimée avec succès", $methodeAnalyse);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les méthodes d'analyse actives
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $methodeAnalyses = $this->methodeAnalyseService->getActiveMethodeAnalyses();
            return $this->sendSuccessResponse("Méthodes d'analyse actives", $methodeAnalyses);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des méthodes d'analyse selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code_methode', 'type_analyse', 'actif']);
            $methodeAnalyses = $this->methodeAnalyseService->searchMethodeAnalyses($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche", $methodeAnalyses);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des méthodes d'analyse
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->methodeAnalyseService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des méthodes d'analyse", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive une méthode d'analyse
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $methodeAnalyse = $this->methodeAnalyseService->toggleStatus($id);
            $status = $methodeAnalyse->actif ? 'activée' : 'désactivée';
            return $this->sendSuccessResponse("Méthode d'analyse {$status} avec succès", $methodeAnalyse);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les méthodes d'analyse par type
     */
    public function byType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $methodeAnalyses = $this->methodeAnalyseService->getMethodeAnalysesByType($type);
            return $this->sendSuccessResponse("Méthodes d'analyse pour le type {$type}", $methodeAnalyses);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code méthode existe déjà
     */
    public function checkCodeMethode(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeMethode = $request->input('code_methode');
            $excludeId = $request->input('exclude_id');

            $exists = $this->methodeAnalyseService->codeMethodeExists($codeMethode, $excludeId);

            return $this->sendSuccessResponse("Vérification du code méthode", [
                'exists' => $exists,
                'code_methode' => $codeMethode
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Associe une méthode d'analyse à des types de prélèvement
     */
    public function associateToTypePrelevements(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'type_prelevement_ids' => 'required|array',
                'type_prelevement_ids.*' => 'integer|exists:type_prelevements,id'
            ]);

            $methodeAnalyse = $this->methodeAnalyseService->associateToTypePrelevements(
                $id,
                $request->input('type_prelevement_ids')
            );

            return $this->sendSuccessResponse("Associations mises à jour", $methodeAnalyse);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les options pour les dropdowns
     */
    public function getOptions(): \Illuminate\Http\JsonResponse
    {
        try {
            $options = [
                'type_analyse' => MethodeAnalyse::TYPE_ANALYSE_OPTIONS
            ];

            return $this->sendSuccessResponse("Options pour les formulaires", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}