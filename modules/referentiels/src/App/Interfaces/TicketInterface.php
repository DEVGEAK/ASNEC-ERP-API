<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TicketInterface
{
    public function getAllTickets();
    public function getTicketById(int $id);
    public function createTicket(array $data);
    public function updateTicket(array $data, int $id);
    public function deleteTicket(int $id): bool;

    // Méthodes spécialisées suivant le pattern CommandeService
    public function filterTickets(array $filters = []);
    public function getTicketsByStatut(string $statut);
    public function getTicketsByPriorite(string $priorite);
    public function getTicketsByDepartment(int $departmentId);
    public function getTicketsByTiers(int $tiersId);
    public function getTicketsAssignedTo(int $userId);
    public function getTicketsCreatedBy(int $userId);

    // Actions sur les tickets (workflow)
    public function assignerTicket(int $id, int $userId): mixed;
    public function prendreEnCharge(int $id): mixed;
    public function resoudreTicket(int $id, string $commentaire = null): mixed;
    public function fermerTicket(int $id, string $commentaire = null): mixed;
    public function annulerTicket(int $id, string $motif = null): mixed;
    public function rouvrirTicket(int $id): mixed;
}