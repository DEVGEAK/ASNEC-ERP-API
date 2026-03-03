<?php

namespace Asnec\Realtime\Observers;

use Asnec\Comptabilite\App\Models\Facture;

class FactureObserver extends BaseModelObserver
{
    public function created(Facture $facture): void
    {
        $this->broadcastMutation('facture');
    }

    public function updated(Facture $facture): void
    {
        $this->broadcastMutation('facture');
    }

    public function deleted(Facture $facture): void
    {
        $this->broadcastMutation('facture');
    }
}
