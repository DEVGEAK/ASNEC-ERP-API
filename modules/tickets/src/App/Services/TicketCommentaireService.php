<?php

namespace Asnec\Tickets\App\Services;

use Asnec\Tickets\App\Interfaces\ITicketCommentaireService;
use Asnec\Tickets\App\Models\Ticket;
use Asnec\Tickets\App\Models\TicketCommentaire;

class TicketCommentaireService implements ITicketCommentaireService
{
    public function ajouter(int $ticketId, array $data, int $userId): TicketCommentaire
    {
        Ticket::findOrFail($ticketId);

        $commentaire = TicketCommentaire::create([
            'ticket_id' => $ticketId,
            'auteur_id' => $userId,
            'parent_id' => $data['parent_id'] ?? null,
            'contenu'   => $data['contenu'],
            'type'      => $data['type'] ?? 'public',
        ]);

        return $commentaire->load('auteur:id,name');
    }

    public function supprimer(int $commentaireId, int $userId): void
    {
        $commentaire = TicketCommentaire::findOrFail($commentaireId);

        if ($commentaire->auteur_id !== $userId) {
            throw new \Exception('Vous ne pouvez supprimer que vos propres commentaires.');
        }

        $commentaire->delete();
    }
}
