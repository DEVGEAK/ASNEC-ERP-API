<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Événement broadcasté sur le canal privé « admin » (master DB).
 *
 * Utilisé pour notifier le panneau super-admin de toute mutation
 * d'un modèle de gouvernance (Tenant, etc.) en temps réel via Reverb.
 */
class AdminModelMutated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $model,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin')];
    }

    public function broadcastAs(): string
    {
        return 'model.mutated';
    }

    public function broadcastWith(): array
    {
        return ['model' => $this->model];
    }
}
