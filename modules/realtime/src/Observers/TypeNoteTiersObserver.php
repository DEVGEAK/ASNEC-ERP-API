<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\TypeNoteTiers;

class TypeNoteTiersObserver extends BaseModelObserver
{
    public function created(TypeNoteTiers $model): void
    {
        $this->broadcastMutation('type-note-tiers');
    }

    public function updated(TypeNoteTiers $model): void
    {
        $this->broadcastMutation('type-note-tiers');
    }

    public function deleted(TypeNoteTiers $model): void
    {
        $this->broadcastMutation('type-note-tiers');
    }
}
