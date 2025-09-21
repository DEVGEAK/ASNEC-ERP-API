<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreContenantRequest;
use Asnec\Referentiels\App\Http\Request\UpdateContenantRequest;
use Asnec\Referentiels\App\Models\Contenant;
use Asnec\Referentiels\App\Services\ContenantService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContenantController extends ApiResponse
{
    protected ContenantService $contenantService;

    public function __construct(ContenantService $contenantService)
    {
        $this->contenantService = $contenantService;
    }

    /**
     * Affiche la liste des contenants
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'type_contenant', 'materiau', 'sterilise', 'search']);
            $contenants = $this->contenantService->filterContenants($filters);
            return $this->sendSuccessResponse("Liste des contenants", $contenants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche un contenant spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $contenant = $this->contenantService->getContenantById($id);
            return $this->sendSuccessResponse("Contenant trouvé", $contenant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée un nouveau contenant
     */
    public function store(StoreContenantRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $contenant = $this->contenantService->createContenant($request->validated());
            return $this->sendSuccessResponse("Contenant créé avec succès", $contenant, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour un contenant existant
     */
    public function update(UpdateContenantRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $contenant = $this->contenantService->updateContenant($request->validated(), $id);
            return $this->sendSuccessResponse("Contenant modifié avec succès", $contenant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime un contenant
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $contenant = Contenant::findOrFail($id);

                // Marquer comme supprimé par l'utilisateur connecté
                $contenant->deleted_by = auth()->id();
                $contenant->save();

                // Supprimer le contenant (détachement des relations géré dans le service)
                $this->contenantService->deleteContenant($id);

                return $this->sendSuccessResponse("Contenant supprimé avec succès", $contenant);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les contenants actifs
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $contenants = $this->contenantService->getActiveContenants();
            return $this->sendSuccessResponse("Contenants actifs", $contenants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des contenants selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code_contenant', 'type_contenant', 'actif', 'sterilise']);
            $contenants = $this->contenantService->searchContenants($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche", $contenants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des contenants
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->contenantService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des contenants", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive un contenant
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $contenant = $this->contenantService->toggleStatus($id);
            $status = $contenant->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Contenant {$status} avec succès", $contenant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les contenants par type de prélèvement
     */
    public function getByTypePrelevement($typePrelevementId): \Illuminate\Http\JsonResponse
    {
        try {
            $contenants = $this->contenantService->getContenantsByTypePrelevement($typePrelevementId);
            return $this->sendSuccessResponse("Contenants pour le type de prélèvement", $contenants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code contenant existe déjà
     */
    public function checkCodeContenant(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeContenant = $request->input('code_contenant');
            $excludeId = $request->input('exclude_id');

            $exists = $this->contenantService->codeContenantExists($codeContenant, $excludeId);

            return $this->sendSuccessResponse("Vérification du code contenant", [
                'exists' => $exists,
                'code_contenant' => $codeContenant
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Associe un contenant à des types de prélèvement
     */
    public function associateToTypePrelevements(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'type_prelevement_ids' => 'required|array',
                'type_prelevement_ids.*' => 'integer|exists:type_prelevements,id'
            ]);

            $contenant = $this->contenantService->associateToTypePrelevements(
                $id,
                $request->input('type_prelevement_ids')
            );

            return $this->sendSuccessResponse("Associations mises à jour", $contenant);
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
                'type_contenant' => Contenant::TYPE_CONTENANT_OPTIONS,
                'additif' => Contenant::ADDITIF_OPTIONS,
                'materiau' => Contenant::MATERIAU_OPTIONS
            ];

            return $this->sendSuccessResponse("Options pour les formulaires", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}