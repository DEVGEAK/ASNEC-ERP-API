<?php

namespace Asnec\Messagerie\Events;

use Asnec\Messagerie\App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageRecu implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Message $message,
        public readonly int $destinataireId
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("user.{$this->destinataireId}")];
    }

    public function broadcastAs(): string
    {
        return 'message.recu';
    }

    public function broadcastWith(): array
    {
        $expediteur = $this->message->expediteur;
        $personne   = $expediteur?->agent?->personne;
        $nom        = $personne
            ? trim(($personne->prenom ?? '') . ' ' . ($personne->nom ?? ''))
            : ($expediteur?->username ?? '');

        return [
            'id'         => $this->message->id,
            'sujet'      => $this->message->sujet,
            'corps'      => $this->message->corps,
            'priorite'   => $this->message->priorite,
            'expediteur' => [
                'id'  => $expediteur?->id,
                'nom' => $nom,
            ],
            'created_at' => $this->message->created_at?->toIso8601String(),
        ];
    }
}
