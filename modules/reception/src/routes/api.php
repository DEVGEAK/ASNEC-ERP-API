<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/reception')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            // Définir vos routes ici
            // Route::get('/',            [ReceptionController::class, 'index']);
            // Route::get('/show/{id}',   [ReceptionController::class, 'show']);
            // Route::post('/create',     [ReceptionController::class, 'store']);
            // Route::put('/update/{id}', [ReceptionController::class, 'update']);
            // Route::delete('/delete/{id}', [ReceptionController::class, 'destroy']);
        });
    });