<?php

namespace Asnec\Budget\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budget\App\Http\Request\StoreVersionPlanComptableRequest;
use Asnec\Budget\App\Http\Request\UpdateVersionPlanComptableRequest;
use Asnec\Budget\App\Models\VersionPlanComptable;
use Asnec\Budget\App\Services\VersionPlanComptableService;
use Exception;
use Illuminate\Http\Request;

class VersionPlanComptableController extends ApiResponse
{
    protected VersionPlanComptableService $versionPlanComptableService;

    public function __construct(VersionPlanComptableService $versionPlanComptableService)
    {
        $this->versionPlanComptableService = $versionPlanComptableService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'code_version_plan_comptable', 'code_version_plan_comptable_sys', 'search']);
            $versionPlanComptable = $this->versionPlanComptableService->filterVersionPlanComptable($filters);
            return $this->sendSuccessResponse("Liste des versions de plans comptables", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->getAllVersionPlanComptable($id);
            return $this->sendSuccessResponse("Version plan comptable trouvée", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreVersionPlanComptableRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->createVersionPlanComptable($request->validated());
            return $this->sendSuccessResponse("Version plan comptable créée", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateVersionPlanComptableRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->updateVersionPlanComptable($request->validated(), $id);
            return $this->sendSuccessResponse("Version plan comptable modifiée", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = VersionPlanComptable::findOrFail($id);
            $versionPlanComptable->delete();
            return $this->sendSuccessResponse("Version plan comptable supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByName($name): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->getVersionPlanComptableByName($name);
            return $this->sendSuccessResponse("Versions plan comptable trouvées", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCodeVersion($code): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->getVersionPlanComptableByCodeVersion($code);
            return $this->sendSuccessResponse("Versions plan comptable trouvées", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCodeVersionSys($code): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->getVersionPlanComptableByCodeVersionSys($code);
            return $this->sendSuccessResponse("Versions plan comptable trouvées", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->all();
            $versionPlanComptable = $this->versionPlanComptableService->filterVersionPlanComptable($filters);
            return $this->sendSuccessResponse("Résultats de recherche", $versionPlanComptable);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}