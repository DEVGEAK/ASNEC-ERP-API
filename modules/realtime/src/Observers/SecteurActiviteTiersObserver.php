<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\SecteurActiviteTiers;

class SecteurActiviteTiersObserver extends BaseModelObserver
{
    public function created(SecteurActiviteTiers $model): void
    {
        $this->broadcastMutation('secteur-activite-tiers');
    }

    public function updated(SecteurActiviteTiers $model): void
    {
        $this->broadcastMutation('secteur-activite-tiers');
    }

    public function deleted(SecteurActiviteTiers $model): void
    {
        $this->broadcastMutation('secteur-activite-tiers');
    }
}
