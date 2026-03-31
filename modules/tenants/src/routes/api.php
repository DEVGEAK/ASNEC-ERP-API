<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/tenants')
    ->middleware(['cors'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            // Définir vos routes ici
            // Route::get('/',            [TenantsController::class, 'index']);
            // Route::get('/show/{id}',   [TenantsController::class, 'show']);
            // Route::post('/create',     [TenantsController::class, 'store']);
            // Route::put('/update/{id}', [TenantsController::class, 'update']);
            // Route::delete('/delete/{id}', [TenantsController::class, 'destroy']);
        });
    });