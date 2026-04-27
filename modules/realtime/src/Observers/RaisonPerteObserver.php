<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\RaisonPerte;

class RaisonPerteObserver extends BaseModelObserver
{
    public function created(RaisonPerte $model): void
    {
        $this->broadcastMutation('raison-perte');
    }

    public function updated(RaisonPerte $model): void
    {
        $this->broadcastMutation('raison-perte');
    }

    public function deleted(RaisonPerte $model): void
    {
        $this->broadcastMutation('raison-perte');
    }
}
