<?php

namespace Asnec\Realtime\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ModelMutated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $model,
        public readonly int $entrepriseId,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("entreprise.{$this->entrepriseId}")];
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
