<?php

use Illuminate\Support\Facades\Route;
use Asnec\Depenses\App\Http\Controllers\ExpressionBesoinController;
use Asnec\Depenses\App\Http\Controllers\WorkflowDocumentController;
use Asnec\Depenses\App\Http\Controllers\BonEngagementController;
use Asnec\Depenses\App\Http\Controllers\LiquidationController;
use Asnec\Depenses\App\Http\Controllers\MandatController;
use Asnec\Depenses\App\Http\Controllers\BonCaisseController;
use Asnec\Depenses\App\Http\Controllers\WorkflowEngagementController;
use Asnec\Depenses\App\Http\Controllers\BonCommandeController;
use Asnec\Depenses\App\Http\Controllers\ProgrammationMandatController;
use Asnec\Depenses\App\Http\Controllers\PaiementController;

Route::prefix("api/v1/depenses")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        Route::prefix('expression-besoins')->group(function () {
            Route::get('/', [ExpressionBesoinController::class, 'index']);
            Route::get('/en-cours-traitement', [ExpressionBesoinController::class, 'getExpressionsByWorkflowStatus']);
            Route::get('/validate', [ExpressionBesoinController::class, 'getExpressionValidate']);
            Route::post('/archived', [ExpressionBesoinController::class, 'getArchived']);
            Route::get('/status/{status}', [ExpressionBesoinController::class, 'index']);
            Route::post('/', [ExpressionBesoinController::class, 'store']);
            Route::post('/{id}/valider', [ExpressionBesoinController::class, 'valider']);
            Route::get('/{id}', [ExpressionBesoinController::class, 'show']);
            Route::put('/{id}', [ExpressionBesoinController::class, 'update']);
            Route::delete('/{id}', [ExpressionBesoinController::class, 'destroy']);
            Route::post('/{id}/toggle-archive', [ExpressionBesoinController::class, 'toggleArchive']);
        });

        // Routes pour les bons de commande
        Route::prefix('bons-commandes')->group(function () {
            Route::get('/', [BonCommandeController::class, 'index']);
            Route::get('/received', [BonCommandeController::class, 'listeBonCommandesRecu']);
            Route::post('/', [BonCommandeController::class, 'store']);
            Route::get('/{id}', [BonCommandeController::class, 'show']);
            Route::put('/{id}', [BonCommandeController::class, 'update']);
            Route::delete('/{id}', [BonCommandeController::class, 'destroy']);
            Route::post('/{id}/valider', [BonCommandeController::class, 'valider']);
            Route::post('/associer-ligne-budgetaire', [BonCommandeController::class, 'associerLigneBudgetaire']);
        });

        // Routes pour le workflow des documents
        Route::prefix('workflow')->group(function () {
            Route::post('/share', [WorkflowDocumentController::class, 'share']);
            Route::post('/share-dlp', [WorkflowDocumentController::class, 'shareDLP']);
            Route::post('/share-def', [WorkflowDocumentController::class, 'shareDEF']);
            Route::post('/share-dcb', [WorkflowDocumentController::class, 'shareDCB']);
            Route::post('/share-dg', [WorkflowDocumentController::class, 'shareDG']);
            Route::post('/sign-dg', [WorkflowDocumentController::class, 'signDocumentDG']);
            Route::post('/{id}/reject', [WorkflowDocumentController::class, 'reject']);
        });

        Route::prefix('bons-engagements')->group(function () {
            Route::get('/', [BonEngagementController::class, 'index']);
            Route::get('/by-department', [BonEngagementController::class, 'getBonEngagementsByDepartmentId']);
            Route::get('/final-validation', [BonEngagementController::class, 'getBonEngagementsFinalValidation']);
            Route::post('/', [BonEngagementController::class, 'store']);
            Route::get('/{id}', [BonEngagementController::class, 'show']);
            Route::put('/{id}', [BonEngagementController::class, 'update']);
            Route::delete('/{id}', [BonEngagementController::class, 'destroy']);
            Route::post('/{id}/valider', [BonEngagementController::class, 'valider']);
            Route::post('/{id}/rejeter', [BonEngagementController::class, 'rejeter']);
            Route::post('/{id}/final-validation', [BonEngagementController::class, 'finalValidation']);
            Route::post('/{id}/archiver', [BonEngagementController::class, 'archiver']);
            Route::post('/{id}/desarchiver', [BonEngagementController::class, 'desarchiver']);
        });

        // Routes pour les liquidations
        Route::prefix('liquidations')->group(function () {
            Route::prefix('receptions-commandes')->group(function () {
                Route::get('/', [LiquidationController::class, 'index']);
                Route::get('/department', [LiquidationController::class, 'getLiquidationsByDepartmentId']);
                Route::post('/', [LiquidationController::class, 'store']);
                Route::get('/{id}', [LiquidationController::class, 'show']);
                Route::put('/{id}', [LiquidationController::class, 'update']);
                Route::delete('/{id}', [LiquidationController::class, 'destroy']);
                Route::post('/{id}/valider', [LiquidationController::class, 'valider']);
                Route::post('/{id}/rejeter', [LiquidationController::class, 'rejeter']);
            });
        });

        // Routes pour les mandats
        Route::prefix('mandats')->group(function () {
            Route::get('/', [MandatController::class, 'index']);
            Route::get('/department', [MandatController::class, 'getMandatsByDepartmentId']);
            Route::get('/received', [MandatController::class, 'getMandatsReceive']);
            Route::post('/', [MandatController::class, 'store']);
            Route::get('/{id}', [MandatController::class, 'show']);
            Route::put('/{id}', [MandatController::class, 'update']);
            Route::delete('/{id}', [MandatController::class, 'destroy']);
            Route::post('/{id}/valider', [MandatController::class, 'valider']);
            Route::post('/{id}/rejeter', [MandatController::class, 'rejeter']);
            Route::post('/{id}/traitement-depense', [MandatController::class, 'traitementDepense']);

            // Routes pour les programmations de mandats
            Route::prefix('{mandat_id}/programmations')->group(function () {
                Route::get('/', [ProgrammationMandatController::class, 'getByMandatId']);
                Route::post('/', [ProgrammationMandatController::class, 'store']);
                Route::get('/{id}', [ProgrammationMandatController::class, 'show']);
                Route::put('/{id}', [ProgrammationMandatController::class, 'update']);
                Route::delete('/{id}', [ProgrammationMandatController::class, 'destroy']);
                Route::post('/{id}/status', [ProgrammationMandatController::class, 'updateStatus']);
            });

            // Routes pour le workflow des mandats
            Route::post('share-to-dcb', [WorkflowDocumentController::class, 'shareMandatToDCB']);
            Route::post('share-to-dg', [WorkflowDocumentController::class, 'shareMandatToDG']);
            Route::post('share-to-agent-comptable', [WorkflowDocumentController::class, 'shareMandatToAgentComptable']);
            Route::post('share-to-service-depenses', [WorkflowDocumentController::class, 'shareMandatToServiceDepenses']);
            Route::post('share-to-service-fonds-valeurs', [WorkflowDocumentController::class, 'shareMandatToServiceFondsEtValeurs']);
            Route::post('sign-by-dg', [WorkflowDocumentController::class, 'signMandatDG']);
            Route::post('/{id}/reject', [WorkflowDocumentController::class, 'rejectMandatDepense']);
        });

        // Routes pour les bons de caisse
        Route::prefix('paiements')->group(function () {
            Route::get('/', [PaiementController::class, 'index']);
            Route::post('/', [PaiementController::class, 'store']);
            Route::get('/{id}', [PaiementController::class, 'show']);
            Route::put('/{id}', [PaiementController::class, 'update']);
            Route::delete('/{id}', [PaiementController::class, 'destroy']);
        });
        Route::prefix('bons-caisses')->group(function () {
            Route::get('/', [BonCaisseController::class, 'index']);
            Route::get('/department', [BonCaisseController::class, 'getBonCaissesByDepartmentId']);
            Route::post('/', [BonCaisseController::class, 'store']);
            Route::get('/{id}', [BonCaisseController::class, 'show']);
            Route::put('/{id}', [BonCaisseController::class, 'update']);
            Route::delete('/{id}', [BonCaisseController::class, 'destroy']);
            Route::post('/{id}/valider', [BonCaisseController::class, 'valider']);
            Route::post('/{id}/rejeter', [BonCaisseController::class, 'rejeter']);
            Route::post('/{id}/traitement', [BonCaisseController::class, 'traitementBonCaisse']);
        });
    });
});


