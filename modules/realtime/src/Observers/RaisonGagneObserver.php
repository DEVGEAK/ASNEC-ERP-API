<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\RaisonGagne;

class RaisonGagneObserver extends BaseModelObserver
{
    public function created(RaisonGagne $model): void
    {
        $this->broadcastMutation('raison-gagne');
    }

    public function updated(RaisonGagne $model): void
    {
        $this->broadcastMutation('raison-gagne');
    }

    public function deleted(RaisonGagne $model): void
    {
        $this->broadcastMutation('raison-gagne');
    }
}
