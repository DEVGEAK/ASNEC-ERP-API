<?php

namespace Asnec\Tickets\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Tickets\App\Interfaces\IDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketDocumentController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(protected IDocumentService $documentService) {}

    public function store(Request $request, int $ticketId): JsonResponse
    {
        $request->validate(['fichier' => 'required|file|max:20480']);

        try {
            $document = $this->documentService->uploadPourTicket(
                $ticketId,
                $request->file('fichier'),
                $this->getAuthenticatedUserId()
            );

            return $this->sendSuccessResponse('Document uploadé.', [
                'id'           => $document->id,
                'titre'        => $document->titre,
                'nom_original' => $document->nom_original,
                'mime_type'    => $document->mime_type,
                'taille'       => $document->taille,
                'created_at'   => $document->created_at->toISOString(),
            ], 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $ticketId, int $documentId): JsonResponse
    {
        try {
            $this->documentService->supprimer($documentId, $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Document supprimé.');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
