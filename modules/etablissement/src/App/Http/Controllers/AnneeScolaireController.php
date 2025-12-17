<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StoreAnneeScolaireRequest;
use Asnec\Etablissement\App\Http\Request\UpdateAnneeScolaireRequest;
use Asnec\Etablissement\App\Services\AnneeScolaireService;
use Exception;
use Illuminate\Http\Request;

class AnneeScolaireController extends ApiResponse
{
    protected AnneeScolaireService $anneeScolaireService;

    public function __construct(AnneeScolaireService $anneeScolaireService)
    {
        $this->anneeScolaireService = $anneeScolaireService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $anneesScolaires = $this->anneeScolaireService->getAllAnneesScolaires();
            return $this->sendSuccessResponse("Liste des années scolaires", $anneesScolaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $anneeScolaire = $this->anneeScolaireService->getAllAnneesScolaires($id);
            return $this->sendSuccessResponse("Année scolaire trouvée", $anneeScolaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreAnneeScolaireRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $anneeScolaire = $this->anneeScolaireService->createAnneeScolaire($request->validated());
            return $this->sendSuccessResponse("Année scolaire créée", $anneeScolaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateAnneeScolaireRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $anneeScolaire = $this->anneeScolaireService->updateAnneeScolaire($request->validated(), $id);
            return $this->sendSuccessResponse("Année scolaire modifiée", $anneeScolaire);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->anneeScolaireService->deleteAnneeScolaire($id);
            return $this->sendSuccessResponse("Année scolaire supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByDepartment($departmentId): \Illuminate\Http\JsonResponse
    {
        try {
            $anneesScolaires = $this->anneeScolaireService->getAnneesScolairesByDepartment($departmentId);
            return $this->sendSuccessResponse("Années scolaires par département", $anneesScolaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $anneesScolaires = $this->anneeScolaireService->getActiveAnneesScolaires();
            return $this->sendSuccessResponse("Années scolaires actives", $anneesScolaires);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

