<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\NoteService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class NoteController extends ApiResponse
{
    use AuthUserTrait;

    protected $noteService;

    public function __construct(NoteService $noteService)
    {
        $this->noteService = $noteService;
    }

    public function getAllNotes(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("NoteController::getAllNotes - Début");
            $notes = $this->noteService->getAllNotes();
            Log::info("NoteController::getAllNotes - Succès", ['count' => $notes->count()]);
            return $this->sendSuccessResponse("Liste des notes", $notes);
        } catch (Exception $e) {
            Log::error("NoteController::getAllNotes - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getNote($id): \Illuminate\Http\JsonResponse
    {
        try {
            $note = $this->noteService->getNote($id);
            return $this->sendSuccessResponse("Note trouvée", $note);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getNotesByTiers($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $notes = $this->noteService->getNotesByTiers($tiersId);
            return $this->sendSuccessResponse("Notes du tiers", $notes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getNotesByOpportunite($opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            $notes = $this->noteService->getNotesByOpportunite($opportuniteId);
            return $this->sendSuccessResponse("Notes de l'opportunité", $notes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getNotesByLead($leadId): \Illuminate\Http\JsonResponse
    {
        try {
            $notes = $this->noteService->getNotesByLead($leadId);
            return $this->sendSuccessResponse("Notes du lead", $notes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createNote(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'titre' => 'required|string|max:255',
                'contenu' => 'required|string',
                'tiers_id' => 'nullable|exists:tiers,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'lead_id' => 'nullable|exists:leads,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $note = $this->noteService->createNote($request->all());

            return $this->sendSuccessResponse("Note créée avec succès", $note, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateNote($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'titre' => 'required|string|max:255',
                'contenu' => 'required|string',
                'tiers_id' => 'nullable|exists:tiers,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'lead_id' => 'nullable|exists:leads,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $note = $this->noteService->updateNote($request->all(), $id);

            return $this->sendSuccessResponse("Note mise à jour avec succès", $note, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteNote($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->noteService->deleteNote($id);
            return $this->sendSuccessResponse("Note supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

