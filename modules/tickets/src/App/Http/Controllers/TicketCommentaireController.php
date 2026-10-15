<?php

namespace Asnec\Tickets\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Tickets\App\Http\Requests\StoreCommentaireRequest;
use Asnec\Tickets\App\Interfaces\ITicketCommentaireService;
use Illuminate\Http\JsonResponse;

class TicketCommentaireController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(protected ITicketCommentaireService $commentaireService) {}

    public function store(StoreCommentaireRequest $request, int $ticketId): JsonResponse
    {
        try {
            $commentaire = $this->commentaireService->ajouter($ticketId, $request->validated(), $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Commentaire ajouté.', [
                'id'        => $commentaire->id,
                'contenu'   => $commentaire->contenu,
                'type'      => $commentaire->type,
                'parent_id' => $commentaire->parent_id,
                'auteur'    => ['id' => $commentaire->auteur->id, 'name' => $commentaire->auteur->name],
                'created_at'=> $commentaire->created_at->toISOString(),
            ], 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $ticketId, int $commentaireId): JsonResponse
    {
        try {
            $this->commentaireService->supprimer($commentaireId, $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Commentaire supprimé.');
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }
}
