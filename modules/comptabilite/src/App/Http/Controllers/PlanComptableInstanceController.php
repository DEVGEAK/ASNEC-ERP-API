<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Http\Requests\StorePlanComptableInstanceRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdatePlanComptableInstanceRequest;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableInstanceService;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PlanComptableInstanceController extends ApiResponse
{
    use AuthUserTrait;

    protected IPlanComptableInstanceService $planComptableInstanceService;

    public function __construct(IPlanComptableInstanceService $planComptableInstanceService)
    {
        $this->planComptableInstanceService = $planComptableInstanceService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['modele_plan_comptable_id', 'niveau', 'code', 'code_plan_comptable', 'code_plan_comptable_sys', 'parent_id', 'type', 'nature', 'categorie_plan_comptable_id', 'version_plan_comptable_id', 'search']);
            $planComptable = $this->planComptableInstanceService->filterPlanComptableInstance($filters);
            return $this->sendSuccessResponse("Liste des plans comptables", $planComptable);
        } catch (Exception $e) {
            Log::error("PlanComptableInstanceController::index - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getAllPlanComptableInstance($id);
            return $this->sendSuccessResponse("Plan comptable trouvé", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StorePlanComptableInstanceRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->createPlanComptableInstance($request->validated());
            return $this->sendSuccessResponse("Plan comptable créé", $planComptable, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdatePlanComptableInstanceRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->updatePlanComptableInstance($request->validated(), $id);
            return $this->sendSuccessResponse("Plan comptable modifié", $planComptable, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = PlanComptableInstance::findOrFail($id);
            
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
            $planComptable = $this->planComptableInstanceService->getPlanComptableInstanceByNiveau($niveau);
            return $this->sendSuccessResponse("Plans comptables par niveau", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCode($code): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getPlanComptableInstanceByCode($code);
            return $this->sendSuccessResponse("Plan comptable par code", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCodePlanComptable($codePlanComptable): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getPlanComptableInstanceByCodePlanComptable($codePlanComptable);
            return $this->sendSuccessResponse("Plan comptable par code plan comptable", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCodePlanComptableSys($codePlanComptableSys): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getPlanComptableInstanceByCodePlanComptableSys($codePlanComptableSys);
            return $this->sendSuccessResponse("Plan comptable par code plan comptable système", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByModele($modeleId): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getPlanComptableInstanceByModele($modeleId);
            return $this->sendSuccessResponse("Plans comptables par modèle", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getParents(): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getParents();
            return $this->sendSuccessResponse("Plans comptables parents", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getChildren(): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableInstanceService->getChildren();
            return $this->sendSuccessResponse("Plans comptables enfants", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

