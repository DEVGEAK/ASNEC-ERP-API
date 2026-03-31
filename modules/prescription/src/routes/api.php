<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/prescription')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            // Définir vos routes ici
            // Route::get('/',            [PrescriptionController::class, 'index']);
            // Route::get('/show/{id}',   [PrescriptionController::class, 'show']);
            // Route::post('/create',     [PrescriptionController::class, 'store']);
            // Route::put('/update/{id}', [PrescriptionController::class, 'update']);
            // Route::delete('/delete/{id}', [PrescriptionController::class, 'destroy']);
        });
    });