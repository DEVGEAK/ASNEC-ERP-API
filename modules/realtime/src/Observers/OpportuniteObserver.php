<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\Opportunite;

class OpportuniteObserver extends BaseModelObserver
{
    public function created(Opportunite $opportunite): void
    {
        $this->broadcastMutation('opportunite');
    }

    public function updated(Opportunite $opportunite): void
    {
        $this->broadcastMutation('opportunite');
    }

    public function deleted(Opportunite $opportunite): void
    {
        $this->broadcastMutation('opportunite');
    }
}
