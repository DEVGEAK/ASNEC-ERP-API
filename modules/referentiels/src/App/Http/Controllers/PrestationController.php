<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StorePrestationRequest;
use Asnec\Referentiels\App\Http\Request\UpdatePrestationRequest;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Services\PrestationService;
use App\Models\TypePrestationComptable;
use Exception;

class PrestationController extends ApiResponse
{
    protected PrestationService $prestationService;
    public function __construct(PrestationService $prestationService)
    {
        $this->prestationService = $prestationService;
    }
    public function getAllPrestations(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $prestations = $this->prestationService->getAllPrestations();
            return $this->sendSuccessResponse("Liste des prestations", $prestations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllPrestationsWithArticlesAndServices(): \Illuminate\Http\JsonResponse
    {
        try {
            $prestations = $this->prestationService->getAllPrestationsWithArticlesAndServices();
            return $this->sendSuccessResponse("Liste des prestations avec articles et services", $prestations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllPrestationTypeMedicament(){
        try {
            $prestations = $this->prestationService->getAllPrestationMedicaments();
            return $this->sendSuccessResponse("Liste des prestations de type médicament", $prestations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllPrestationTypeSoin(){
        try {
            $prestations = $this->prestationService->getAllPrestationSoins();
            return $this->sendSuccessResponse("Liste des prestations de type soins", $prestations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function getPrestationByTypePresation(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestation = $this->prestationService->getPrestationByTypePresation($id);
            return $this->sendSuccessResponse("Prestation", $prestation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function getPrestationById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestation = $this->prestationService->getAllPrestations($id);
            return $this->sendSuccessResponse("Prestation", $prestation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function createPrestation(StorePrestationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $prestation = $this->prestationService->createPrestation($request->validated());
            return $this->sendSuccessResponse("Prestation créée", $prestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function updatePrestation(UpdatePrestationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestation = $this->prestationService->updatePrestation($request->validated(), $id);
            return $this->sendSuccessResponse("Prestation modifiée", $prestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function deletePrestation(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestation = $this->prestationService->deletePrestation($id);
            return $this->sendSuccessResponse("Prestation supprimée", $prestation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Get all types prestations comptables for dropdowns
     */
    public function getTypesPrestationsComptables(): \Illuminate\Http\JsonResponse
    {
        try {
            $types = TypePrestationComptable::orderBy('name')->get();
            return $this->sendSuccessResponse("Liste des types de prestations comptables", $types);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
