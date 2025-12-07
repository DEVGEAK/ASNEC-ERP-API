<?php
use Illuminate\Support\Facades\Route;
use Asnec\Budget\App\Http\Controllers\PlanComptableController;
use Asnec\Budget\App\Http\Controllers\VersionPlanComptableController;
use Asnec\Budget\App\Http\Controllers\CategoriePlanComptableController;
use Asnec\Budget\App\Http\Controllers\ExercicesController;

Route::prefix("api/v1/budget")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        // Routes pour le plan comptable
        Route::prefix('plan-comptable')->group(function () {
            Route::get('/', [PlanComptableController::class, 'index']);
            Route::get('/{id}', [PlanComptableController::class, 'show']);
            Route::post('/', [PlanComptableController::class, 'store']);
            Route::put('/{id}', [PlanComptableController::class, 'update']);
            Route::delete('/{id}', [PlanComptableController::class, 'destroy']);
            
            // Routes spécifiques
            Route::get('/niveau/{niveau}', [PlanComptableController::class, 'getByNiveau']);
            Route::get('/code/{code}', [PlanComptableController::class, 'getByCode']);
            Route::get('/code-plan-comptable/{codePlanComptable}', [PlanComptableController::class, 'getByCodePlanComptable']);
            Route::get('/code-plan-comptable-sys/{codePlanComptableSys}', [PlanComptableController::class, 'getByCodePlanComptableSys']);
            Route::get('/parents/list', [PlanComptableController::class, 'getParents']);
            Route::get('/children/list', [PlanComptableController::class, 'getChildren']);
        });

        // Routes pour les catégories de plans comptables
        Route::prefix('categorie-plan-comptable')->group(function () {
            Route::get('/', [CategoriePlanComptableController::class, 'index']);
            Route::get('/{id}', [CategoriePlanComptableController::class, 'show']);
            Route::post('/', [CategoriePlanComptableController::class, 'store']);
            Route::put('/{id}', [CategoriePlanComptableController::class, 'update']);
            Route::delete('/{id}', [CategoriePlanComptableController::class, 'destroy']);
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

        // Routes pour les exercices
        Route::prefix('exercices')->group(function () {
            Route::get('/', [ExercicesController::class, 'index']);
            Route::get('/{id}', [ExercicesController::class, 'show']);
            Route::post('/', [ExercicesController::class, 'store']);
            Route::put('/{id}', [ExercicesController::class, 'update']);
            Route::delete('/{id}', [ExercicesController::class, 'destroy']);

            // Routes spécifiques
            Route::get('/name/{name}', [ExercicesController::class, 'getByName']);
            Route::get('/statut/{statut}', [ExercicesController::class, 'getByStatut']);
            Route::get('/stats/{id}', [ExercicesController::class, 'getStats']);
            Route::post('/search', [ExercicesController::class, 'search']);
        });

    });
});

