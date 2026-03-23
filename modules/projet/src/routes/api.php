<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/projet')
    ->middleware(['cors'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            // Définir vos routes ici
            // Route::get('/',            [ProjetController::class, 'index']);
            // Route::get('/show/{id}',   [ProjetController::class, 'show']);
            // Route::post('/create',     [ProjetController::class, 'store']);
            // Route::put('/update/{id}', [ProjetController::class, 'update']);
            // Route::delete('/delete/{id}', [ProjetController::class, 'destroy']);
        });
    });