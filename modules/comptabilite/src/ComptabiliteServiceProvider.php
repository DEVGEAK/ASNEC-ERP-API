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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
