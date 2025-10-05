<?php
use Illuminate\Support\Facades\Route;
use Asnec\Consultations\App\Http\Controllers\ConsultationController;
use Asnec\Consultations\App\Http\Controllers\ReferenceController;
use Asnec\Consultations\App\Http\Controllers\DashboardController;

Route::prefix("api/v1/consultations")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        // Route pour le dashboard
        Route::get('/dashboard/stats', [DashboardController::class, 'getStats']);

        // Routes pour les consultations
        Route::get('/', [ConsultationController::class, 'getAllConsultations']);
        Route::get('/show/{id}', [ConsultationController::class, 'getConsultationById']);
        Route::post('/', [ConsultationController::class, 'createConsultation']);
        Route::put('/{id}', [ConsultationController::class, 'updateConsultation']);
        Route::delete('/{id}', [ConsultationController::class, 'deleteConsultation']);

        Route::prefix('references')->controller(ReferenceController::class)->group(function () {
            Route::get('/', 'getAllReferences');
            Route::get('/type/{type}', 'getReferencesByType');
            Route::get('/show/{id}', 'getReferenceById');
            Route::post('/', 'createReference');
            Route::put('/{id}', 'updateReference');
            Route::delete('/{id}', 'deleteReference');
        });
    });
});