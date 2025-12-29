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
use Asnec\Comptabilite\App\Interfaces\ICategorieTiersService;
use Asnec\Comptabilite\App\Services\CategorieTiersService;
use Asnec\Comptabilite\App\Interfaces\IEtiquetteTiersService;
use Asnec\Comptabilite\App\Services\EtiquetteTiersService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Services\Facture\FactureService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCreationService;
use Asnec\Comptabilite\App\Services\Facture\FactureCreationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureModificationService;
use Asnec\Comptabilite\App\Services\Facture\FactureModificationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEtatService;
use Asnec\Comptabilite\App\Services\Facture\FactureEtatService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureEnvoiService;
use Asnec\Comptabilite\App\Services\Facture\FactureEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureMarquageEnvoiService;
use Asnec\Comptabilite\App\Services\Facture\FactureMarquageEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Services\Facture\FacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Services\Facture\FactureCalculService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureConversionService;
use Asnec\Comptabilite\App\Services\Facture\FactureConversionService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService;
use Asnec\Comptabilite\App\Services\Facture\FacturePaiementService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\Services\Facture\FactureHistoriqueService;
use Asnec\Comptabilite\App\Interfaces\ModesReglementInterface;
use Asnec\Comptabilite\App\Services\ModesReglementService;
use Asnec\Comptabilite\App\Interfaces\ConditionsReglementInterface;
use Asnec\Comptabilite\App\Services\ConditionsReglementService;
use Asnec\Comptabilite\App\Interfaces\MoyenPaiementInterface;
use Asnec\Comptabilite\App\Services\MoyenPaiementService;
use Asnec\Comptabilite\App\Interfaces\ILettrageService;
use Asnec\Comptabilite\App\Services\LettrageService;
use Asnec\Comptabilite\App\Interfaces\IAcompteService;
use Asnec\Comptabilite\App\Services\AcompteService;
use Asnec\Comptabilite\App\NumeroFacture\Service\NumeroFacture;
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
        
        // Bind categorie tiers service interface
        $this->app->bind(ICategorieTiersService::class, CategorieTiersService::class);
        
        // Bind etiquette tiers service interface
        $this->app->bind(IEtiquetteTiersService::class, EtiquetteTiersService::class);
        
        // Bind facture service interface (service principal)
        $this->app->bind(IFactureService::class, FactureService::class);
        
        // Bind services spécialisés
        $this->app->bind(IFactureCreationService::class, FactureCreationService::class);
        $this->app->bind(IFactureModificationService::class, FactureModificationService::class);
        $this->app->bind(IFactureEtatService::class, FactureEtatService::class);
        $this->app->bind(IFactureEnvoiService::class, FactureEnvoiService::class);
        $this->app->bind(IFactureMarquageEnvoiService::class, FactureMarquageEnvoiService::class);
        $this->app->bind(IFacturePrestationService::class, FacturePrestationService::class);
        $this->app->bind(IFactureCalculService::class, FactureCalculService::class);
        $this->app->bind(IFactureConversionService::class, FactureConversionService::class);
        $this->app->bind(IFacturePaiementService::class, FacturePaiementService::class);
        $this->app->bind(IFactureHistoriqueService::class, FactureHistoriqueService::class);
        
        // Bind modes de règlement service interface
        $this->app->bind(ModesReglementInterface::class, ModesReglementService::class);
        
        // Bind conditions de règlement service interface
        $this->app->bind(ConditionsReglementInterface::class, ConditionsReglementService::class);
        
        // Bind moyen de paiement service interface
        $this->app->bind(MoyenPaiementInterface::class, MoyenPaiementService::class);
        
        // Bind lettrage service interface
        $this->app->bind(ILettrageService::class, LettrageService::class);
        
        // Bind acompte service interface
        $this->app->bind(IAcompteService::class, AcompteService::class);
        
        // Bind NumeroFacture service
        $this->app->singleton("NumeroFacture", function () {
            return new NumeroFacture();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
