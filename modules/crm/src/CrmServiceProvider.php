<?php

namespace Asnec\Crm;

use Asnec\SettingsErp\App\Models\EmailConfiguration;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;

// Interfaces
use Asnec\Crm\App\Interfaces\LeadInterface;
use Asnec\Crm\App\Interfaces\LeadAgentInterface;
use Asnec\Crm\App\Interfaces\SourceLeadInterface;
use Asnec\Crm\App\Interfaces\OpportuniteInterface;
use Asnec\Crm\App\Interfaces\NoteInterface;
use Asnec\Crm\App\Interfaces\TiersInterface;
use Asnec\Crm\App\Interfaces\TypeActiviteTiersInterface;
use Asnec\Crm\App\Interfaces\SecteurActiviteTiersInterface;
use Asnec\Crm\App\Interfaces\TypeRelanceTiersInterface;
use Asnec\Crm\App\Interfaces\TypeNoteTiersInterface;
use Asnec\Crm\App\Interfaces\SuiviRelanceTiersInterface;
use Asnec\Crm\App\Interfaces\ActiviteCrmInterface;
use Asnec\Crm\App\Interfaces\ObjetRelanceInterface;
use Asnec\Crm\App\Interfaces\IOpportuniteService;
use Asnec\Crm\App\Interfaces\ICompetitorService;
use Asnec\Crm\App\Interfaces\ILeadRuleService;
use Asnec\Crm\App\Interfaces\ILeadStatusService;
use Asnec\Crm\App\Interfaces\IPropositionCommercialeService;
use Asnec\Crm\App\Interfaces\LeadStatistiqueInterface;
use Asnec\Crm\App\Interfaces\EquipeInterface;

// Services
use Asnec\Crm\App\Services\LeadService;
use Asnec\Crm\App\Services\LeadAgentService;
use Asnec\Crm\App\Services\SourceLeadService;
use Asnec\Crm\App\Services\OpportuniteService;
use Asnec\Crm\App\Services\NoteService;
use Asnec\Crm\App\Services\TiersService;
use Asnec\Crm\App\Services\TypeActiviteTiersService;
use Asnec\Crm\App\Services\SecteurActiviteTiersService;
use Asnec\Crm\App\Services\TypeRelanceTiersService;
use Asnec\Crm\App\Services\TypeNoteTiersService;
use Asnec\Crm\App\Services\SuiviRelanceTiersService;
use Asnec\Crm\App\Services\ActiviteCrmService;
use Asnec\Crm\App\Services\ObjetRelanceService;
use Asnec\Crm\App\Services\CompetitorService;
use Asnec\Crm\App\Services\LeadRuleService;
use Asnec\Crm\App\Services\LeadStatusService;
use Asnec\Crm\App\Services\PropositionCommercialeService;
use Asnec\Crm\App\Services\LeadStatistiqueService;
use Asnec\Crm\App\Services\EquipeService;
use Asnec\Crm\App\Services\CrmCodeGenerator;

// Observers
use Asnec\Crm\App\Observers\LeadObserver;
use Asnec\Crm\App\Observers\NoteObserver;
use Asnec\Crm\App\Observers\ActiviteCrmObserver;
use Asnec\Crm\App\Observers\SuiviRelanceTiersObserver;
use Asnec\Crm\App\Observers\LeadContactObserver;
use Asnec\Crm\App\Observers\OpportuniteContactObserver;
use Asnec\Crm\App\Observers\ActiviteCrmAgendaObserver;
use Asnec\Crm\App\Observers\SuiviRelanceTiersAgendaObserver;
use Asnec\Crm\App\Observers\OpportuniteObserver;

// Models
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Note;
use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Crm\App\Models\LeadContact;
use Asnec\Crm\App\Models\OpportuniteContact;
use Asnec\Crm\App\Models\Opportunite;

class CrmServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Enregistrer les routes
        $this->loadRoutesFrom(__DIR__."/routes/api.php");
        
        // Enregistrer les migrations
        $this->loadMigrationsFrom(__DIR__."/database/migrations");

        // Enregistrer les bindings Interface -> Service
        $this->app->bind(LeadInterface::class, LeadService::class);
        $this->app->bind(LeadAgentInterface::class, LeadAgentService::class);
        $this->app->bind(SourceLeadInterface::class, SourceLeadService::class);
        $this->app->bind(OpportuniteInterface::class, OpportuniteService::class);
        $this->app->bind(NoteInterface::class, NoteService::class);
        $this->app->bind(TiersInterface::class, TiersService::class);
        $this->app->bind(TypeActiviteTiersInterface::class, TypeActiviteTiersService::class);
        $this->app->bind(SecteurActiviteTiersInterface::class, SecteurActiviteTiersService::class);
        $this->app->bind(TypeRelanceTiersInterface::class, TypeRelanceTiersService::class);
        $this->app->bind(TypeNoteTiersInterface::class, TypeNoteTiersService::class);
        $this->app->bind(SuiviRelanceTiersInterface::class, SuiviRelanceTiersService::class);
        $this->app->bind(ActiviteCrmInterface::class, ActiviteCrmService::class);
        $this->app->bind(ObjetRelanceInterface::class, ObjetRelanceService::class);
        $this->app->bind(IOpportuniteService::class, OpportuniteService::class);
        $this->app->bind(ICompetitorService::class, CompetitorService::class);
        $this->app->bind(ILeadRuleService::class, LeadRuleService::class);
        $this->app->bind(ILeadStatusService::class, LeadStatusService::class);
        $this->app->bind(IPropositionCommercialeService::class, PropositionCommercialeService::class);
        $this->app->bind(LeadStatistiqueInterface::class, LeadStatistiqueService::class);
        $this->app->bind(EquipeInterface::class, EquipeService::class);
        $this->app->singleton('crm.code', fn () => new CrmCodeGenerator());

        // Enregistrer les commandes
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Asnec\Crm\App\Console\Commands\SeedCrmCommand::class,
                \Asnec\Crm\App\Console\Commands\EnvoyerRappelsCrmCommand::class,
            ]);
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Enregistrer les observers pour l'historique et mise à jour automatique
        Lead::observe(LeadObserver::class);
        Note::observe(NoteObserver::class);
        ActiviteCrm::observe(ActiviteCrmObserver::class);
        SuiviRelanceTiers::observe(SuiviRelanceTiersObserver::class);
        LeadContact::observe(LeadContactObserver::class);
        OpportuniteContact::observe(OpportuniteContactObserver::class);
        Opportunite::observe(OpportuniteObserver::class);

        // Enregistrer les observers pour la synchronisation avec l'agenda
        ActiviteCrm::observe(ActiviteCrmAgendaObserver::class);
        SuiviRelanceTiers::observe(SuiviRelanceTiersAgendaObserver::class);

        // ── Scheduler CRM ────────────────────────────────────────────────────
        // L'heure d'envoi est lue depuis email_configurations (tag: RAPPEL_EMAIL_EVENTS).
        // Fallback à 07:00 si la table est inaccessible (ex: première migration).
        $heure = '07:00';
        try {
            $config = EmailConfiguration::getByTag('RAPPEL_EMAIL_EVENTS');
            if ($config) {
                $heure = str_pad($config->valeur, 2, '0', STR_PAD_LEFT) . ':00';
            }
        } catch (\Throwable) {
            // table absente en phase de migration initiale — on garde le fallback
        }

        Schedule::command('crm:envoyer-rappels')
            ->dailyAt($heure)
            ->timezone('Africa/Brazzaville')
            ->withoutOverlapping()
            ->description('Rappels CRM — Activités et relances planifiées (J et J-jour_rappel)');
    }
}
