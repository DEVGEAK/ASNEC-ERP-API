<?php

use Asnec\Comptabilite\App\Http\Controllers\StatutJuridiqueController;
use Asnec\Comptabilite\App\Http\Controllers\DeviseController;
use Asnec\Comptabilite\App\Http\Controllers\ExerciceComptableController;
use Asnec\Comptabilite\App\Http\Controllers\JournalComptableController;
use Asnec\Comptabilite\App\Http\Controllers\TauxTvaController;
use Asnec\Comptabilite\App\Http\Controllers\RegimeTvaController;
use Asnec\Comptabilite\App\Http\Controllers\PositionFiscaleController;
use Asnec\Comptabilite\App\Http\Controllers\TaxeSpecifiqueController;
use Asnec\Comptabilite\App\Http\Controllers\BanqueController;
use Asnec\Comptabilite\App\Http\Controllers\CompteBancaireController;
use Asnec\Comptabilite\App\Http\Controllers\CaisseController;
use Asnec\Comptabilite\App\Http\Controllers\TypeTaxeController;
use Asnec\Comptabilite\App\Http\Controllers\TaxeController;
use Asnec\Comptabilite\App\Http\Controllers\AccountAccountTypeController;
use Asnec\Comptabilite\App\Http\Controllers\PaysController;
use Asnec\Comptabilite\App\Http\Controllers\CategoriePlanComptableController;
use Asnec\Comptabilite\App\Http\Controllers\PlanComptableController;
use Asnec\Comptabilite\App\Http\Controllers\PlanComptableInstanceController;
use Asnec\Comptabilite\App\Http\Controllers\VersionPlanComptableController;
use Asnec\Comptabilite\App\Http\Controllers\CategorieTiersController;
use Asnec\Comptabilite\App\Http\Controllers\EtiquetteTiersController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureCreationController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureModificationController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureEtatController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureEnvoiController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureMarquageEnvoiController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FacturePrestationController;
use Asnec\Comptabilite\App\Http\Controllers\AvoirController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FactureConversionController;
use Asnec\Comptabilite\App\Http\Controllers\Facture\FacturePaiementController;
use Asnec\Comptabilite\App\Http\Controllers\ModeleFactureController;
use Asnec\Comptabilite\App\Http\Controllers\ModesReglementController;
use Asnec\Comptabilite\App\Http\Controllers\ConditionsReglementController;
use Asnec\Comptabilite\App\Http\Controllers\MoyenPaiementController;
use Asnec\Comptabilite\App\Http\Controllers\PaiementController;
use Asnec\Comptabilite\App\Http\Controllers\ArticleController;
use Asnec\Comptabilite\App\Http\Controllers\ServiceController;
use Asnec\Comptabilite\App\Http\Controllers\CategoriePrestationController;
use Asnec\Comptabilite\App\Http\Controllers\LettrageController;
use Asnec\Comptabilite\App\Http\Controllers\LettrageRapportController;
use Asnec\Comptabilite\App\Http\Controllers\ReconciliationController;
use Asnec\Comptabilite\App\Http\Controllers\AcompteController;
use Asnec\Comptabilite\App\Http\Controllers\EcritureComptableController;
use Asnec\Comptabilite\App\Http\Controllers\Vente\VenteEcritureController;
use Asnec\Comptabilite\App\Http\Controllers\Achat\AchatEcritureController;
use Asnec\Comptabilite\App\Http\Controllers\BalanceGeneraleController;
use Asnec\Comptabilite\App\Http\Controllers\GrandLivreController;
use Asnec\Comptabilite\App\Http\Controllers\GrandLivreAuxiliaireController;
use Asnec\Comptabilite\App\Http\Controllers\CompteResultatController;
use Asnec\Comptabilite\App\Http\Controllers\BilanController;
use Asnec\Comptabilite\App\Http\Controllers\ImmobilisationController;
use Asnec\Comptabilite\App\Http\Controllers\RegularisationsPeriodiqueController;
use Asnec\Comptabilite\App\Http\Controllers\CloturExerciceController;
use Asnec\Comptabilite\App\Http\Controllers\RapprochementBancaireController;
use Asnec\Comptabilite\App\Http\Controllers\BalanceAgeeController;
use Asnec\Comptabilite\App\Http\Controllers\DeclarationTvaController;
use Asnec\Comptabilite\App\Http\Controllers\ControleComptesController;
use Asnec\Comptabilite\App\Http\Controllers\PisteAuditController;
use Asnec\Comptabilite\App\Http\Controllers\TableauTresorerieController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/comptabilite")->middleware(['cors', 'resolve.tenant'])->group(function(){
    Route::middleware(["check.token.expiration"])->group(function(){
        
        // Routes pour les statuts juridiques
        Route::prefix('statuts-juridiques')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actifs', [StatutJuridiqueController::class, 'getActifs']);
            
            // Routes CRUD de base
            Route::get('/', [StatutJuridiqueController::class, 'index']);
            Route::post('/', [StatutJuridiqueController::class, 'store']);
            Route::get('/{id}', [StatutJuridiqueController::class, 'show']);
            Route::put('/{id}', [StatutJuridiqueController::class, 'update']);
            Route::delete('/{id}', [StatutJuridiqueController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [StatutJuridiqueController::class, 'toggleActif']);
        });

        // Routes pour les devises
        Route::prefix('devises')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [DeviseController::class, 'getActives']);
            
            // Routes CRUD de base
            Route::get('/', [DeviseController::class, 'index']);
            Route::post('/', [DeviseController::class, 'store']);
            Route::get('/{id}', [DeviseController::class, 'show']);
            Route::put('/{id}', [DeviseController::class, 'update']);
            Route::delete('/{id}', [DeviseController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [DeviseController::class, 'toggleActif']);
        });

        // Routes pour les exercices comptables
        Route::prefix('exercices-comptables')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::post('/{id}/cloturer', [ExerciceComptableController::class, 'cloturer']);
            Route::post('/{id}/ouvrir', [ExerciceComptableController::class, 'ouvrir']);
            Route::get('/{id}/apercu-cloture', [CloturExerciceController::class, 'apercu']);
            Route::post('/{id}/generer-ecritures-cloture', [CloturExerciceController::class, 'genererEcritures']);
            
            // Routes CRUD de base
            Route::get('/', [ExerciceComptableController::class, 'index']);
            Route::post('/', [ExerciceComptableController::class, 'store']);
            Route::get('/{id}', [ExerciceComptableController::class, 'show']);
            Route::put('/{id}', [ExerciceComptableController::class, 'update']);
            Route::delete('/{id}', [ExerciceComptableController::class, 'destroy']);
        });

        // Routes pour les journaux comptables
        Route::prefix('journaux-comptables')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::post('/{id}/cloturer', [JournalComptableController::class, 'cloturer']);
            Route::post('/{id}/rouvrir', [JournalComptableController::class, 'rouvrir']);
            Route::post('/{id}/toggle-actif', [JournalComptableController::class, 'toggleActif']);

            // Routes CRUD de base
            Route::get('/', [JournalComptableController::class, 'index']);
            Route::post('/', [JournalComptableController::class, 'store']);
            Route::get('/{id}', [JournalComptableController::class, 'show']);
            Route::put('/{id}', [JournalComptableController::class, 'update']);
            Route::delete('/{id}', [JournalComptableController::class, 'destroy']);
        });

        // Routes pour les taux de TVA
        Route::prefix('taux-tva')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actifs', [TauxTvaController::class, 'actifs']);
            Route::get('/valides-aujourdhui', [TauxTvaController::class, 'validesAujourdhui']);
            Route::get('/entreprise/{entrepriseId}', [TauxTvaController::class, 'byEntreprise']);
            Route::get('/entreprise/{entrepriseId}/par-defaut', [TauxTvaController::class, 'tauxParDefaut']);

            // Routes CRUD de base
            Route::get('/', [TauxTvaController::class, 'index']);
            Route::post('/', [TauxTvaController::class, 'store']);
            Route::get('/{id}', [TauxTvaController::class, 'show']);
            Route::put('/{id}', [TauxTvaController::class, 'update']);
            Route::delete('/{id}', [TauxTvaController::class, 'destroy']);

            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [TauxTvaController::class, 'toggleActif']);
        });

        // Routes pour les régimes TVA
        Route::prefix('regimes-tva')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actifs', [RegimeTvaController::class, 'actifs']);
            Route::get('/code/{code}', [RegimeTvaController::class, 'byCode']);

            // Routes CRUD de base
            Route::get('/', [RegimeTvaController::class, 'index']);
            Route::post('/', [RegimeTvaController::class, 'store']);
            Route::get('/{id}', [RegimeTvaController::class, 'show']);
            Route::put('/{id}', [RegimeTvaController::class, 'update']);
            Route::delete('/{id}', [RegimeTvaController::class, 'destroy']);

            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [RegimeTvaController::class, 'toggleActif']);
        });

        // Routes pour les positions fiscales
        Route::prefix('positions-fiscales')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [PositionFiscaleController::class, 'actives']);
            Route::get('/entreprise/{entrepriseId}', [PositionFiscaleController::class, 'byEntreprise']);
            Route::get('/type/{type}', [PositionFiscaleController::class, 'byType']);

            // Routes CRUD de base
            Route::get('/', [PositionFiscaleController::class, 'index']);
            Route::post('/', [PositionFiscaleController::class, 'store']);
            Route::get('/{id}', [PositionFiscaleController::class, 'show']);
            Route::put('/{id}', [PositionFiscaleController::class, 'update']);
            Route::delete('/{id}', [PositionFiscaleController::class, 'destroy']);

            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [PositionFiscaleController::class, 'toggleActif']);
        });


        // Routes pour les taxes spécifiques
        Route::prefix('taxes-specifiques')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [TaxeSpecifiqueController::class, 'actives']);
            Route::get('/entreprise/{entrepriseId}', [TaxeSpecifiqueController::class, 'byEntreprise']);
            Route::get('/type/{type}', [TaxeSpecifiqueController::class, 'byType']);

            // Routes CRUD de base
            Route::get('/', [TaxeSpecifiqueController::class, 'index']);
            Route::post('/', [TaxeSpecifiqueController::class, 'store']);
            Route::get('/{id}', [TaxeSpecifiqueController::class, 'show']);
            Route::put('/{id}', [TaxeSpecifiqueController::class, 'update']);
            Route::delete('/{id}', [TaxeSpecifiqueController::class, 'destroy']);

            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [TaxeSpecifiqueController::class, 'toggleActif']);
        });

        // Routes pour les banques
        Route::prefix('banques')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [BanqueController::class, 'getActives']);
            
            // Routes CRUD de base
            Route::get('/', [BanqueController::class, 'index']);
            Route::post('/', [BanqueController::class, 'store']);
            Route::get('/{id}', [BanqueController::class, 'show']);
            Route::put('/{id}', [BanqueController::class, 'update']);
            Route::delete('/{id}', [BanqueController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [BanqueController::class, 'toggleActif']);
        });

        // Routes pour les comptes bancaires
        Route::prefix('comptes-bancaires')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [CompteBancaireController::class, 'getActives']);
            
            // Routes CRUD de base
            Route::get('/', [CompteBancaireController::class, 'index']);
            Route::post('/', [CompteBancaireController::class, 'store']);
            Route::get('/{id}', [CompteBancaireController::class, 'show']);
            Route::put('/{id}', [CompteBancaireController::class, 'update']);
            Route::delete('/{id}', [CompteBancaireController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [CompteBancaireController::class, 'toggleActif']);
        });

        // Routes pour les caisses
        Route::prefix('caisses')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [CaisseController::class, 'getActives']);
            Route::get('/types', [CaisseController::class, 'getTypes']);
            
            // Routes CRUD de base
            Route::get('/', [CaisseController::class, 'index']);
            Route::post('/', [CaisseController::class, 'store']);
            Route::get('/{id}', [CaisseController::class, 'show']);
            Route::put('/{id}', [CaisseController::class, 'update']);
            Route::delete('/{id}', [CaisseController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [CaisseController::class, 'toggleActif']);
        });

        // Routes pour les types de taxes
        Route::prefix('type-taxes')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actifs', [TypeTaxeController::class, 'getActifs']);
            
            // Routes CRUD de base
            Route::get('/', [TypeTaxeController::class, 'index']);
            Route::post('/', [TypeTaxeController::class, 'store']);
            Route::get('/{id}', [TypeTaxeController::class, 'show']);
            Route::put('/{id}', [TypeTaxeController::class, 'update']);
            Route::delete('/{id}', [TypeTaxeController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [TypeTaxeController::class, 'toggleActif']);
        });

        // Routes pour les taxes
        Route::prefix('taxes')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [TaxeController::class, 'getActifs']);
            Route::get('/entreprise/{entrepriseId}', [TaxeController::class, 'byEntreprise']);
            Route::get('/type-taxe/{typeTaxeId}', [TaxeController::class, 'byTypeTaxe']);
            
            // Routes CRUD de base
            Route::get('/', [TaxeController::class, 'index']);
            Route::post('/', [TaxeController::class, 'store']);
            Route::get('/{id}', [TaxeController::class, 'show']);
            Route::put('/{id}', [TaxeController::class, 'update']);
            Route::delete('/{id}', [TaxeController::class, 'destroy']);
            
            // Route pour toggle statut
            Route::post('/{id}/toggle-statut', [TaxeController::class, 'toggleStatut']);
        });

        // Routes pour les types de comptes
        Route::prefix('account-account-types')->group(function () {
            // Routes CRUD de base
            Route::get('/', [AccountAccountTypeController::class, 'index']);
            Route::post('/', [AccountAccountTypeController::class, 'store']);
            Route::get('/{id}', [AccountAccountTypeController::class, 'show']);
            Route::put('/{id}', [AccountAccountTypeController::class, 'update']);
            Route::delete('/{id}', [AccountAccountTypeController::class, 'destroy']);
        });

        // Routes pour les pays
        Route::prefix('pays')->group(function () {
            Route::get('/', [PaysController::class, 'getAllPays']);
            Route::get('/{id}', [PaysController::class, 'getPays']);
            Route::post('/', [PaysController::class, 'createPays']);
            Route::put('/{id}', [PaysController::class, 'updatePays']);
            Route::delete('/{id}', [PaysController::class, 'deletePays']);
        });


        // Routes pour les catégories plan comptable
        Route::prefix('categorie-plan-comptable')->group(function () {
            Route::get('/', [CategoriePlanComptableController::class, 'index']);
            Route::get('/{id}', [CategoriePlanComptableController::class, 'show']);
            Route::post('/', [CategoriePlanComptableController::class, 'store']);
            Route::put('/{id}', [CategoriePlanComptableController::class, 'update']);
            Route::delete('/{id}', [CategoriePlanComptableController::class, 'destroy']);
        });

        // Routes pour le plan comptable
        Route::prefix('plan-comptable')->group(function () {
            Route::get('/', [PlanComptableController::class, 'index']);
            Route::post('/', [PlanComptableController::class, 'store']);
            
            // Routes spécifiques (doivent être définies AVANT la route /{id})
            Route::get('/by-categorie-codes', [PlanComptableController::class, 'getByCategorieCodes']);
            Route::get('/niveau/{niveau}', [PlanComptableController::class, 'getByNiveau']);
            Route::get('/code/{code}', [PlanComptableController::class, 'getByCode']);
            Route::get('/code-plan-comptable/{codePlanComptable}', [PlanComptableController::class, 'getByCodePlanComptable']);
            Route::get('/code-plan-comptable-sys/{codePlanComptableSys}', [PlanComptableController::class, 'getByCodePlanComptableSys']);
            Route::get('/parents/list', [PlanComptableController::class, 'getParents']);
            Route::get('/children/list', [PlanComptableController::class, 'getChildren']);
            
            // Routes génériques (doivent être définies APRÈS les routes spécifiques)
            Route::get('/{id}', [PlanComptableController::class, 'show']);
            Route::put('/{id}', [PlanComptableController::class, 'update']);
            Route::delete('/{id}', [PlanComptableController::class, 'destroy']);
        });

        // Routes pour les instances de plans comptables
        Route::prefix('plan-comptable-instance')->group(function () {
            Route::get('/', [PlanComptableInstanceController::class, 'index']);
            Route::get('/{id}', [PlanComptableInstanceController::class, 'show']);
            Route::post('/', [PlanComptableInstanceController::class, 'store']);
            Route::put('/{id}', [PlanComptableInstanceController::class, 'update']);
            Route::delete('/{id}', [PlanComptableInstanceController::class, 'destroy']);
            
            // Routes spécifiques
            Route::get('/niveau/{niveau}', [PlanComptableInstanceController::class, 'getByNiveau']);
            Route::get('/code/{code}', [PlanComptableInstanceController::class, 'getByCode']);
            Route::get('/code-plan-comptable/{codePlanComptable}', [PlanComptableInstanceController::class, 'getByCodePlanComptable']);
            Route::get('/code-plan-comptable-sys/{codePlanComptableSys}', [PlanComptableInstanceController::class, 'getByCodePlanComptableSys']);
            Route::get('/modele/{modeleId}', [PlanComptableInstanceController::class, 'getByModele']);
            Route::get('/parents/list', [PlanComptableInstanceController::class, 'getParents']);
            Route::get('/children/list', [PlanComptableInstanceController::class, 'getChildren']);
        });

        // Routes pour les versions de plans comptables
        Route::prefix('version-plan-comptable')->group(function () {
            Route::get('/', [VersionPlanComptableController::class, 'index']);
            Route::get('/{id}', [VersionPlanComptableController::class, 'show']);
            Route::post('/', [VersionPlanComptableController::class, 'store']);
            Route::put('/{id}', [VersionPlanComptableController::class, 'update']);
            Route::delete('/{id}', [VersionPlanComptableController::class, 'destroy']);

            // Routes spécifiques
            Route::get('/name/{name}', [VersionPlanComptableController::class, 'getByName']);
            Route::get('/code-version/{code}', [VersionPlanComptableController::class, 'getByCodeVersion']);
            Route::get('/code-version-sys/{code}', [VersionPlanComptableController::class, 'getByCodeVersionSys']);
            Route::post('/search', [VersionPlanComptableController::class, 'search']);
        });

        // Routes pour les catégories tiers
        Route::prefix('categorie-tiers')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actifs', [CategorieTiersController::class, 'getActifs']);
            
            // Routes CRUD de base
            Route::get('/', [CategorieTiersController::class, 'index']);
            Route::post('/', [CategorieTiersController::class, 'store']);
            Route::get('/{id}', [CategorieTiersController::class, 'show']);
            Route::put('/{id}', [CategorieTiersController::class, 'update']);
            Route::delete('/{id}', [CategorieTiersController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [CategorieTiersController::class, 'toggleActif']);
        });

        // Routes pour les étiquettes tiers
        Route::prefix('etiquette-tiers')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actifs', [EtiquetteTiersController::class, 'getActifs']);
            
            // Routes CRUD de base
            Route::get('/', [EtiquetteTiersController::class, 'index']);
            Route::post('/', [EtiquetteTiersController::class, 'store']);
            Route::get('/{id}', [EtiquetteTiersController::class, 'show']);
            Route::put('/{id}', [EtiquetteTiersController::class, 'update']);
            Route::delete('/{id}', [EtiquetteTiersController::class, 'destroy']);
            
            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [EtiquetteTiersController::class, 'toggleActif']);
        });

        // Routes pour les factures
        Route::prefix('factures')->group(function () {
            // Routes de lecture (FactureController)
            Route::controller(FactureController::class)->group(function () {
                Route::get('/', 'index');
                Route::get('/show/{id}', 'show');
                Route::get('/filtered', 'getFacturesFiltered');
                Route::get('/clients', 'getFacturesClients');
                Route::get('/fournisseurs', 'getFacturesFournisseurs');
                Route::get('/en-attente', 'getFactureEnAttentePaiement');
                Route::get('/a-rembourse', 'getFactureARembourse');
                Route::get('/partiellement-paye', 'getFacturePartiellementPaye');
                Route::get('/paye', 'getFacturePaye');
                Route::get('/{id}/historique', 'getHistorique');

                // Route pour créer et payer une facture en une seule opération
                Route::post('/creer-et-payer', 'creerEtPayerFacture');
            });

            // Routes de création
            Route::controller(FactureCreationController::class)->group(function () {
                Route::post('/', 'store');
                Route::post('/{id}/duplicate', 'duplicate');
            });

            // Routes de modification
            Route::controller(FactureModificationController::class)->group(function () {
                Route::put('/{id}', 'update');
                Route::delete('/{id}', 'destroy');
            });

            // Routes de gestion des états
            Route::controller(FactureEtatController::class)->group(function () {
                Route::post('/{id}/validate-interne', 'validateInterne');
                Route::post('/{id}/validate-externe', 'validateExterne');
                Route::post('/{id}/annuler', 'annuler');
                Route::post('/{id}/archiver', 'archiver');
            });

            // Routes d'envoi
            Route::controller(FactureEnvoiController::class)->group(function () {
                Route::post('/{id}/envoyer-devis', 'envoyerDevis');
                Route::post('/{id}/envoyer-facture', 'envoyerFacture');
            });

            // Routes de marquage d'envoi (marquer comme envoyé sans envoyer réellement)
            Route::controller(FactureMarquageEnvoiController::class)->group(function () {
                Route::post('/{id}/marquer-envoie-devis', 'marquerEnvoieDevis');
                Route::post('/{id}/marquer-envoie-facture', 'marquerEnvoieFacture');
            });

            // Routes de conversion
            Route::controller(FactureConversionController::class)->group(function () {
                Route::post('/{id}/convert-to-facture', 'convertToFacture');
            });

            // Routes de gestion des prestations
            Route::prefix('{factureId}/prestations')->controller(FacturePrestationController::class)->group(function () {
                Route::post('/', 'store');
                Route::put('/{prestationId}', 'update');
                Route::delete('/{prestationId}', 'destroy');
            });

            // Routes de paiement
            Route::controller(FacturePaiementController::class)->group(function () {
                Route::post('/{id}/recalculate-montants', 'recalculateMontants');
                Route::post('/{id}/update-etat-paiement', 'updateEtatPaiement');
                Route::post('/{id}/marquer-paye', 'marquerPaye');
            });
        });

        // Routes pour les modèles de facture
        Route::prefix('modele-factures')->group(function () {
            Route::get('/', [ModeleFactureController::class, 'index']);
            Route::get('/active', [ModeleFactureController::class, 'getActive']);
            Route::get('/{id}', [ModeleFactureController::class, 'show']);
            Route::post('/', [ModeleFactureController::class, 'store']);
            Route::put('/{id}', [ModeleFactureController::class, 'update']);
            Route::delete('/{id}', [ModeleFactureController::class, 'destroy']);
            Route::post('/{id}/set-default', [ModeleFactureController::class, 'setDefault']);
        });

        // Route de compatibilité pour l'ancienne route facture/configuration/active
        Route::prefix('facture/configuration')->group(function () {
            Route::get('/active', [ModeleFactureController::class, 'getActive']);
        });

        // Routes pour les avoirs (routes avec segment fixe avant celles avec {id})
        Route::prefix('avoir')->group(function () {
            Route::post('/total', [AvoirController::class, 'creerAvoirTotal']);
            Route::post('/partiel', [AvoirController::class, 'creerAvoirPartiel']);
            Route::post('/note-credit', [AvoirController::class, 'creerNoteCredit']);
            Route::post('/{id}/valider', [AvoirController::class, 'validerAvoir']);
            Route::post('/{id}/rembourser', [AvoirController::class, 'rembourserAvoir']);
            Route::post('/{id}/imputer', [AvoirController::class, 'imputerAvoir']);
        });

        // Routes pour les modes de règlement
        Route::prefix('modes-reglement')->group(function () {
            Route::get('/', [ModesReglementController::class, 'index']);
            Route::get('/{id}', [ModesReglementController::class, 'show']);
            Route::post('/', [ModesReglementController::class, 'store']);
            Route::put('/{id}', [ModesReglementController::class, 'update']);
            Route::delete('/{id}', [ModesReglementController::class, 'destroy']);

            // Routes spécifiques
            Route::get('/name/{name}', [ModesReglementController::class, 'getByName']);
            Route::get('/type/{type}', [ModesReglementController::class, 'getByType']);
            Route::get('/status/{status}', [ModesReglementController::class, 'getByStatus']);
            Route::get('/stats/{id}', [ModesReglementController::class, 'getStats']);
            Route::post('/search', [ModesReglementController::class, 'search']);
        });

        // Routes pour les conditions de règlement
        Route::prefix('conditions-reglement')->group(function () {
            Route::get('/', [ConditionsReglementController::class, 'index']);
            Route::get('/{id}', [ConditionsReglementController::class, 'show']);
            Route::post('/', [ConditionsReglementController::class, 'store']);
            Route::put('/{id}', [ConditionsReglementController::class, 'update']);
            Route::delete('/{id}', [ConditionsReglementController::class, 'destroy']);

            // Routes spécifiques
            Route::get('/name/{name}', [ConditionsReglementController::class, 'getByName']);
            Route::get('/nombre-jours/{jours}', [ConditionsReglementController::class, 'getByNombreJours']);
            Route::get('/status/{status}', [ConditionsReglementController::class, 'getByStatus']);
            Route::get('/stats/{id}', [ConditionsReglementController::class, 'getStats']);
            Route::post('/search', [ConditionsReglementController::class, 'search']);
        });

        // Routes pour le lettrage comptable
        Route::prefix('lettrage')->group(function () {
            Route::get('/', [LettrageController::class, 'index']);
            Route::post('/automatique', [LettrageController::class, 'lettrerAutomatiquement']);
            Route::post('/manuel', [LettrageController::class, 'lettrerManuellement']);
            Route::get('/{id}', [LettrageController::class, 'show']);
            Route::post('/{id}/valider', [LettrageController::class, 'valider']);
            Route::post('/{id}/devalider', [LettrageController::class, 'devalider']);
            Route::post('/{id}/delettrer', [LettrageController::class, 'delettrer']);
            Route::get('/{id}/export', [LettrageController::class, 'export']);
            
            // Routes pour les rapports
            Route::prefix('rapports')->group(function () {
                Route::get('/statistiques', [LettrageRapportController::class, 'statistiques']);
                Route::get('/par-tiers', [LettrageRapportController::class, 'parTiers']);
                Route::get('/par-compte', [LettrageRapportController::class, 'parCompte']);
                Route::get('/ecritures-non-lettrees', [LettrageRapportController::class, 'ecrituresNonLettrees']);
            });
        });

        // Routes pour les acomptes
        Route::prefix('acomptes')->group(function () {
            Route::get('/', [AcompteController::class, 'index']);
            Route::post('/client', [AcompteController::class, 'enregistrerAcompteClient']);
            Route::post('/fournisseur', [AcompteController::class, 'enregistrerAcompteFournisseur']);
            Route::post('/imputer', [AcompteController::class, 'imputerAcompte']);
            Route::post('/payer-facture', [AcompteController::class, 'payerFactureParAcompte']);
            Route::get('/disponibles/{tiersId}', [AcompteController::class, 'getAcomptesDisponibles']);
            Route::get('/{id}', [AcompteController::class, 'show']);
            Route::get('/{id}/historique', [AcompteController::class, 'getHistoriqueImputations']);
            Route::post('/imputations/{id}/annuler', [AcompteController::class, 'annulerImputation']);
        });

        // Routes pour la réconciliation
        Route::prefix('reconciliation')->group(function () {
            Route::get('/tiers-avec-ecritures', [ReconciliationController::class, 'getTiersAvecEcritures']);
            Route::get('/comptes-by-tiers/{tiersId}', [ReconciliationController::class, 'getComptesByTiers']);
        });

        // Routes pour les moyens de paiement
        Route::prefix('moyen-paiement')->group(function () {
            Route::get('/', [MoyenPaiementController::class, 'index']);
            Route::get('/{id}', [MoyenPaiementController::class, 'show']);
            Route::post('/', [MoyenPaiementController::class, 'store']);
            Route::put('/{id}', [MoyenPaiementController::class, 'update']);
            Route::delete('/{id}', [MoyenPaiementController::class, 'destroy']);

            // Routes spécifiques
            Route::get('/name/{name}', [MoyenPaiementController::class, 'getByName']);
            Route::get('/status/{status}', [MoyenPaiementController::class, 'getByStatus']);
            Route::get('/stats/{id}', [MoyenPaiementController::class, 'getStats']);
            Route::post('/search', [MoyenPaiementController::class, 'search']);
        });

        // Routes pour les paiements
        Route::prefix('paiements')->group(function () {
            // Route pour récupérer les paiements avec filtres et pagination
            Route::get('/', [PaiementController::class, 'get']);
            
            // Route pour récupérer un paiement spécifique
            Route::get('/{id}', [PaiementController::class, 'show']);
        });

        // Routes pour les articles (référentiels)
        Route::prefix('referentiels/articles')->group(function () {
            Route::get('/', [ArticleController::class, 'index']); // Retourne les prestations de type ARTICLE
            Route::post('/', [ArticleController::class, 'store']);
            
            // Routes spécifiques aux articles (AVANT les routes avec {id})
            Route::get('/actifs', [ArticleController::class, 'getActiveArticles']);
            Route::get('/category/{categoryId}', [ArticleController::class, 'getByCategory']);
            Route::get('/type-usage/{typeUsage}', [ArticleController::class, 'getByTypeUsage']);
            
            // Routes avec {id} en dernier
            Route::get('/{id}', [ArticleController::class, 'show']);
            Route::put('/{id}', [ArticleController::class, 'update']);
            Route::patch('/{id}/toggle-actif', [ArticleController::class, 'toggleActif']);
            Route::post('/{id}/toggle-actif', [ArticleController::class, 'toggleActif']); // Support POST aussi pour compatibilité
            Route::delete('/{id}', [ArticleController::class, 'destroy']);
        });

        // Routes pour les services (référentiels)
        Route::prefix('referentiels/services')->group(function () {
            Route::get('/', [ServiceController::class, 'index']); // Retourne les prestations de type SERVICE
        });

        // Routes pour les catégories (référentiels)
        Route::prefix('referentiels/categories-articles')->group(function () {
            Route::get('/', [CategoriePrestationController::class, 'getCategoriesByTypeArticle']); // Retourne les catégories de type ARTICLE
        });

        Route::prefix('referentiels/categories-services')->group(function () {
            Route::get('/', [CategoriePrestationController::class, 'getCategoriesByTypeService']); // Retourne les catégories de type SERVICE
        });

        // Routes pour les écritures comptables d'achat
        Route::prefix('achats-ecritures')->controller(AchatEcritureController::class)->group(function () {
            Route::post('/credit/facture/{factureId}', 'genererEcritureFactureCredit');
            Route::post('/credit/decaissement/{paiementId}', 'genererEcritureDecaissementCredit');
            Route::post('/comptant', 'genererEcritureComptant');
            Route::post('/acompte/decaissement', 'genererEcritureDecaissementAcompte');
            Route::post('/avoir/imputation', 'genererEcritureImputationAvoir');
            Route::post('/avoir/{avoirId}/remboursement', 'genererEcritureRemboursementAvoir');
            Route::post('/avoir/{avoirId}', 'genererEcritureAvoir');
            Route::post('/intracommunautaire/facture/{factureId}', 'genererEcritureFactureIntracommunautaire');
        });

        // Routes pour les écritures comptables de vente
        Route::prefix('ventes-ecritures')->controller(VenteEcritureController::class)->group(function () {
            Route::post('/credit/facture/{factureId}', 'genererEcritureFactureCredit');
            Route::post('/credit/encaissement/{paiementId}', 'genererEcritureEncaissementCredit');
            Route::post('/comptant', 'genererEcritureComptant');
            Route::post('/acompte/encaissement', 'genererEcritureEncaissementAcompte');
            Route::post('/avoir/imputation', 'genererEcritureImputationAvoir');
            Route::post('/avoir/{avoirId}/remboursement', 'genererEcritureRemboursementAvoir');
            Route::post('/avoir/{avoirId}', 'genererEcritureAvoir');
            Route::post('/intracommunautaire/facture/{factureId}', 'genererEcritureFactureIntracommunautaire');
        });

        // Routes pour les pièces comptables (écritures comptables)
        Route::prefix('pieces-comptables')->group(function () {
            Route::get('/', [EcritureComptableController::class, 'index']);
            Route::get('/{id}', [EcritureComptableController::class, 'show']);
        });

        // Routes pour la Balance Générale
        Route::prefix('balance-generale')->group(function () {
            Route::get('/', [BalanceGeneraleController::class, 'generer']);
        });

        // Routes pour le Grand Livre Général
        Route::prefix('grand-livre')->group(function () {
            Route::get('/', [GrandLivreController::class, 'generer']);
        });

        // Routes pour le Grand Livre Auxiliaire
        Route::prefix('grand-livre-auxiliaire')->group(function () {
            Route::get('/', [GrandLivreAuxiliaireController::class, 'generer']);
        });

        // Routes pour le Compte de Résultat
        Route::prefix('compte-resultat')->group(function () {
            Route::get('/', [CompteResultatController::class, 'generer']);
        });

        // Routes pour le Bilan
        Route::prefix('bilan')->group(function () {
            Route::get('/', [BilanController::class, 'generer']);
        });

        // Routes pour les immobilisations
        Route::prefix('immobilisations')->group(function () {
            Route::get('/',    [ImmobilisationController::class, 'index']);
            Route::post('/',   [ImmobilisationController::class, 'store']);
            Route::get('/{id}', [ImmobilisationController::class, 'show']);
            Route::put('/{id}', [ImmobilisationController::class, 'update']);
            Route::delete('/{id}', [ImmobilisationController::class, 'destroy']);
            Route::get('/{id}/plan-amortissement', [ImmobilisationController::class, 'planAmortissement']);
            Route::post('/{id}/generer-dotation',  [ImmobilisationController::class, 'genererDotation']);
        });

        // Routes pour les régularisations périodiques
        Route::prefix('regularisations')->group(function () {
            Route::get('/contexte',          [RegularisationsPeriodiqueController::class, 'contexte']);
            Route::post('/cca',              [RegularisationsPeriodiqueController::class, 'cca']);
            Route::post('/pca',              [RegularisationsPeriodiqueController::class, 'pca']);
            Route::post('/charges-a-payer',  [RegularisationsPeriodiqueController::class, 'chargesAPayer']);
            Route::post('/produits-a-recevoir', [RegularisationsPeriodiqueController::class, 'produitsARecevoir']);
        });

        // Routes pour la piste d'audit
        Route::prefix('piste-audit')->group(function () {
            Route::get('/', [PisteAuditController::class, 'generer']);
        });

        // Routes pour le contrôle des comptes
        Route::prefix('controle-comptes')->group(function () {
            Route::get('/', [ControleComptesController::class, 'verifier']);
        });

        // Routes pour la déclaration TVA
        Route::prefix('declaration-tva')->group(function () {
            Route::get('/', [DeclarationTvaController::class, 'generer']);
        });

        // Routes pour la balance âgée
        Route::prefix('balance-agee')->group(function () {
            Route::get('/', [BalanceAgeeController::class, 'generer']);
            Route::get('/tiers/{tiersId}', [BalanceAgeeController::class, 'detailTiers']);
        });

        // Routes pour le tableau de trésorerie
        Route::prefix('tableau-tresorerie')->group(function () {
            Route::get('/', [TableauTresorerieController::class, 'generer']);
        });

        // Routes pour le rapprochement bancaire
        Route::prefix('rapprochements-bancaires')->group(function () {
            Route::get('/',    [RapprochementBancaireController::class, 'index']);
            Route::post('/',   [RapprochementBancaireController::class, 'store']);
            Route::get('/{id}',    [RapprochementBancaireController::class, 'show']);
            Route::put('/{id}',    [RapprochementBancaireController::class, 'update']);
            Route::delete('/{id}', [RapprochementBancaireController::class, 'destroy']);
            Route::get('/{id}/ecritures',                         [RapprochementBancaireController::class, 'ecritures']);
            Route::post('/{releveId}/pointer/{ecritureId}',       [RapprochementBancaireController::class, 'pointer']);
            Route::delete('/{releveId}/pointer/{ecritureId}',     [RapprochementBancaireController::class, 'deposerPointage']);
            Route::post('/{id}/valider',   [RapprochementBancaireController::class, 'valider']);
            Route::post('/{id}/devalider', [RapprochementBancaireController::class, 'devalider']);
        });
    });
});
