<?php

namespace Asnec\Tickets\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Tickets\App\Http\Requests\AssignerEquipeRequest;
use Asnec\Tickets\App\Http\Requests\AssignerTicketRequest;
use Asnec\Tickets\App\Http\Requests\ChangerStatutRequest;
use Asnec\Tickets\App\Http\Requests\StoreTicketRequest;
use Asnec\Tickets\App\Http\Requests\UpdateTicketRequest;
use Asnec\Tickets\App\Http\Resources\TicketDetailResource;
use Asnec\Tickets\App\Http\Resources\TicketResource;
use Asnec\Tickets\App\Interfaces\ITicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(protected ITicketService $ticketService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $filtres = $request->only(['statut', 'priorite', 'categorie_id', 'assigne_a', 'tiers_id', 'projet_id', 'search', 'per_page', 'page']);
            $paginator = $this->ticketService->lister($filtres);

            return $this->sendSuccessResponse('Liste des tickets.', [
                'data'          => TicketResource::collection($paginator->items()),
                'current_page'  => $paginator->currentPage(),
                'last_page'     => $paginator->lastPage(),
                'per_page'      => $paginator->perPage(),
                'total'         => $paginator->total(),
                'next_page_url' => $paginator->nextPageUrl(),
            ]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $ticket = $this->ticketService->getDetail($id);

            if (!$ticket) {
                return $this->sendErrorResponse('Ticket introuvable.', [], 404);
            }

            return $this->sendSuccessResponse('Détails du ticket.', new TicketDetailResource($ticket));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        try {
            $ticket = $this->ticketService->creer($request->validated(), $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Ticket créé.', new TicketResource($ticket), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateTicketRequest $request, int $id): JsonResponse
    {
        try {
            $ticket = $this->ticketService->modifier($id, $request->validated(), $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Ticket mis à jour.', new TicketDetailResource($ticket));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->ticketService->supprimer($id);

            return $this->sendSuccessResponse('Ticket supprimé.');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function changerStatut(ChangerStatutRequest $request, int $id): JsonResponse
    {
        try {
            $ticket = $this->ticketService->changerStatut($id, $request->statut, $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Statut mis à jour.', new TicketResource($ticket));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function assigner(AssignerTicketRequest $request, int $id): JsonResponse
    {
        try {
            $ticket = $this->ticketService->assigner($id, $request->agent_id, $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Ticket assigné.', new TicketResource($ticket));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function assignerEquipe(AssignerEquipeRequest $request, int $id): JsonResponse
    {
        try {
            $ticket = $this->ticketService->assignerEquipe($id, $request->equipe_id, $this->getAuthenticatedUserId());

            return $this->sendSuccessResponse('Équipe assignée.', new TicketDetailResource($ticket));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function dashboard(): JsonResponse
    {
        try {
            return $this->sendSuccessResponse('Dashboard tickets.', $this->ticketService->dashboard());
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function analytics(Request $request): JsonResponse
    {
        $request->validate([
            'date_debut' => 'required|date',
            'date_fin'   => 'required|date|after_or_equal:date_debut',
        ]);

        try {
            $data = $this->ticketService->analytics($request->date_debut, $request->date_fin);
            return $this->sendSuccessResponse('Analytics tickets.', $data);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
