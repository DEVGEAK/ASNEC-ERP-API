<?php

namespace App\Observers;

use App\Events\AdminModelMutated;
use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Observe les mutations du modèle Tenant (master DB) et
 * diffuse un événement realtime sur le canal privé « admin »
 * pour rafraîchir silencieusement le panneau super-admin.
 */
class TenantObserver
{
    public function created(Tenant $tenant): void
    {
        $this->broadcast();
    }

    public function updated(Tenant $tenant): void
    {
        $this->broadcast();
    }

    public function deleted(Tenant $tenant): void
    {
        $this->broadcast();
    }

    private function broadcast(): void
    {
        DB::afterCommit(function () {
            broadcast(new AdminModelMutated('tenant'));
        });
    }
}
