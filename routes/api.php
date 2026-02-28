<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\Api\ParametreStructureController;
use App\Http\Controllers\Api\TypeCompteBancaireController;
use App\Http\Controllers\Api\TypePrestationComptableController;
use App\Http\Controllers\AppNotificationController;
use App\Http\Controllers\Authentification\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['cors'])->group(function () {
    Route::post('authentification/web', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

        Route::prefix('notifications')->group(function () {
            Route::get('/', [AppNotificationController::class, 'index']);
            Route::get('/count', [AppNotificationController::class, 'count']);
            Route::get('/stream', [AppNotificationController::class, 'stream']);
            Route::put('/lu-tout', [AppNotificationController::class, 'marquerToutLu']);
            Route::put('/{id}/lu', [AppNotificationController::class, 'marquerLu']);
            Route::delete('/{id}', [AppNotificationController::class, 'destroy']);
        });

        Route::apiResource('type-compte-bancaires', TypeCompteBancaireController::class);

        Route::apiResource('types-prestations-comptables', TypePrestationComptableController::class);
        Route::get('types-prestations-comptables-plans', [TypePrestationComptableController::class, 'getPlanComptables']);

        Route::apiResource('parametre-structure', ParametreStructureController::class);
        Route::get('parametre-structure-options', [ParametreStructureController::class, 'getOptions']);

        Route::prefix('agents')->group(function () {
            Route::get('/', [AgentController::class, 'getAllAgents']);
            Route::get('/{id}', [AgentController::class, 'getAgent']);
            Route::post('/', [AgentController::class, 'createAgent']);
            Route::put('/{id}', [AgentController::class, 'updateAgent']);
            Route::delete('/{id}', [AgentController::class, 'deleteAgent']);
        });
    });
});
