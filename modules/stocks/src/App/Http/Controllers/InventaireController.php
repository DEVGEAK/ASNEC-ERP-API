<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Stocks\App\Http\Request\StoreInventaireRequest;
use Asnec\Stocks\App\Http\Request\UpdateInventaireRequest;
use Asnec\Stocks\App\Http\Request\CountArticleRequest;
use Asnec\Stocks\App\Models\Inventaire;
use Asnec\Stocks\App\Services\InventaireService;
use Exception;
use Illuminate\Http\Request;

class InventaireController extends ApiResponse
{
    protected InventaireService $inventaireService;

    public function __construct(InventaireService $inventaireService)
    {
        $this->inventaireService = $inventaireService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'entrepot_id', 'statut', 'type_inventaire', 
                'date_debut', 'date_fin', 'search'
            ]);
            $inventaires = $this->inventaireService->filterInventaires($filters);
            return $this->sendSuccessResponse("Liste des inventaires", $inventaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->getAllInventaires($id);
            return $this->sendSuccessResponse("Inventaire trouvé", $inventaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreInventaireRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->createInventaire($request->validated());
            return $this->sendSuccessResponse("Inventaire créé", $inventaire);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateInventaireRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->updateInventaire($request->validated(), $id);
            return $this->sendSuccessResponse("Inventaire modifié", $inventaire);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->inventaireService->deleteInventaire($id);
            return $this->sendSuccessResponse("Inventaire supprimé", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // Actions de workflow
    public function start($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->startInventaire($id);
            return $this->sendSuccessResponse("Inventaire démarré", $inventaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function finish($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->finishInventaire($id);
            return $this->sendSuccessResponse("Inventaire finalisé", $inventaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function validate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->validateInventaire($id);
            return $this->sendSuccessResponse("Inventaire validé", $inventaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function cancel($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaire = $this->inventaireService->cancelInventaire($id);
            return $this->sendSuccessResponse("Inventaire annulé", $inventaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // Gestion du comptage
    public function countArticle(CountArticleRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validated();
            $inventaireArticle = $this->inventaireService->countArticle(
                $id, 
                $validatedData['article_id'], 
                $validatedData['quantite_comptee'],
                $validatedData['observations'] ?? null
            );
            return $this->sendSuccessResponse("Article compté", $inventaireArticle);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function markAsNotCounted(Request $request, $id, $articleId): \Illuminate\Http\JsonResponse
    {
        try {
            $observations = $request->input('observations');
            $inventaireArticle = $this->inventaireService->markArticleAsNotCounted($id, $articleId, $observations);
            return $this->sendSuccessResponse("Article marqué comme non compté", $inventaireArticle);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function generateArticles($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->inventaireService->generateArticlesToCount($id);
            return $this->sendSuccessResponse("Articles générés pour l'inventaire", ['success' => $result]);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // Récupération de données
    public function getArticles($id): \Illuminate\Http\JsonResponse
    {
        try {
            $articles = $this->inventaireService->getInventaireArticles($id);
            return $this->sendSuccessResponse("Articles de l'inventaire", $articles);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getEcarts($id): \Illuminate\Http\JsonResponse
    {
        try {
            $rapport = $this->inventaireService->getEcartsReport($id);
            return $this->sendSuccessResponse("Rapport d'écarts", $rapport);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getMouvements($id): \Illuminate\Http\JsonResponse
    {
        try {
            $mouvements = $this->inventaireService->getInventaireMouvements($id);
            return $this->sendSuccessResponse("Mouvements générés par l'inventaire", $mouvements);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    // Filtres par critères
    public function getByEntrepot($entrepotId): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaires = $this->inventaireService->getInventairesByEntrepot($entrepotId);
            return $this->sendSuccessResponse("Inventaires par entrepôt", $inventaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaires = $this->inventaireService->getInventairesByStatut($statut);
            return $this->sendSuccessResponse("Inventaires par statut", $inventaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $inventaires = $this->inventaireService->getInventairesByType($type);
            return $this->sendSuccessResponse("Inventaires par type", $inventaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function checkAvailability(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $entrepotId = $request->input('entrepot_id');
            if (!$entrepotId) {
                throw new \Exception('L\'ID de l\'entrepôt est requis');
            }
            
            $available = $this->inventaireService->checkInventaireAvailability($entrepotId);
            return $this->sendSuccessResponse("Vérification de disponibilité", [
                'available' => $available,
                'message' => $available ? 'Entrepôt disponible pour inventaire' : 'Un inventaire est déjà en cours dans cet entrepôt'
            ]);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}