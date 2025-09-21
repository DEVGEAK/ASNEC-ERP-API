<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreTypeEquipementRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTypeEquipementRequest;
use Asnec\Referentiels\App\Models\TypeEquipement;
use Asnec\Referentiels\App\Services\TypeEquipementService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TypeEquipementController extends ApiResponse
{
    protected TypeEquipementService $typeEquipementService;

    public function __construct(TypeEquipementService $typeEquipementService)
    {
        $this->typeEquipementService = $typeEquipementService;
    }

    /**
     * Affiche la liste des types d'équipements
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'search']);
            $typeEquipements = $this->typeEquipementService->filterTypeEquipements($filters);
            return $this->sendSuccessResponse("Liste des types d'équipements", $typeEquipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche un type d'équipement spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeEquipement = $this->typeEquipementService->getTypeEquipementById($id);
            return $this->sendSuccessResponse("Type d'équipement trouvé", $typeEquipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée un nouveau type d'équipement
     */
    public function store(StoreTypeEquipementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $typeEquipement = $this->typeEquipementService->createTypeEquipement($request->validated());
            return $this->sendSuccessResponse("Type d'équipement créé avec succès", $typeEquipement, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour un type d'équipement existant
     */
    public function update(UpdateTypeEquipementRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeEquipement = $this->typeEquipementService->updateTypeEquipement($request->validated(), $id);
            return $this->sendSuccessResponse("Type d'équipement modifié avec succès", $typeEquipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime un type d'équipement
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $typeEquipement = TypeEquipement::findOrFail($id);

                // Marquer comme supprimé par l'utilisateur connecté
                $typeEquipement->deleted_by = auth()->id();
                $typeEquipement->save();

                // Supprimer le type d'équipement
                $this->typeEquipementService->deleteTypeEquipement($id);

                return $this->sendSuccessResponse("Type d'équipement supprimé avec succès", $typeEquipement);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les types d'équipements actifs
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $typeEquipements = $this->typeEquipementService->getActiveTypeEquipements();
            return $this->sendSuccessResponse("Types d'équipements actifs", $typeEquipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des types d'équipements selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code_type_equipement', 'actif']);
            $typeEquipements = $this->typeEquipementService->searchTypeEquipements($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche", $typeEquipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des types d'équipements
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->typeEquipementService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des types d'équipements", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive un type d'équipement
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeEquipement = $this->typeEquipementService->toggleStatus($id);
            $status = $typeEquipement->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Type d'équipement {$status} avec succès", $typeEquipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code type équipement existe déjà
     */
    public function checkCodeTypeEquipement(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeTypeEquipement = $request->input('code_type_equipement');
            $excludeId = $request->input('exclude_id');

            $exists = $this->typeEquipementService->codeTypeEquipementExists($codeTypeEquipement, $excludeId);

            return $this->sendSuccessResponse("Vérification du code type équipement", [
                'exists' => $exists,
                'code_type_equipement' => $codeTypeEquipement
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}