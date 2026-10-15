<?php

namespace Asnec\Realtime;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Crm\App\Models\CategorieOpportunite;
use Asnec\Crm\App\Models\Equipe;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\ObjetRelance;
use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\RaisonGagne;
use Asnec\Crm\App\Models\RaisonPerte;
use Asnec\Crm\App\Models\SecteurActiviteTiers;
use Asnec\Crm\App\Models\SourceLead;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Crm\App\Models\TypeActiviteTiers;
use Asnec\Crm\App\Models\TypeNoteTiers;
use Asnec\Crm\App\Models\TypeRelanceTiers;
use Asnec\Tickets\App\Models\Ticket;
use Asnec\Realtime\Observers\CategorieOpportuniteObserver;
use Asnec\Realtime\Observers\EquipeObserver;
use Asnec\Realtime\Observers\FactureObserver;
use Asnec\Realtime\Observers\LeadObserver;
use Asnec\Realtime\Observers\ObjetRelanceObserver;
use Asnec\Realtime\Observers\OpportuniteObserver;
use Asnec\Realtime\Observers\RaisonGagneObserver;
use Asnec\Realtime\Observers\RaisonPerteObserver;
use Asnec\Realtime\Observers\SecteurActiviteTiersObserver;
use Asnec\Realtime\Observers\SourceLeadObserver;
use Asnec\Realtime\Observers\TiersObserver;
use Asnec\Realtime\Observers\TypeActiviteTiersObserver;
use Asnec\Realtime\Observers\TypeNoteTiersObserver;
use Asnec\Realtime\Observers\TicketObserver;
use Asnec\Realtime\Observers\TypeRelanceTiersObserver;
use Illuminate\Support\ServiceProvider;

class RealtimeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
    }

    public function boot(): void
    {
        Ticket::observe(TicketObserver::class);
        Lead::observe(LeadObserver::class);
        Opportunite::observe(OpportuniteObserver::class);
        Tiers::observe(TiersObserver::class);
        Facture::observe(FactureObserver::class);
        Equipe::observe(EquipeObserver::class);
        CategorieOpportunite::observe(CategorieOpportuniteObserver::class);
        ObjetRelance::observe(ObjetRelanceObserver::class);
        RaisonPerte::observe(RaisonPerteObserver::class);
        RaisonGagne::observe(RaisonGagneObserver::class);
        SecteurActiviteTiers::observe(SecteurActiviteTiersObserver::class);
        SourceLead::observe(SourceLeadObserver::class);
        TypeActiviteTiers::observe(TypeActiviteTiersObserver::class);
        TypeNoteTiers::observe(TypeNoteTiersObserver::class);
        TypeRelanceTiers::observe(TypeRelanceTiersObserver::class);
    }
}
