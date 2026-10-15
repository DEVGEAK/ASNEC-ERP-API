<?php

namespace Asnec\Realtime\Observers;

use Asnec\Tickets\App\Models\Ticket;

class TicketObserver extends BaseModelObserver
{
    public function created(Ticket $ticket): void
    {
        $this->broadcastMutation('ticket');
    }

    public function updated(Ticket $ticket): void
    {
        $this->broadcastMutation('ticket');
    }

    public function deleted(Ticket $ticket): void
    {
        $this->broadcastMutation('ticket');
    }
}
