<?php
use Illuminate\Support\Facades\Route;
use Asnec\Budget\App\Http\Controllers\PlanComptableController;
use Asnec\Budget\App\Http\Controllers\VersionPlanComptableController;
use Asnec\Budget\App\Http\Controllers\CategoriePlanComptableController;
use Asnec\Budget\App\Http\Controllers\ExercicesController;
use Asnec\Budget\App\Http\Controllers\ModesReglementController;
use Asnec\Budget\App\Http\Controllers\ConditionsReglementController;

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
    });
});

