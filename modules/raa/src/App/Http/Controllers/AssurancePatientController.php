<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreAssurancePatientRequest;
use Asnec\Raa\App\Http\Request\UpdateAssurancePatientRequest;
use Asnec\Raa\App\Services\AssurancePatientService;
use Illuminate\Http\Request;

class AssurancePatientController extends ApiResponse
{
    protected AssurancePatientService $assurancePatientService;

    public function __construct(AssurancePatientService $assurancePatientService)
    {
        $this->assurancePatientService = $assurancePatientService;
    }

    /**
     * Récupère la liste de toutes les assurances des patients
     */
    public function getAllAssurancePatients(): \Illuminate\Http\JsonResponse
    {
        try {
            $assurancePatients = $this->assurancePatientService->getAllAssurancePatients();
            return $this->sendSuccessResponse("Liste des assurances patients", $assurancePatients);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupère une assurance patient spécifique par son ID
     */
    public function getAssurancePatientById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $assurancePatient = $this->assurancePatientService->getAllAssurancePatients($id);
            if (!$assurancePatient) {
                return $this->sendErrorResponse("Assurance patient non trouvée", 404);
            }
            return $this->sendSuccessResponse("Assurance patient trouvée", $assurancePatient);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Crée une nouvelle assurance pour un patient
     */
    public function createAssurancePatient(StoreAssurancePatientRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validated();

            $assurancePatient = $this->assurancePatientService->createAssurancePatient(
                $validated['assurance'],
                $validated['patient_assurance'] ?? [],
                $validated['assurance_prestation'] ?? [],
                $validated['type_patient']
            );

            return $this->sendSuccessResponse(
                'Assurance patient créée avec succès',
                $assurancePatient,
                201
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateAssurancePatient(UpdateAssurancePatientRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validated();

            $assurancePatient = $this->assurancePatientService->updateAssurancePatient(
                $id,
                $validated['assurance'],
                $validated['patient_assurance'] ?? [],
                $validated['assurance_prestation'] ?? [],
                $validated['type_patient']
            );

            return $this->sendSuccessResponse(
                'Assurance patient mise à jour avec succès',
                $assurancePatient
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprime une assurance patient
     */
    public function deleteAssurancePatient(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->assurancePatientService->deleteAssurancePatient($id);

            return $this->sendSuccessResponse(
                'Assurance patient supprimée avec succès',
                null
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Recherche des assurances patients selon certains critères
     */
    public function searchAssurancePatients(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteres = $request->only([
                'numero_assurance',
                'date_debut',
                'date_fin',
                'type'
            ]);

            $assurancePatients = $this->assurancePatientService->searchAssurancePatients($criteres);
            return $this->sendSuccessResponse("Résultats de la recherche", $assurancePatients);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Met à jour une assurance patient existante
     */
}
