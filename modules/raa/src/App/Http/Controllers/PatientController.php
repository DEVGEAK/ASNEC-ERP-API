<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Requests\StorePersonneRequest;
use Asnec\Raa\App\Http\Request\StorePatientRequest;
use Asnec\Raa\App\Http\Request\StorePatientUrgenceRequest;
use Asnec\Raa\App\Services\PatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PatientController extends ApiResponse
{
    protected PatientService $patientService;

    public function __construct(PatientService $patientService)
    {
        $this->patientService = $patientService;
    }
    public function getAllPatients(): \Illuminate\Http\JsonResponse
    {
        try {
            $patients = $this->patientService->getAllPatients();
            return $this->sendSuccessResponse("Liste des patients", $patients);
        }catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function showToDaysPatients(): JsonResponse
    {
        try {
            $patients = $this->patientService->showToDaysPatients();
            return $this->sendSuccessResponse("Liste des patients enrôlés du jours", $patients);
        }catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function searchPatients(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $critere = $request->only([
                'nom', 'prenom', 'nip',
                'telephone',
                'numero_piece_identite',
                'date_naissance', 'sexe',
                'date_debut', 'date_fin'
            ]);
            $patients = $this->patientService->searchPatients($critere);
            return $this->sendSuccessResponse("Résultats de la recherche", $patients);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function getPatientById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $patient = $this->patientService->getAllPatients($id);
            if (!$patient) {
                return $this->sendSuccessResponse("Patient non trouvé", null, 404);
            }
            return $this->sendSuccessResponse("Patient trouvé", $patient);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    /*
     * array $personneData,
        array $patientData,
        array $assuranceData,
        array $assurancePrestationData,
        array $typePatientData,
        array $patientAssuranceData,
     * */
    public function createPatient(
        StorePersonneRequest $personneRequest,
        StorePatientRequest $patientRequest,
    ): JsonResponse {
        try {
            // Récupérer le statut d'assuré
            $isAssure = $patientRequest->isAssure();
            $validated = $patientRequest->validated();

            // Log pour déboguer
            Log::channel('asnec-health')->info('Valeur de isAssure dans le contrôleur: ' . ($isAssure ? 'true' : 'false'));

            $patient = $this->patientService->createPatient(
                $personneRequest->validated(),
                $patientRequest->validatedPatientData(),
                $validated['assurance'] ?? [],
                $validated['assurance_prestation'] ?? [],
                $validated['type_patient'] ?? [],
                $validated['patient_assurance'] ?? [],
                $isAssure
            );

            return $this->sendSuccessResponse(
                'Patient créé avec succès',
                $patient,
                201
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function updatePatient(StorePersonneRequest $personneRequest, StorePatientRequest $patientRequest, $id): JsonResponse
    {
        try {
            // Récupérer le statut d'assuré
            $isAssure = $patientRequest->isAssure();
            $validated = $patientRequest->validated();

            $patient = $this->patientService->updatePatient(
                $id,
                $personneRequest->validated(),
                $patientRequest->validatedPatientDataForUpdate(),
                $validated['assurance'] ?? [],
                $validated['assurance_prestation'] ?? [],
                $validated['type_patient'] ?? [],
                $validated['patient_assurance'] ?? [],
                $isAssure
            );

            return $this->sendSuccessResponse(
                'Patient modifié avec succès',
                $patient
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function createPatientUrgence(StorePatientUrgenceRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $patient = $this->patientService->createPatientUrgence($validated);
            return $this->sendSuccessResponse('Patient urgence créé avec succès', $patient, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
