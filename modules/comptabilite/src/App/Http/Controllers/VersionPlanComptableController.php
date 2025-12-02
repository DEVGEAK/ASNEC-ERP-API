<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Http\Requests\StoreVersionPlanComptableRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateVersionPlanComptableRequest;
use Asnec\Comptabilite\App\Interfaces\IVersionPlanComptableService;
use Asnec\Comptabilite\App\Models\VersionPlanComptable;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VersionPlanComptableController extends ApiResponse
{
    use AuthUserTrait;

    protected IVersionPlanComptableService $versionPlanComptableService;

    public function __construct(IVersionPlanComptableService $versionPlanComptableService)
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
            Log::error("VersionPlanComptableController::index - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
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
            return $this->sendSuccessResponse("Version plan comptable créée", $versionPlanComptable, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateVersionPlanComptableRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = $this->versionPlanComptableService->updateVersionPlanComptable($request->validated(), $id);
            return $this->sendSuccessResponse("Version plan comptable modifiée", $versionPlanComptable, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionPlanComptable = VersionPlanComptable::findOrFail($id);
            
            $versionPlanComptable->deleted_by = $this->getAuthenticatedUserId();
            $versionPlanComptable->save();
            $versionPlanComptable->delete();
            
            return $this->sendSuccessResponse("Version plan comptable supprimée", null);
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

