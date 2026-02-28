<?php

use Asnec\Crm\App\Http\Controllers\ContactTiersController;
use Asnec\Crm\App\Http\Controllers\DocumentCrmController;
use Asnec\Crm\App\Http\Controllers\TiersController;
use Asnec\Crm\App\Http\Controllers\VilleController;
use Illuminate\Support\Facades\Route;

Route::prefix('tiers')->group(function () {
    Route::get('/', [TiersController::class, 'index']);
    Route::get('/filtered', [TiersController::class, 'getTiersFiltered']);
    Route::post('/', [TiersController::class, 'store']);

    Route::get('/clients', [TiersController::class, 'getClients']);
    Route::get('/prospects', [TiersController::class, 'getProspects']);
    Route::get('/fournisseurs', [TiersController::class, 'getFournisseurs']);
    Route::get('/statistiques-conversions', [TiersController::class, 'getStatistiquesConversions']);

    Route::get('/{id}/conversions-possibles', [TiersController::class, 'getConversionsPossibles']);
    Route::get('/{id}/historique-statuts', [TiersController::class, 'getHistoriqueStatuts']);
    Route::post('/{id}/convertir', [TiersController::class, 'convertirTiers']);
    Route::post('/{id}/desactiver-statut', [TiersController::class, 'desactiverStatut']);
    Route::put('/{id}/convert-to-client', [TiersController::class, 'convertProspectToClient']);

    Route::get('/{id}', [TiersController::class, 'show']);
    Route::put('/{id}', [TiersController::class, 'update']);
    Route::delete('/{id}', [TiersController::class, 'destroy']);

    Route::get('/{tiersId}/contacts', [ContactTiersController::class, 'index']);
    Route::post('/{tiersId}/contacts', [ContactTiersController::class, 'store']);
    Route::get('/{tiersId}/contacts/search', [ContactTiersController::class, 'search']);
    Route::get('/{tiersId}/contacts/principal', [ContactTiersController::class, 'getPrincipal']);
    Route::get('/{tiersId}/contacts/statistics', [ContactTiersController::class, 'getStatistics']);
    Route::get('/{tiersId}/contacts/{contactId}', [ContactTiersController::class, 'show']);
    Route::put('/{tiersId}/contacts/{contactId}', [ContactTiersController::class, 'update']);
    Route::delete('/{tiersId}/contacts/{contactId}', [ContactTiersController::class, 'destroy']);
    Route::post('/{tiersId}/contacts/{contactId}/set-principal', [ContactTiersController::class, 'setPrincipal']);
});

Route::prefix('documents')->group(function () {
    Route::post('/upload', [DocumentCrmController::class, 'upload']);
    Route::get('/lead/{leadId}', [DocumentCrmController::class, 'getByLead']);
    Route::get('/opportunite/{opportuniteId}', [DocumentCrmController::class, 'getByOpportunite']);
    Route::delete('/{id}', [DocumentCrmController::class, 'destroy']);
});

Route::prefix('villes')->group(function () {
    Route::get('/', [VilleController::class, 'getAllVilles']);
    Route::get('/pays/{paysId}', [VilleController::class, 'getVillesByPays']);
    Route::get('/{id}', [VilleController::class, 'getVille']);
    Route::post('/', [VilleController::class, 'createVille']);
    Route::put('/{id}', [VilleController::class, 'updateVille']);
    Route::delete('/{id}', [VilleController::class, 'deleteVille']);
});
