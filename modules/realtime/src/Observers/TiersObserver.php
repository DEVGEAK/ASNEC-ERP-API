<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\Tiers;

class TiersObserver extends BaseModelObserver
{
    public function created(Tiers $tiers): void
    {
        $this->broadcastMutation('tiers');
    }

    public function updated(Tiers $tiers): void
    {
        $this->broadcastMutation('tiers');
    }

    public function deleted(Tiers $tiers): void
    {
        $this->broadcastMutation('tiers');
    }
}
