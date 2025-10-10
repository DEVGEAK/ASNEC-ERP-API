<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreAssistantConsultationRequest;
use Asnec\Referentiels\App\Http\Request\UpdateAssistantConsultationRequest;
use Asnec\Referentiels\App\Services\AssistantConsultationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantConsultationController extends ApiResponse
{
    protected AssistantConsultationService $assistantConsultationService;

    public function __construct(AssistantConsultationService $assistantConsultationService)
    {
        $this->assistantConsultationService = $assistantConsultationService;
    }

    /**
     * Get all assistant consultations
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $assistants = $this->assistantConsultationService->getAllAssistantConsultations();
            return $this->sendSuccessResponse("Liste des assistants de consultation récupérée avec succès", $assistants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Get a specific assistant consultation by ID
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $assistant = $this->assistantConsultationService->getAllAssistantConsultations($id);
            return $this->sendSuccessResponse("Assistant de consultation récupéré avec succès", $assistant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Create a new assistant consultation
     * @param StoreAssistantConsultationRequest $request
     * @return JsonResponse
     */
    public function store(StoreAssistantConsultationRequest $request): JsonResponse
    {
        try {
            $assistant = $this->assistantConsultationService->createAssistantConsultation($request->validated());
            return $this->sendSuccessResponse("Assistant de consultation créé avec succès", $assistant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Update an existing assistant consultation
     * @param UpdateAssistantConsultationRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateAssistantConsultationRequest $request, int $id): JsonResponse
    {
        try {
            $assistant = $this->assistantConsultationService->updateAssistantConsultation($request->validated(), $id);
            return $this->sendSuccessResponse("Assistant de consultation mis à jour avec succès", $assistant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Delete an assistant consultation
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->assistantConsultationService->deleteAssistantConsultation($id);
            return $this->sendSuccessResponse("Assistant de consultation supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Toggle the actif status of an assistant consultation
     * @param int $id
     * @return JsonResponse
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $assistant = $this->assistantConsultationService->toggleActif($id);
            return $this->sendSuccessResponse("Statut de l'assistant de consultation modifié avec succès", $assistant);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Get only active assistant consultations
     * @return JsonResponse
     */
    public function getActive(): JsonResponse
    {
        try {
            $assistants = $this->assistantConsultationService->getActiveAssistantConsultations();
            return $this->sendSuccessResponse("Liste des assistants de consultation actifs récupérée avec succès", $assistants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Search assistant consultations
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $search = $request->input('q', '');
            $assistants = $this->assistantConsultationService->searchAssistantConsultations($search);
            return $this->sendSuccessResponse("Résultats de recherche récupérés avec succès", $assistants);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
