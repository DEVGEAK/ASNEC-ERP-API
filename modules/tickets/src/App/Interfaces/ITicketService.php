<?php

namespace Asnec\Tickets\App\Interfaces;

interface ITicketService
{
    public function lister(array $filtres): \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    public function getDetail(int $id): ?\Asnec\Tickets\App\Models\Ticket;
    public function creer(array $data, int $userId): \Asnec\Tickets\App\Models\Ticket;
    public function modifier(int $id, array $data, int $userId): \Asnec\Tickets\App\Models\Ticket;
    public function changerStatut(int $id, string $statut, int $userId): \Asnec\Tickets\App\Models\Ticket;
    public function assigner(int $id, ?int $agentId, int $userId): \Asnec\Tickets\App\Models\Ticket;
    public function assignerEquipe(int $id, ?int $equipeId, int $userId): \Asnec\Tickets\App\Models\Ticket;
    public function supprimer(int $id): void;
    public function dashboard(): array;
    public function analytics(string $dateDebut, string $dateFin): array;
}
