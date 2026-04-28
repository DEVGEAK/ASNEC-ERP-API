<?php

use Asnec\Settings\App\Http\Controllers\EntrepriseController;
use Asnec\Settings\App\Http\Controllers\DocumentEntrepriseController;
use Asnec\Settings\App\Http\Controllers\FactureTemplateController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/settings')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::middleware(['check.token.expiration'])->group(function () {

        // Routes pour les entreprises
        Route::prefix('entreprises')->group(function () {
            Route::get('/actives', [EntrepriseController::class, 'getActives']);

            Route::get('/', [EntrepriseController::class, 'index']);
            Route::post('/', [EntrepriseController::class, 'store']);
            Route::get('/{id}', [EntrepriseController::class, 'show']);
            Route::put('/{id}', [EntrepriseController::class, 'update']);
            Route::delete('/{id}', [EntrepriseController::class, 'destroy']);

            Route::post('/{id}/toggle-actif', [EntrepriseController::class, 'toggleActif']);
            Route::post('/{id}/logo',         [EntrepriseController::class, 'uploadLogo']);
        });

        // Template de facture — preview HTML + sauvegarde
        Route::prefix('facture-template')->group(function () {
            Route::post('/preview', [FactureTemplateController::class, 'preview']);
            Route::post('/save',    [FactureTemplateController::class, 'save']);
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
    });
});
