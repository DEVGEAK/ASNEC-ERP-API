<?php

use Asnec\Crm\App\Http\Controllers\ActiviteCrmController;
use Asnec\Crm\App\Http\Controllers\ObjetRelanceController;
use Asnec\Crm\App\Http\Controllers\RaisonGagneController;
use Asnec\Crm\App\Http\Controllers\RaisonPerteController;
use Asnec\Crm\App\Http\Controllers\SuiviRelanceTiersController;
use Illuminate\Support\Facades\Route;

Route::prefix('objet-relances')->group(function () {
    Route::get('/', [ObjetRelanceController::class, 'index']);
    Route::get('/active', [ObjetRelanceController::class, 'getActive']);
    Route::get('/statistics', [ObjetRelanceController::class, 'getStatistics']);
    Route::get('/{id}', [ObjetRelanceController::class, 'show']);
    Route::post('/', [ObjetRelanceController::class, 'store']);
    Route::put('/{id}', [ObjetRelanceController::class, 'update']);
    Route::put('/{id}/toggle-status', [ObjetRelanceController::class, 'toggleStatus']);
    Route::delete('/{id}', [ObjetRelanceController::class, 'destroy']);
});

Route::prefix('raison-perte')->group(function () {
    Route::get('/', [RaisonPerteController::class, 'index']);
    Route::get('/active', [RaisonPerteController::class, 'getActive']);
    Route::get('/statistics', [RaisonPerteController::class, 'getStatistics']);
    Route::get('/{id}', [RaisonPerteController::class, 'show']);
    Route::post('/', [RaisonPerteController::class, 'store']);
    Route::put('/{id}', [RaisonPerteController::class, 'update']);
    Route::put('/{id}/toggle-status', [RaisonPerteController::class, 'toggleStatus']);
    Route::delete('/{id}', [RaisonPerteController::class, 'destroy']);
});

Route::prefix('raison-gagne')->group(function () {
    Route::get('/', [RaisonGagneController::class, 'index']);
    Route::get('/active', [RaisonGagneController::class, 'getActive']);
    Route::get('/statistics', [RaisonGagneController::class, 'getStatistics']);
    Route::get('/{id}', [RaisonGagneController::class, 'show']);
    Route::post('/', [RaisonGagneController::class, 'store']);
    Route::put('/{id}', [RaisonGagneController::class, 'update']);
    Route::put('/{id}/toggle-status', [RaisonGagneController::class, 'toggleStatus']);
    Route::delete('/{id}', [RaisonGagneController::class, 'destroy']);
});

Route::prefix('suivi-relances-tiers')->group(function () {
    Route::get('/du-jour/{date}', [SuiviRelanceTiersController::class, 'getRelancesDuJour']);
    Route::get('/', [SuiviRelanceTiersController::class, 'getAllSuiviRelances']);
    Route::get('/{id}', [SuiviRelanceTiersController::class, 'getSuiviRelance']);
    Route::post('/', [SuiviRelanceTiersController::class, 'createSuiviRelance']);
    Route::put('/{id}', [SuiviRelanceTiersController::class, 'updateSuiviRelance']);
    Route::delete('/{id}', [SuiviRelanceTiersController::class, 'deleteSuiviRelance']);
    Route::get('/tiers/{tiersId}', [SuiviRelanceTiersController::class, 'getRelancesByTiers']);
    Route::get('/lead/{leadId}', [SuiviRelanceTiersController::class, 'getRelancesByLead']);
    Route::get('/opportunite/{opportuniteId}', [SuiviRelanceTiersController::class, 'getRelancesByOpportunite']);
});

Route::prefix('activites')->group(function () {
    Route::get('/', [ActiviteCrmController::class, 'index']);
    Route::get('/{id}', [ActiviteCrmController::class, 'show']);
    Route::post('/', [ActiviteCrmController::class, 'store']);
    Route::put('/{id}', [ActiviteCrmController::class, 'update']);
    Route::delete('/{id}', [ActiviteCrmController::class, 'destroy']);
    Route::get('/tiers/{tiersId}', [ActiviteCrmController::class, 'getActivitesByTiers']);
    Route::get('/lead/{leadId}', [ActiviteCrmController::class, 'getActivitesByLead']);
    Route::get('/opportunite/{opportuniteId}', [ActiviteCrmController::class, 'getActivitesByOpportunite']);
});
