<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Services\MistralAIService;
use Asnec\Consultations\App\Http\Request\StoreConsultationRequest;
use Asnec\Consultations\App\Http\Request\UpdateConsultationRequest;
use Asnec\Consultations\App\Http\Request\ChatConsultationRequest;
use Asnec\Consultations\App\Http\DTOs\ConsultationChatResponseDTO;
use Asnec\Consultations\App\Models\Consultation;
use Asnec\Consultations\App\Services\ConsultationService;
use Asnec\Raa\App\Models\Patient;
use Exception;

class ConsultationController extends ApiResponse
{
    protected ConsultationService $consultationService;

    public function __construct(ConsultationService $consultationService)
    {
        $this->consultationService = $consultationService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $consultations = $this->consultationService->getAllConsultations();
            return $this->sendSuccessResponse("Liste des consultations du jour", $consultations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreConsultationRequest $request)
    {
        try {
            $data = $request->validated();
            if ($request->hasFile('files')) {
                $data['files'] = $request->file('files');
            }
            $consultation = $this->consultationService->createConsultation($data);
            return $this->sendSuccessResponse("Consultation créée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $consultation = $this->consultationService->getConsultationById($id);
            return $this->sendSuccessResponse("Consultation trouvée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateConsultationRequest $request, $id)
    {
        try {
            $data = $request->validated();
            if ($request->hasFile('files')) {
                $data['files'] = $request->file('files');
            }
            if ($request->has('delete_old_files')) {
                $data['delete_old_files'] = $request->boolean('delete_old_files');
            }
            $consultation = $this->consultationService->updateConsultation($data, $id);
            return $this->sendSuccessResponse("Consultation modifiée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $this->consultationService->deleteConsultation($id);
            return $this->sendSuccessResponse("Consultation supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // Méthodes supplémentaires pour compatibilité
    public function getAllConsultations()
    {
        return $this->index();
    }

    public function getConsultationById($id): \Illuminate\Http\JsonResponse
    {
        return $this->show($id);
    }

    public function createConsultation(StoreConsultationRequest $request)
    {
        return $this->store($request);
    }

    public function updateConsultation(UpdateConsultationRequest $request, $id)
    {
        return $this->update($request, $id);
    }

    public function deleteConsultation($id)
    {
        return $this->destroy($id);
    }

    /**
     * Chat avec l'IA sur l'historique des consultations d'un patient
     *
     * @param ChatConsultationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function chat(ChatConsultationRequest $request)
    {
        try {
            $data = $request->validated();

            // Récupérer le patient avec ses informations
            $patient = Patient::with('personne')->findOrFail($data['patient_id']);

            // Récupérer les 10 dernières consultations du patient avec toutes les relations
            $consultations = Consultation::with([
                'parametreVitaux',
                'plaintes.plainte',
                'symptomes.symptome',
                'diagnostiques.pathologie',
                'hypotheses.pathologie',
                'ordonnances.medicaments.prestation',
                'prescriptionExamens.examens.prestation',
                'prescriptionSoins.soins.prestation',
            ])
            ->where('patient_id', $data['patient_id'])
            ->orderBy('date_cons', 'desc')
            ->limit(10)
            ->get()
            ->toArray();

            if (empty($consultations)) {
                return $this->sendErrorResponse(
                    new Exception("Aucune consultation trouvée pour ce patient")
                );
            }

            // Initialiser le service Mistral AI
            $mistralService = new MistralAIService();

            // Formater le contexte médical
            $context = $mistralService->formatMedicalContext(
                $patient->toArray(),
                $consultations
            );

            // Obtenir l'historique de conversation si présent
            $conversationHistory = $data['conversation_history'] ?? [];

            // Envoyer la requête à Mistral AI
            $aiResponse = $mistralService->chat(
                $data['message'],
                $context,
                $conversationHistory
            );

            // Créer le DTO de réponse
            $responseDTO = ConsultationChatResponseDTO::fromData(
                $aiResponse,
                $patient->toArray(),
                count($consultations)
            );

            return $this->sendSuccessResponse(
                "Réponse de l'assistant IA",
                $responseDTO->toArray()
            );

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
