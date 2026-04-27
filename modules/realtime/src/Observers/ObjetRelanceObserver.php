<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\ObjetRelance;

class ObjetRelanceObserver extends BaseModelObserver
{
    public function created(ObjetRelance $model): void
    {
        $this->broadcastMutation('objet-relance');
    }

    public function updated(ObjetRelance $model): void
    {
        $this->broadcastMutation('objet-relance');
    }

    public function deleted(ObjetRelance $model): void
    {
        $this->broadcastMutation('objet-relance');
    }
}
