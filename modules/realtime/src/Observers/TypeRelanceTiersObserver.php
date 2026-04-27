<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\TypeRelanceTiers;

class TypeRelanceTiersObserver extends BaseModelObserver
{
    public function created(TypeRelanceTiers $model): void
    {
        $this->broadcastMutation('type-relance-tiers');
    }

    public function updated(TypeRelanceTiers $model): void
    {
        $this->broadcastMutation('type-relance-tiers');
    }

    public function deleted(TypeRelanceTiers $model): void
    {
        $this->broadcastMutation('type-relance-tiers');
    }
}
