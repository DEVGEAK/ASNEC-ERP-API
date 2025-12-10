<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Http\Requests\StorePlanComptableRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdatePlanComptableRequest;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableService;
use Asnec\Comptabilite\App\Models\PlanComptable;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PlanComptableController extends ApiResponse
{
    use AuthUserTrait;

    protected IPlanComptableService $planComptableService;

    public function __construct(IPlanComptableService $planComptableService)
    {
        $this->planComptableService = $planComptableService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['niveau', 'code', 'code_plan_comptable', 'code_plan_comptable_sys', 'parent_id', 'type', 'nature', 'categorie_plan_comptable_id', 'version_plan_comptable_id', 'search']);
            $planComptable = $this->planComptableService->filterPlanComptable($filters);
            return $this->sendSuccessResponse("Liste des plans comptables", $planComptable);
        } catch (Exception $e) {
            Log::error("PlanComptableController::index - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getAllPlanComptable($id);
            return $this->sendSuccessResponse("Plan comptable trouvé", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StorePlanComptableRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->createPlanComptable($request->validated());
            return $this->sendSuccessResponse("Plan comptable créé", $planComptable, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdatePlanComptableRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->updatePlanComptable($request->validated(), $id);
            return $this->sendSuccessResponse("Plan comptable modifié", $planComptable, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = PlanComptable::findOrFail($id);
            
            $planComptable->deleted_by = $this->getAuthenticatedUserId();
            $planComptable->save();
            $planComptable->delete();
            
            return $this->sendSuccessResponse("Plan comptable supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByNiveau($niveau): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getPlanComptableByNiveau($niveau);
            return $this->sendSuccessResponse("Plans comptables par niveau", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCode($code): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getPlanComptableByCode($code);
            return $this->sendSuccessResponse("Plan comptable par code", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCodePlanComptable($codePlanComptable): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getPlanComptableByCodePlanComptable($codePlanComptable);
            return $this->sendSuccessResponse("Plan comptable par code plan comptable", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCodePlanComptableSys($codePlanComptableSys): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getPlanComptableByCodePlanComptableSys($codePlanComptableSys);
            return $this->sendSuccessResponse("Plan comptable par code plan comptable système", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getParents(): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getParents();
            return $this->sendSuccessResponse("Plans comptables parents", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getChildren(): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->getChildren();
            return $this->sendSuccessResponse("Plans comptables enfants", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rechercher les comptes par catégorie (CHARGE, IMMOBILISATION, PRODUIT, REVENU)
     */
    public function getByCategorieCodes(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $search = $request->get('search', '');
            
            // Récupérer les codes de catégories depuis la requête, par défaut CHARGE et IMMOBILISATION
            $requestCodes = $request->get('codes', []);
            if (empty($requestCodes) || !is_array($requestCodes)) {
                // Par défaut, utiliser CHARGE et IMMOBILISATION pour compatibilité
                $categorieCodes = ['CHARGE', 'IMMOBILISATION'];
            } else {
                $categorieCodes = $requestCodes;
            }
            
            $categorieIds = \Asnec\Comptabilite\App\Models\CategoriePlanComptable::whereIn('code', $categorieCodes)
                ->pluck('id')
                ->toArray();
            
            if (empty($categorieIds)) {
                return $this->sendSuccessResponse("Aucun compte trouvé", []);
            }
            
            // Construire la requête avec filtres (utiliser PlanComptableInstance qui utilise la table plan_comptable)
            $query = \Asnec\Comptabilite\App\Models\PlanComptableInstance::with('categorie')
                ->whereIn('categorie_plan_comptable_id', $categorieIds);
            
            // Recherche textuelle
            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('libelle', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
                      ->orWhere('code_plan_comptable', 'LIKE', "%{$search}%")
                      ->orWhere('code_plan_comptable_sys', 'LIKE', "%{$search}%");
                });
            }
            
            $planComptable = $query->orderBy('code', 'asc')->get();
            $codesStr = implode(' et ', $categorieCodes);
            return $this->sendSuccessResponse("Comptes par catégories {$codesStr}", $planComptable);
        } catch (Exception $e) {
            Log::error("PlanComptableController::getByCategorieCodes - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }
}

