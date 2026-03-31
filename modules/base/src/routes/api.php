<?php

use Asnec\Base\App\Http\Controllers\EquipeController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/base')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {

            Route::prefix('equipes')->group(function () {
                Route::get('/',                                     [EquipeController::class, 'index']);
                Route::get('/{id}',                                 [EquipeController::class, 'show']);
                Route::post('/',                                    [EquipeController::class, 'store']);
                Route::put('/{id}',                                 [EquipeController::class, 'update']);
                Route::delete('/{id}',                              [EquipeController::class, 'destroy']);
                Route::post('/{id}/agents',                         [EquipeController::class, 'assignAgents']);
                Route::delete('/{equipeId}/agents/{agentId}',       [EquipeController::class, 'removeAgent']);
                Route::get('/{id}/agents',                          [EquipeController::class, 'getAgents']);
                Route::put('/{id}/toggle-status',                   [EquipeController::class, 'toggleStatus']);
            });

        });
    });