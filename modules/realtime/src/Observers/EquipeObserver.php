<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\Equipe;

class EquipeObserver extends BaseModelObserver
{
    public function created(Equipe $equipe): void
    {
        $this->broadcastMutation('equipe');
    }

    public function updated(Equipe $equipe): void
    {
        $this->broadcastMutation('equipe');
    }

    public function deleted(Equipe $equipe): void
    {
        $this->broadcastMutation('equipe');
    }
}
