<?php

namespace Asnec\Comptabilite;

use Asnec\Comptabilite\App\Interfaces\IStatutJuridiqueService;
use Asnec\Comptabilite\App\Services\StatutJuridiqueService;
use Asnec\Comptabilite\App\Interfaces\IDeviseService;
use Asnec\Comptabilite\App\Services\DeviseService;
use Asnec\Comptabilite\App\Interfaces\IEntrepriseService;
use Asnec\Comptabilite\App\Services\EntrepriseService;
use Asnec\Comptabilite\App\Interfaces\ITauxTvaService;
use Asnec\Comptabilite\App\Services\TauxTvaService;
use Asnec\Comptabilite\App\Interfaces\IRegimeTvaService;
use Asnec\Comptabilite\App\Services\RegimeTvaService;
use Asnec\Comptabilite\App\Interfaces\IPositionFiscaleService;
use Asnec\Comptabilite\App\Services\PositionFiscaleService;
use Asnec\Comptabilite\App\Interfaces\IDeclarationTvaService;
use Asnec\Comptabilite\App\Services\DeclarationTvaService;
use Asnec\Comptabilite\App\Interfaces\ITaxeSpecifiqueService;
use Asnec\Comptabilite\App\Services\TaxeSpecifiqueService;
use Asnec\Comptabilite\App\Interfaces\IBanqueService;
use Asnec\Comptabilite\App\Services\BanqueService;
use Asnec\Comptabilite\App\Interfaces\ICompteBancaireService;
use Asnec\Comptabilite\App\Services\CompteBancaireService;
use Asnec\Comptabilite\App\Interfaces\ICaisseService;
use Asnec\Comptabilite\App\Services\CaisseService;
use Asnec\Comptabilite\App\Interfaces\ITypeTaxeService;
use Asnec\Comptabilite\App\Services\TypeTaxeService;
use Asnec\Comptabilite\App\Interfaces\ITaxeService;
use Asnec\Comptabilite\App\Services\TaxeService;
use Asnec\Comptabilite\App\Interfaces\IAccountAccountTypeService;
use Asnec\Comptabilite\App\Services\AccountAccountTypeService;
use Asnec\Comptabilite\App\Interfaces\IPaysService;
use Asnec\Comptabilite\App\Services\PaysService;
use Asnec\Comptabilite\App\Interfaces\IVilleService;
use Asnec\Comptabilite\App\Services\VilleService;
use Asnec\Comptabilite\App\Interfaces\ICategoriePlanComptableService;
use Asnec\Comptabilite\App\Services\CategoriePlanComptableService;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableService;
use Asnec\Comptabilite\App\Services\PlanComptableService;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableInstanceService;
use Asnec\Comptabilite\App\Services\PlanComptableInstanceService;
use Asnec\Comptabilite\App\Interfaces\IVersionPlanComptableService;
use Asnec\Comptabilite\App\Services\VersionPlanComptableService;
use Illuminate\Support\ServiceProvider;

class ComptabiliteServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Bind interfaces to implementations
        $this->app->bind(IStatutJuridiqueService::class, StatutJuridiqueService::class);
        $this->app->bind(IDeviseService::class, DeviseService::class);
        $this->app->bind(IEntrepriseService::class, EntrepriseService::class);

        // Bind tax service interfaces
        $this->app->bind(ITauxTvaService::class, TauxTvaService::class);
        $this->app->bind(IRegimeTvaService::class, RegimeTvaService::class);
        $this->app->bind(IPositionFiscaleService::class, PositionFiscaleService::class);
        $this->app->bind(IDeclarationTvaService::class, DeclarationTvaService::class);
        $this->app->bind(ITaxeSpecifiqueService::class, TaxeSpecifiqueService::class);
        
        // Bind banque service interface
        $this->app->bind(IBanqueService::class, BanqueService::class);
        
        // Bind compte bancaire service interface
        $this->app->bind(ICompteBancaireService::class, CompteBancaireService::class);
        
        // Bind caisse service interface
        $this->app->bind(ICaisseService::class, CaisseService::class);
        
        // Bind type taxe service interface
        $this->app->bind(ITypeTaxeService::class, TypeTaxeService::class);
        
        // Bind taxe service interface
        $this->app->bind(ITaxeService::class, TaxeService::class);
        
        // Bind account account type service interface
        $this->app->bind(IAccountAccountTypeService::class, AccountAccountTypeService::class);
        
        // Bind pays service interface
        $this->app->bind(IPaysService::class, PaysService::class);
        
        // Bind ville service interface
        $this->app->bind(IVilleService::class, VilleService::class);
        
        // Bind categorie plan comptable service interface
        $this->app->bind(ICategoriePlanComptableService::class, CategoriePlanComptableService::class);
        
        // Bind plan comptable service interface
        $this->app->bind(IPlanComptableService::class, PlanComptableService::class);
        
        // Bind plan comptable instance service interface
        $this->app->bind(IPlanComptableInstanceService::class, PlanComptableInstanceService::class);
        
        // Bind version plan comptable service interface
        $this->app->bind(IVersionPlanComptableService::class, VersionPlanComptableService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
