<?php

namespace Asnec\Budget\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budget\App\Http\Request\StorePlanComptableRequest;
use Asnec\Budget\App\Http\Request\UpdatePlanComptableRequest;
use Asnec\Budget\App\Models\PlanComptable;
use Asnec\Budget\App\Services\PlanComptableService;
use Exception;
use Illuminate\Http\Request;

class PlanComptableController extends ApiResponse
{
    protected PlanComptableService $planComptableService;

    public function __construct(PlanComptableService $planComptableService)
    {
        $this->planComptableService = $planComptableService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['niveau', 'code', 'code_plan_comptable', 'code_plan_comptable_sys', 'parent_id', 'type', 'nature', 'categorie_plan_comptable_id', 'search']);
            $planComptable = $this->planComptableService->filterPlanComptable($filters);
            return $this->sendSuccessResponse("Liste des plans comptables", $planComptable);
        } catch (Exception $e) {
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
            return $this->sendSuccessResponse("Plan comptable créé", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdatePlanComptableRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = $this->planComptableService->updatePlanComptable($request->validated(), $id);
            return $this->sendSuccessResponse("Plan comptable modifié", $planComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $planComptable = PlanComptable::findOrFail($id);
            
            $planComptable->deleted_by = auth()->user()->id;
            $planComptable->save();
            $planComptable->delete();
            
            return $this->sendSuccessResponse("Plan comptable supprimé", $planComptable);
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
}
