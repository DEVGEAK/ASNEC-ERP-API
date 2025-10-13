<?php
use Illuminate\Support\Facades\Route;
use Asnec\Consultations\App\Http\Controllers\ConsultationController;
use Asnec\Consultations\App\Http\Controllers\DiagnostiqueConsultationController;
use Asnec\Consultations\App\Http\Controllers\ReferenceController;
use Asnec\Consultations\App\Http\Controllers\DashboardController;
use Asnec\Consultations\App\Http\Controllers\AssistantConsultationController;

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

        // Routes pour les diagnostics de consultation
        Route::prefix('diagnostiques')->group(function () {
            Route::get('/', [DiagnostiqueConsultationController::class, 'getAllDiagnostiques']);
            Route::get('/{id}', [DiagnostiqueConsultationController::class, 'getDiagnostiqueById']);
            Route::post('/', [DiagnostiqueConsultationController::class, 'createDiagnostique']);
            Route::put('/{id}', [DiagnostiqueConsultationController::class, 'updateDiagnostique']);
            Route::delete('/{id}', [DiagnostiqueConsultationController::class, 'deleteDiagnostique']);
        });

        // Routes pour l'assistant intelligent de consultation
        Route::prefix('assistant')->controller(AssistantConsultationController::class)->group(function () {
            Route::post('/suggest-hypotheses', 'suggestHypotheses');
            Route::post('/suggest-protocoles', 'suggestProtocoles');
            Route::post('/calculate-imc', 'calculateIMC');
        });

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