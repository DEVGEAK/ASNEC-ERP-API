<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/courrier')
    ->middleware(['cors'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            // Définir vos routes ici
            // Route::get('/',            [CourrierController::class, 'index']);
            // Route::get('/show/{id}',   [CourrierController::class, 'show']);
            // Route::post('/create',     [CourrierController::class, 'store']);
            // Route::put('/update/{id}', [CourrierController::class, 'update']);
            // Route::delete('/delete/{id}', [CourrierController::class, 'destroy']);
        });
    });