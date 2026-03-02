<?php

namespace Asnec\Messagerie\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UtilisateurFrappe implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $messageId,
        public readonly int $userId,
        public readonly string $nom
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("thread.{$this->messageId}")];
    }

    public function broadcastAs(): string
    {
        return 'utilisateur.frappe';
    }

    public function broadcastWith(): array
    {
        return [
            'message_id' => $this->messageId,
            'user_id'    => $this->userId,
            'nom'        => $this->nom,
        ];
    }
}
