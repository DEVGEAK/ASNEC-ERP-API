<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StoreNoteRequest;
use Asnec\Etablissement\App\Services\NoteService;
use Exception;
use Illuminate\Http\Request;

class NoteController extends ApiResponse
{
    protected NoteService $noteService;

    public function __construct(NoteService $noteService)
    {
        $this->noteService = $noteService;
    }

    public function getByEvaluation($evaluationId): \Illuminate\Http\JsonResponse
    {
        try {
            $notes = $this->noteService->getNotesByEvaluation($evaluationId);
            return $this->sendSuccessResponse("Liste des notes de l'évaluation", $notes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreNoteRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $note = $this->noteService->upsertNote($request->validated());
            return $this->sendSuccessResponse("Note enregistrée", $note);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->noteService->deleteNote($id);
            return $this->sendSuccessResponse("Note supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

