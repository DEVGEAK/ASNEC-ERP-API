<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StoreMatiereRequest;
use Asnec\Etablissement\App\Http\Request\UpdateMatiereRequest;
use Asnec\Etablissement\App\Services\MatiereService;
use Exception;
use Illuminate\Http\Request;

class MatiereController extends ApiResponse
{
    protected MatiereService $matiereService;

    public function __construct(MatiereService $matiereService)
    {
        $this->matiereService = $matiereService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $matieres = $this->matiereService->getAllMatieres();
            return $this->sendSuccessResponse("Liste des matières", $matieres);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $matiere = $this->matiereService->getAllMatieres($id);
            return $this->sendSuccessResponse("Matière trouvée", $matiere);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreMatiereRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $matiere = $this->matiereService->createMatiere($request->validated());
            return $this->sendSuccessResponse("Matière créée", $matiere);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateMatiereRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $matiere = $this->matiereService->updateMatiere($request->validated(), $id);
            return $this->sendSuccessResponse("Matière modifiée", $matiere);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->matiereService->deleteMatiere($id);
            return $this->sendSuccessResponse("Matière supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

