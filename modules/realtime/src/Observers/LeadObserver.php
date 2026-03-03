<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\Lead;

class LeadObserver extends BaseModelObserver
{
    public function created(Lead $lead): void
    {
        $this->broadcastMutation('lead');
    }

    public function updated(Lead $lead): void
    {
        $this->broadcastMutation('lead');
    }

    public function deleted(Lead $lead): void
    {
        $this->broadcastMutation('lead');
    }
}
