<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\SourceLead;

class SourceLeadObserver extends BaseModelObserver
{
    public function created(SourceLead $model): void
    {
        $this->broadcastMutation('source-lead');
    }

    public function updated(SourceLead $model): void
    {
        $this->broadcastMutation('source-lead');
    }

    public function deleted(SourceLead $model): void
    {
        $this->broadcastMutation('source-lead');
    }
}
