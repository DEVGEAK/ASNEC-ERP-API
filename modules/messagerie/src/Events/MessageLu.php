<?php

namespace Asnec\Messagerie\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageLu implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $messageId,
        public readonly int $expediteurId,
        public readonly int $luParId
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("user.{$this->expediteurId}")];
    }

    public function broadcastAs(): string
    {
        return 'message.lu';
    }

    public function broadcastWith(): array
    {
        return [
            'message_id' => $this->messageId,
            'lu_par_id'  => $this->luParId,
        ];
    }
}
