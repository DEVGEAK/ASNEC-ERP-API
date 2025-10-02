<?php

use Asnec\Laboratoires\App\Http\Controllers\LaboratoiresController;
use Asnec\Laboratoires\App\Http\Controllers\ReceptionLaboController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/laboratoires")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        // Routes pour les réceptions de laboratoire
Route::prefix('receptions-labo')->controller(ReceptionLaboController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/search', 'search');
    Route::get('/recent', 'recent');
    Route::get('/{id}', 'show');
    Route::post('/', 'store');
    Route::put('/prescription/{prescriptionId}/status', 'updatePrescriptionStatus');
    Route::put('/examen-prescrit/{examenPrescritId}/status', 'updateExamenPrescritStatus');
});
    });
});
