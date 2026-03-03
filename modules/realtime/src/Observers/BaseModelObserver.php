<?php

namespace Asnec\Realtime\Observers;

use Asnec\Realtime\Events\ModelMutated;
use Illuminate\Support\Facades\DB;

abstract class BaseModelObserver
{
    protected function broadcastMutation(string $model): void
    {
        DB::afterCommit(function () use ($model) {
            $entrepriseId = \Asnec\Comptabilite\App\Models\Entreprise::where('actif', true)->value('id');
            if ($entrepriseId) {
                broadcast(new ModelMutated($model, (int) $entrepriseId));
            }
        });
    }
}
