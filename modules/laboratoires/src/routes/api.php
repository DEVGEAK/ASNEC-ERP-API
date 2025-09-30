<?php

use Asnec\Laboratoires\App\Http\Controllers\TypePrelevementController;
use Asnec\Laboratoires\App\Http\Controllers\ExamenTypePrelevementContenantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes pour le module Laboratoires
|--------------------------------------------------------------------------
|
| Ici vous pouvez enregistrer les routes API pour votre module.
| Ces routes sont chargées par le ServiceProvider et sont automatiquement
| assignées au middleware "api" group.
|
*/

// Routes pour le module laboratoires
Route::prefix("api/v1/laboratoires")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        // Routes CRUD pour les types de prélèvement
        Route::prefix('type-prelevements')->group(function () {
            Route::get('/', [TypePrelevementController::class, 'getAllTypePrelevements']);
            Route::get('/actifs', [TypePrelevementController::class, 'getActifTypePrelevements']);
            Route::get('/{id}', [TypePrelevementController::class, 'getTypePrelevementById']);
            Route::post('/', [TypePrelevementController::class, 'storeTypePrelevement']);
            Route::put('/{id}', [TypePrelevementController::class, 'updateTypePrelevement']);
            Route::delete('/{id}', [TypePrelevementController::class, 'destroyTypePrelevement']);
            Route::patch('/{id}/restore', [TypePrelevementController::class, 'restoreTypePrelevement']);
            Route::patch('/{id}/toggle-actif', [TypePrelevementController::class, 'toggleActif']);
        });

        // Routes CRUD pour les configurations examen-type-prélèvement-contenant
        Route::prefix('examen-type-prelevement-contenant')->group(function () {
            // Routes CRUD de base
            Route::get('/', [ExamenTypePrelevementContenantController::class, 'index']);
            Route::get('/{id}', [ExamenTypePrelevementContenantController::class, 'show']);
            Route::post('/', [ExamenTypePrelevementContenantController::class, 'store']);
            Route::put('/{id}', [ExamenTypePrelevementContenantController::class, 'update']);
            Route::delete('/{id}', [ExamenTypePrelevementContenantController::class, 'destroy']);

            // Routes spéciales
            Route::patch('/{id}/restore', [ExamenTypePrelevementContenantController::class, 'restore']);
            Route::get('/examen/{examenId}', [ExamenTypePrelevementContenantController::class, 'getByExamen']);
            Route::patch('/examen/{examenId}/reorder-priorities', [ExamenTypePrelevementContenantController::class, 'reorderPriorities']);
            Route::post('/duplicate-configurations', [ExamenTypePrelevementContenantController::class, 'duplicateConfigurations']);
        });

        // Autres routes du module laboratoires peuvent être ajoutées ici
        // Exemple pour les examens futurs:
        // Route::prefix('examens')->group(function () {
        //     Route::get('/', [ExamenController::class, 'index']);
        //     // ...
        // });

        // Exemple pour les prélèvements futurs:
        // Route::prefix('prelevements')->group(function () {
        //     Route::get('/', [PrelevementController::class, 'index']);
        //     // ...
        // });
    });
});