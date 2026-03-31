<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\Api\ParametreStructureController;
use App\Http\Controllers\Api\TypeCompteBancaireController;
use App\Http\Controllers\Api\TypePrestationComptableController;
use App\Http\Controllers\Authentification\AuthController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

// Broadcasting auth — canaux privés et de présence (Reverb)
Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
    return Broadcast::auth($request);
})->middleware(['cors', 'resolve.tenant', 'auth:api', 'check.token.expiration']);

Route::prefix('v1')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::post('authentification/web', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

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
