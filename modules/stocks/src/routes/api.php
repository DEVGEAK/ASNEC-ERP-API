<?php
use Illuminate\Support\Facades\Route;
use Asnec\Stocks\App\Http\Controllers\ExpressionBesoinController;

Route::prefix("api/v1/stocks")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        // Routes pour les expressions de besoin
        Route::prefix('expression-besoins')->group(function () {
            // CRUD de base
            Route::get('/', [ExpressionBesoinController::class, 'index']);
            Route::post('/', [ExpressionBesoinController::class, 'store']);
            Route::get('/{id}', [ExpressionBesoinController::class, 'show']);
            Route::put('/{id}', [ExpressionBesoinController::class, 'update']);
            Route::delete('/{id}', [ExpressionBesoinController::class, 'destroy']);

            // Routes par statut
            Route::get('/statut/{statut}', [ExpressionBesoinController::class, 'getByStatut']);
            Route::get('/brouillons', [ExpressionBesoinController::class, 'getBrouillons']);
            Route::get('/validees', [ExpressionBesoinController::class, 'getValidated']);
            Route::get('/approuvees', [ExpressionBesoinController::class, 'getApproved']);

            // Routes par priorité
            Route::get('/priorite/{priorite}', [ExpressionBesoinController::class, 'getByPriorite']);

            // Routes par demandeur et département
            Route::get('/demandeur/{demandeurId}', [ExpressionBesoinController::class, 'getByDemandeur']);
            Route::get('/departement/{departementId}', [ExpressionBesoinController::class, 'getByDepartement']);

            // Actions de workflow
            Route::post('/{id}/validate', [ExpressionBesoinController::class, 'validate']);
            Route::post('/{id}/approve', [ExpressionBesoinController::class, 'approve']);
            Route::post('/{id}/reject', [ExpressionBesoinController::class, 'reject']);
        });

    });
});

