<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreTypePrelevementRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTypePrelevementRequest;
use Asnec\Referentiels\App\Models\TypePrelevement;
use Asnec\Referentiels\App\Services\TypePrelevementService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TypePrelevementController extends ApiResponse
{
    protected TypePrelevementService $typePrelevementService;

    public function __construct(TypePrelevementService $typePrelevementService)
    {
        $this->typePrelevementService = $typePrelevementService;
    }

    /**
     * Affiche la liste des types de prélèvement
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'search']);
            $typePrelevements = $this->typePrelevementService->filterTypePrelevements($filters);
            return $this->sendSuccessResponse("Liste des types de prélèvement", $typePrelevements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche un type de prélèvement spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrelevement = $this->typePrelevementService->getTypePrelevementById($id);
            return $this->sendSuccessResponse("Type de prélèvement trouvé", $typePrelevement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée un nouveau type de prélèvement
     */
    public function store(StoreTypePrelevementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrelevement = $this->typePrelevementService->createTypePrelevement($request->validated());
            return $this->sendSuccessResponse("Type de prélèvement créé avec succès", $typePrelevement, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour un type de prélèvement existant
     */
    public function update(UpdateTypePrelevementRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrelevement = $this->typePrelevementService->updateTypePrelevement($request->validated(), $id);
            return $this->sendSuccessResponse("Type de prélèvement modifié avec succès", $typePrelevement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime un type de prélèvement
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $typePrelevement = TypePrelevement::findOrFail($id);

                // Marquer comme supprimé par l'utilisateur connecté
                $typePrelevement->deleted_by = auth()->id();
                $typePrelevement->save();
                $typePrelevement->delete();

                return $this->sendSuccessResponse("Type de prélèvement supprimé avec succès", $typePrelevement);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les types de prélèvement actifs
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrelevements = $this->typePrelevementService->getActiveTypePrelevements();
            return $this->sendSuccessResponse("Types de prélèvement actifs", $typePrelevements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des types de prélèvement selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code_type', 'actif']);
            $typePrelevements = $this->typePrelevementService->searchTypePrelevements($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche", $typePrelevements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des types de prélèvement
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->typePrelevementService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des types de prélèvement", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive un type de prélèvement
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrelevement = $this->typePrelevementService->toggleStatus($id);
            $status = $typePrelevement->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Type de prélèvement {$status} avec succès", $typePrelevement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code type existe déjà
     */
    public function checkCodeType(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeType = $request->input('code_type');
            $excludeId = $request->input('exclude_id');

            $exists = $this->typePrelevementService->codeTypeExists($codeType, $excludeId);

            return $this->sendSuccessResponse("Vérification du code type", [
                'exists' => $exists,
                'code_type' => $codeType
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}