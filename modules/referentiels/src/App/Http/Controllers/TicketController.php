<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreTicketRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTicketRequest;
use Asnec\Referentiels\App\Services\TicketService;
use Exception;
use Illuminate\Http\Request;

class TicketController extends ApiResponse
{
    protected TicketService $ticketService;

    public function __construct(TicketService $ticketService)
    {
        $this->ticketService = $ticketService;
    }

    public function getAllTickets(): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getAllTickets();
            return $this->sendSuccessResponse("Liste des tickets", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getTicketById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $ticket = $this->ticketService->getTicketById($id);
            return $this->sendSuccessResponse("Ticket trouvé", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTicket(StoreTicketRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            \Log::info('🎫 [TicketController] Début création ticket');
            \Log::info('📥 [TicketController] Données reçues:', $request->all());
            \Log::info('✅ [TicketController] Données validées:', $request->validated());

            $ticket = $this->ticketService->createTicket($request->validated());

            \Log::info('✅ [TicketController] Ticket créé avec succès:', ['id' => $ticket->id, 'numero' => $ticket->numero_ticket]);

            return $this->sendSuccessResponse("Ticket créé avec succès", $ticket);
        } catch (Exception $e) {
            \Log::error('❌ [TicketController] Erreur création ticket:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->sendErrorResponse($e);
        }
    }

    public function updateTicket(UpdateTicketRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $ticket = $this->ticketService->updateTicket($request->validated(), $id);
            return $this->sendSuccessResponse("Ticket modifié", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTicket($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->ticketService->deleteTicket($id);
            return $this->sendSuccessResponse("Ticket supprimé", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Filtrer les tickets selon plusieurs critères
     */
    public function filterTickets(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'statut', 'priorite', 'type_ticket_id', 'department_id',
                'tiers_id', 'assigned_to', 'created_by',
                'date_emission_debut', 'date_emission_fin', 'search'
            ]);

            $tickets = $this->ticketService->filterTickets($filters);
            return $this->sendSuccessResponse("Liste des tickets filtrés", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tickets par statut
     */
    public function getTicketsByStatut(string $statut): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getTicketsByStatut($statut);
            return $this->sendSuccessResponse("Tickets avec statut: {$statut}", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tickets par priorité
     */
    public function getTicketsByPriorite(string $priorite): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getTicketsByPriorite($priorite);
            return $this->sendSuccessResponse("Tickets avec priorité: {$priorite}", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tickets par département
     */
    public function getTicketsByDepartment(int $departmentId): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getTicketsByDepartment($departmentId);
            return $this->sendSuccessResponse("Tickets du département", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tickets par tiers
     */
    public function getTicketsByTiers(int $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getTicketsByTiers($tiersId);
            return $this->sendSuccessResponse("Tickets du tiers", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tickets assignés à un utilisateur
     */
    public function getTicketsAssignedTo(int $userId): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getTicketsAssignedTo($userId);
            return $this->sendSuccessResponse("Tickets assignés à l'utilisateur", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les tickets créés par un utilisateur
     */
    public function getTicketsCreatedBy(int $userId): \Illuminate\Http\JsonResponse
    {
        try {
            $tickets = $this->ticketService->getTicketsCreatedBy($userId);
            return $this->sendSuccessResponse("Tickets créés par l'utilisateur", $tickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // ================= ACTIONS DE WORKFLOW =================

    /**
     * Assigner un ticket à un utilisateur
     */
    public function assignerTicket(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'assigned_to' => 'required|integer'
            ]);

            $ticket = $this->ticketService->assignerTicket($id, $request->assigned_to);
            return $this->sendSuccessResponse("Ticket assigné", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Prendre en charge un ticket
     */
    public function prendreEnCharge(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $ticket = $this->ticketService->prendreEnCharge($id);
            return $this->sendSuccessResponse("Ticket pris en charge", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Résoudre un ticket
     */
    public function resoudreTicket(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $commentaire = $request->input('commentaire');
            $ticket = $this->ticketService->resoudreTicket($id, $commentaire);
            return $this->sendSuccessResponse("Ticket résolu", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Fermer un ticket
     */
    public function fermerTicket(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $commentaire = $request->input('commentaire');
            $ticket = $this->ticketService->fermerTicket($id, $commentaire);
            return $this->sendSuccessResponse("Ticket fermé", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Annuler un ticket
     */
    public function annulerTicket(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $motif = $request->input('motif');
            $ticket = $this->ticketService->annulerTicket($id, $motif);
            return $this->sendSuccessResponse("Ticket annulé", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rouvrir un ticket
     */
    public function rouvrirTicket(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $ticket = $this->ticketService->rouvrirTicket($id);
            return $this->sendSuccessResponse("Ticket rouvert", $ticket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // ================= MÉTHODES UTILITAIRES =================

    /**
     * Récupérer les options pour les formulaires
     */
    public function getOptions(): \Illuminate\Http\JsonResponse
    {
        try {
            $options = [
                'priorites' => \Asnec\Referentiels\App\Models\Ticket::getPriorites(),
                'statuts' => \Asnec\Referentiels\App\Models\Ticket::getStatuts(),
            ];

            return $this->sendSuccessResponse("Options pour les tickets", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}