<?php

namespace Asnec\Comptabilite;

use Asnec\Comptabilite\App\Interfaces\Facture\IFactureValidationWorkflowService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureMarquageEnvoiService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePaiementService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Interfaces\IAcompteService;
use Asnec\Comptabilite\App\Interfaces\IAccountAccountTypeService;
use Asnec\Comptabilite\App\Interfaces\IBanqueService;
use Asnec\Comptabilite\App\Interfaces\ICaisseService;
use Asnec\Comptabilite\App\Interfaces\ICategoriePlanComptableService;
use Asnec\Comptabilite\App\Interfaces\ICategorieTiersService;
use Asnec\Comptabilite\App\Interfaces\ICompteBancaireService;
use Asnec\Comptabilite\App\Interfaces\IDeviseService;
use Asnec\Comptabilite\App\Interfaces\IEtiquetteTiersService;
use Asnec\Comptabilite\App\Interfaces\ILettrageService;
use Asnec\Comptabilite\App\Interfaces\IPaysService;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableInstanceService;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableService;
use Asnec\Comptabilite\App\Interfaces\IPositionFiscaleService;
use Asnec\Comptabilite\App\Interfaces\IRegimeTvaService;
use Asnec\Comptabilite\App\Interfaces\IStatutJuridiqueService;
use Asnec\Comptabilite\App\Interfaces\ITauxTvaService;
use Asnec\Comptabilite\App\Interfaces\ITaxeService;
use Asnec\Comptabilite\App\Interfaces\ITaxeSpecifiqueService;
use Asnec\Comptabilite\App\Interfaces\ITypeTaxeService;
use Asnec\Comptabilite\App\Interfaces\IVersionPlanComptableService;
use Asnec\Comptabilite\App\Interfaces\IVilleService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteAcompteClientService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteAvoirClientService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteComptantService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteDevisesService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteEscompteService;
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteIntracommunautaireService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatAcompteFournisseurService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatAvoirFournisseurService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatComptantService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatCreditService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatDevisesService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatEscompteService;
use Asnec\Comptabilite\App\Interfaces\Achat\IAchatIntracommunautaireService;
use Asnec\Comptabilite\App\Interfaces\ConditionsReglementInterface;
use Asnec\Comptabilite\App\Interfaces\ModesReglementInterface;
use Asnec\Comptabilite\App\Interfaces\MoyenPaiementInterface;
use Asnec\Comptabilite\App\NumeroFacture\Service\NumeroFacture;
use Asnec\Comptabilite\App\Services\AccountAccountTypeService;
use Asnec\Comptabilite\App\Services\AcompteService;
use Asnec\Comptabilite\App\Services\BanqueService;
use Asnec\Comptabilite\App\Services\CaisseService;
use Asnec\Comptabilite\App\Services\CategoriePlanComptableService;
use Asnec\Comptabilite\App\Services\CategorieTiersService;
use Asnec\Comptabilite\App\Services\CompteBancaireService;
use Asnec\Comptabilite\App\Services\ConditionsReglementService;
use Asnec\Comptabilite\App\Services\DeviseService;
use Asnec\Comptabilite\App\Services\EtiquetteTiersService;
use Asnec\Comptabilite\App\Services\Facture\FactureValidationWorkflowService;
use Asnec\Comptabilite\App\Services\Facture\FactureMarquageEnvoiService;
use Asnec\Comptabilite\App\Services\Facture\FacturePaiementService;
use Asnec\Comptabilite\App\Services\LettrageService;
use Asnec\Comptabilite\App\Services\ModesReglementService;
use Asnec\Comptabilite\App\Services\MoyenPaiementService;
use Asnec\Comptabilite\App\Services\PaysService;
use Asnec\Comptabilite\App\Services\PlanComptableInstanceService;
use Asnec\Comptabilite\App\Services\PlanComptableService;
use Asnec\Comptabilite\App\Services\PositionFiscaleService;
use Asnec\Comptabilite\App\Services\RegimeTvaService;
use Asnec\Comptabilite\App\Services\StatutJuridiqueService;
use Asnec\Comptabilite\App\Services\TaxeService;
use Asnec\Comptabilite\App\Services\TaxeSpecifiqueService;
use Asnec\Comptabilite\App\Services\TypeTaxeService;
use Asnec\Comptabilite\App\Services\Vente\VenteAcompteClientService;
use Asnec\Comptabilite\App\Services\Vente\VenteAvoirClientService;
use Asnec\Comptabilite\App\Services\Vente\VenteComptantService;
use Asnec\Comptabilite\App\Services\Vente\VenteCreditService;
use Asnec\Comptabilite\App\Services\Vente\VenteDevisesService;
use Asnec\Comptabilite\App\Services\Vente\VenteEscompteService;
use Asnec\Comptabilite\App\Services\Vente\VenteIntracommunautaireService;
use Asnec\Comptabilite\App\Services\Achat\AchatAcompteFournisseurService;
use Asnec\Comptabilite\App\Services\Achat\AchatAvoirFournisseurService;
use Asnec\Comptabilite\App\Services\Achat\AchatComptantService;
use Asnec\Comptabilite\App\Services\Achat\AchatCreditService;
use Asnec\Comptabilite\App\Services\Achat\AchatDevisesService;
use Asnec\Comptabilite\App\Services\Achat\AchatEscompteService;
use Asnec\Comptabilite\App\Services\Achat\AchatIntracommunautaireService;
use Asnec\Comptabilite\App\Services\VersionPlanComptableService;
use Asnec\Comptabilite\App\Services\VilleService;
use Asnec\Comptabilite\App\Services\AmortissementService;
use Asnec\Comptabilite\App\Services\RegularisationsPeriodiquesService;
use Asnec\Comptabilite\App\Services\CloturExerciceService;
use Asnec\Facturation\App\Services\FacturationDocumentService;
use Illuminate\Support\ServiceProvider;

class ComptabiliteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->app->bind(IStatutJuridiqueService::class, StatutJuridiqueService::class);
        $this->app->bind(IDeviseService::class, DeviseService::class);
        $this->app->bind(ITauxTvaService::class, TauxTvaService::class);
        $this->app->bind(IRegimeTvaService::class, RegimeTvaService::class);
        $this->app->bind(IPositionFiscaleService::class, PositionFiscaleService::class);
        $this->app->bind(ITaxeSpecifiqueService::class, TaxeSpecifiqueService::class);

        $this->app->bind(IBanqueService::class, BanqueService::class);
        $this->app->bind(ICompteBancaireService::class, CompteBancaireService::class);
        $this->app->bind(ICaisseService::class, CaisseService::class);
        $this->app->bind(ITypeTaxeService::class, TypeTaxeService::class);
        $this->app->bind(ITaxeService::class, TaxeService::class);
        $this->app->bind(IAccountAccountTypeService::class, AccountAccountTypeService::class);
        $this->app->bind(IPaysService::class, PaysService::class);
        $this->app->bind(IVilleService::class, VilleService::class);
        $this->app->bind(ICategoriePlanComptableService::class, CategoriePlanComptableService::class);
        $this->app->bind(IPlanComptableService::class, PlanComptableService::class);
        $this->app->bind(IPlanComptableInstanceService::class, PlanComptableInstanceService::class);
        $this->app->bind(IVersionPlanComptableService::class, VersionPlanComptableService::class);
        $this->app->bind(ICategorieTiersService::class, CategorieTiersService::class);
        $this->app->bind(IEtiquetteTiersService::class, EtiquetteTiersService::class);

        $this->app->bind(IFactureService::class, FacturationDocumentService::class);

        // These remain under comptabilite because they still trigger accounting effects.
        $this->app->bind(IFactureValidationWorkflowService::class, FactureValidationWorkflowService::class);
        $this->app->bind(IFactureMarquageEnvoiService::class, FactureMarquageEnvoiService::class);
        $this->app->bind(IFacturePaiementService::class, FacturePaiementService::class);

        $this->app->bind(ModesReglementInterface::class, ModesReglementService::class);
        $this->app->bind(ConditionsReglementInterface::class, ConditionsReglementService::class);
        $this->app->bind(MoyenPaiementInterface::class, MoyenPaiementService::class);
        $this->app->bind(ILettrageService::class, LettrageService::class);
        $this->app->bind(IAcompteService::class, AcompteService::class);

        $this->app->bind(IVenteCreditService::class, VenteCreditService::class);
        $this->app->bind(IVenteComptantService::class, VenteComptantService::class);
        $this->app->bind(IVenteAcompteClientService::class, VenteAcompteClientService::class);
        $this->app->bind(IVenteAvoirClientService::class, VenteAvoirClientService::class);
        $this->app->bind(IVenteEscompteService::class, VenteEscompteService::class);
        $this->app->bind(IVenteDevisesService::class, VenteDevisesService::class);
        $this->app->bind(IVenteIntracommunautaireService::class, VenteIntracommunautaireService::class);

        $this->app->bind(IAchatCreditService::class, AchatCreditService::class);
        $this->app->bind(IAchatComptantService::class, AchatComptantService::class);
        $this->app->bind(IAchatAcompteFournisseurService::class, AchatAcompteFournisseurService::class);
        $this->app->bind(IAchatAvoirFournisseurService::class, AchatAvoirFournisseurService::class);
        $this->app->bind(IAchatEscompteService::class, AchatEscompteService::class);
        $this->app->bind(IAchatDevisesService::class, AchatDevisesService::class);
        $this->app->bind(IAchatIntracommunautaireService::class, AchatIntracommunautaireService::class);

        $this->app->singleton(AmortissementService::class);
        $this->app->singleton(RegularisationsPeriodiquesService::class);
        $this->app->singleton(CloturExerciceService::class);

        $this->app->singleton('NumeroFacture', function () {
            return new NumeroFacture();
        });
    }

    public function boot(): void
    {
        //
    }
}
