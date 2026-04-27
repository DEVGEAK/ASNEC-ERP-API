<?php

namespace Asnec\Realtime\Observers;

use Asnec\Crm\App\Models\CategorieOpportunite;

class CategorieOpportuniteObserver extends BaseModelObserver
{
    public function created(CategorieOpportunite $model): void
    {
        $this->broadcastMutation('categorie-opportunite');
    }

    public function updated(CategorieOpportunite $model): void
    {
        $this->broadcastMutation('categorie-opportunite');
    }

    public function deleted(CategorieOpportunite $model): void
    {
        $this->broadcastMutation('categorie-opportunite');
    }
}
