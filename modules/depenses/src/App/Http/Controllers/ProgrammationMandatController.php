<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\ProgrammationMandatRequest;
use Asnec\Depenses\App\Services\ProgrammationMandatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgrammationMandatController extends ApiResponse
{
    protected $programmationMandatService;

    public function __construct(ProgrammationMandatService $programmationMandatService)
    {
        $this->programmationMandatService = $programmationMandatService;
    }

    public function index(): JsonResponse
    {
        try {
            $programmations = $this->programmationMandatService->getAllProgrammations();
            return $this->sendSuccessResponse("Liste des programmations", $programmations);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByMandatId(int $mandatId): JsonResponse
    {
        try {
            $programmations = $this->programmationMandatService->getProgrammationsByMandatId($mandatId);
            return $this->sendSuccessResponse("Liste des programmations du mandat", $programmations);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $programmation = $this->programmationMandatService->getProgrammationById($id);
            return $this->sendSuccessResponse("Programmation récupérée avec succès", $programmation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(ProgrammationMandatRequest $request): JsonResponse
    {
        try {
            $programmation = $this->programmationMandatService->createProgrammation($request->validated());
            return $this->sendSuccessResponse("Programmation créée avec succès", $programmation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(ProgrammationMandatRequest $request, int $id): JsonResponse
    {
        try {
            $programmation = $this->programmationMandatService->updateProgrammation($request->validated(), $id);
            return $this->sendSuccessResponse("Programmation mise à jour avec succès", $programmation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->programmationMandatService->deleteProgrammation($id);
            return $this->sendSuccessResponse("Programmation supprimée avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'status' => 'required|string|in:en_attente,programme,paye,rejete,reporte'
            ]);

            $programmation = $this->programmationMandatService->updateStatus($id, $validated['status']);
            return $this->sendSuccessResponse("Statut de la programmation mis à jour avec succès", $programmation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
