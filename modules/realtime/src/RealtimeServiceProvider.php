<?php

namespace Asnec\Realtime;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Crm\App\Models\Equipe;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Realtime\Observers\EquipeObserver;
use Asnec\Realtime\Observers\FactureObserver;
use Asnec\Realtime\Observers\LeadObserver;
use Asnec\Realtime\Observers\OpportuniteObserver;
use Asnec\Realtime\Observers\TiersObserver;
use Illuminate\Support\ServiceProvider;

class RealtimeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
    }

    public function boot(): void
    {
        Lead::observe(LeadObserver::class);
        Opportunite::observe(OpportuniteObserver::class);
        Tiers::observe(TiersObserver::class);
        Facture::observe(FactureObserver::class);
        Equipe::observe(EquipeObserver::class);
    }
}
