<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\TypeActiviteTiers;

class TypeActiviteTiersObserver extends BaseModelObserver
{
    public function created(TypeActiviteTiers $model): void
    {
        $this->broadcastMutation('type-activite-tiers');
    }

    public function updated(TypeActiviteTiers $model): void
    {
        $this->broadcastMutation('type-activite-tiers');
    }

    public function deleted(TypeActiviteTiers $model): void
    {
        $this->broadcastMutation('type-activite-tiers');
    }
}
