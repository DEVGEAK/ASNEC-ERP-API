<?php

namespace Asnec\Tickets\App\Interfaces;

interface ITicketCommentaireService
{
    public function ajouter(int $ticketId, array $data, int $userId): \Asnec\Tickets\App\Models\TicketCommentaire;
    public function supprimer(int $commentaireId, int $userId): void;
}
