<?php

namespace Asnec\Messagerie\Events;

use Asnec\Messagerie\App\Models\MessageReponse;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageReponseRecue implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param int[] $participantIds  IDs de l'expéditeur + tous les destinataires du fil
     */
    public function __construct(
        public readonly MessageReponse $reponse,
        public readonly array $participantIds
    ) {}

    public function broadcastOn(): array
    {
        return array_values(array_map(
            fn ($id) => new PrivateChannel("user.{$id}"),
            array_unique($this->participantIds)
        ));
    }

    public function broadcastAs(): string
    {
        return 'reponse.recue';
    }

    public function broadcastWith(): array
    {
        $expediteur = $this->reponse->expediteur;
        $personne   = $expediteur?->agent?->personne;
        $nom        = $personne
            ? trim(($personne->prenom ?? '') . ' ' . ($personne->nom ?? ''))
            : ($expediteur?->username ?? '');

        return [
            'id'         => $this->reponse->id,
            'message_id' => $this->reponse->message_id,
            'corps'      => $this->reponse->corps,
            'expediteur' => [
                'id'  => $expediteur?->id,
                'nom' => $nom,
            ],
            'created_at' => $this->reponse->created_at?->toIso8601String(),
        ];
    }
}
