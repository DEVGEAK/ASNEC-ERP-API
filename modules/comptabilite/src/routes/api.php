<?php

use Asnec\Comptabilite\App\Http\Controllers\StatutJuridiqueController;
use Asnec\Comptabilite\App\Http\Controllers\DeviseController;
use Asnec\Comptabilite\App\Http\Controllers\EntrepriseController;
use Asnec\Comptabilite\App\Http\Controllers\DocumentEntrepriseController;
use Asnec\Comptabilite\App\Http\Controllers\ExerciceComptableController;
use Asnec\Comptabilite\App\Http\Controllers\JournalComptableController;
use Asnec\Comptabilite\App\Http\Controllers\TauxTvaController;
use Asnec\Comptabilite\App\Http\Controllers\RegimeTvaController;
use Asnec\Comptabilite\App\Http\Controllers\PositionFiscaleController;
use Asnec\Comptabilite\App\Http\Controllers\DeclarationTvaController;
use Asnec\Comptabilite\App\Http\Controllers\TaxeSpecifiqueController;
use Asnec\Comptabilite\App\Http\Controllers\BanqueController;
use Asnec\Comptabilite\App\Http\Controllers\CompteBancaireController;
use Asnec\Comptabilite\App\Http\Controllers\CaisseController;
use Asnec\Comptabilite\App\Http\Controllers\TypeTaxeController;
use Asnec\Comptabilite\App\Http\Controllers\TaxeController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/comptabilite")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        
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

        // Routes pour les entreprises
        Route::prefix('entreprises')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/actives', [EntrepriseController::class, 'getActives']);

            // Routes CRUD de base
            Route::get('/', [EntrepriseController::class, 'index']);
            Route::post('/', [EntrepriseController::class, 'store']);
            Route::get('/{id}', [EntrepriseController::class, 'show']);
            Route::put('/{id}', [EntrepriseController::class, 'update']);
            Route::delete('/{id}', [EntrepriseController::class, 'destroy']);

            // Route pour toggle actif
            Route::post('/{id}/toggle-actif', [EntrepriseController::class, 'toggleActif']);
        });

        // Routes pour les documents d'entreprise
        Route::prefix('documents-entreprise')->group(function () {
            Route::get('/', [DocumentEntrepriseController::class, 'index']);
            Route::post('/', [DocumentEntrepriseController::class, 'store']);
            Route::get('/{id}', [DocumentEntrepriseController::class, 'show']);
            Route::put('/{id}', [DocumentEntrepriseController::class, 'update']);
            Route::delete('/{id}', [DocumentEntrepriseController::class, 'destroy']);
            Route::get('/{id}/download', [DocumentEntrepriseController::class, 'download']);
        });

        // Routes pour les exercices comptables
        Route::prefix('exercices-comptables')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::post('/{id}/cloturer', [ExerciceComptableController::class, 'cloturer']);
            Route::post('/{id}/ouvrir', [ExerciceComptableController::class, 'ouvrir']);
            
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

        // Routes pour les déclarations TVA
        Route::prefix('declarations-tva')->group(function () {
            // Routes spécifiques AVANT les routes avec {id}
            Route::get('/statut/{statut}', [DeclarationTvaController::class, 'byStatut']);
            Route::get('/entreprise/{entrepriseId}', [DeclarationTvaController::class, 'byEntreprise']);
            Route::get('/exercice/{exerciceId}', [DeclarationTvaController::class, 'byExercice']);

            // Routes CRUD de base
            Route::get('/', [DeclarationTvaController::class, 'index']);
            Route::post('/', [DeclarationTvaController::class, 'store']);
            Route::get('/{id}', [DeclarationTvaController::class, 'show']);
            Route::put('/{id}', [DeclarationTvaController::class, 'update']);
            Route::delete('/{id}', [DeclarationTvaController::class, 'destroy']);

            // Routes de workflow
            Route::post('/{id}/valider', [DeclarationTvaController::class, 'valider']);
            Route::post('/{id}/teledeclarer', [DeclarationTvaController::class, 'teledeclarer']);
            Route::post('/{id}/marquer-payee', [DeclarationTvaController::class, 'marquerPayee']);
            Route::post('/{id}/calculer-montants', [DeclarationTvaController::class, 'calculerMontants']);
            Route::get('/{id}/generer-pdf', [DeclarationTvaController::class, 'genererPdf']);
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

    });
});
