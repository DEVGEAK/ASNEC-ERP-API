<?php

use Asnec\Crm\App\Http\Controllers\CompetitorController;
use Asnec\Crm\App\Http\Controllers\OpportuniteContactController;
use Asnec\Crm\App\Http\Controllers\OpportuniteController;
use Asnec\Crm\App\Http\Controllers\PropositionCommercialeController;
use Illuminate\Support\Facades\Route;

Route::prefix('opportunites')->group(function () {
    Route::get('/filtered', [OpportuniteController::class, 'getOpportunitesFiltered']);
    Route::get('/stats', [OpportuniteController::class, 'statistiques']);
    Route::get('/lead/{leadId}', [OpportuniteController::class, 'parLead']);
    Route::post('/from-lead/{leadId}', [OpportuniteController::class, 'createFromLead']);

    Route::get('/', [OpportuniteController::class, 'index']);
    Route::post('/', [OpportuniteController::class, 'store']);
    Route::get('/{id}', [OpportuniteController::class, 'show']);
    Route::put('/{id}', [OpportuniteController::class, 'update']);
    Route::delete('/{id}', [OpportuniteController::class, 'destroy']);

    Route::put('/{id}/etape', [OpportuniteController::class, 'changerEtape']);
    Route::put('/{id}/gagner', [OpportuniteController::class, 'gagner']);
    Route::put('/{id}/perdre', [OpportuniteController::class, 'perdre']);
    Route::get('/{id}/historique', [OpportuniteController::class, 'historique']);

    Route::post('/{id}/agents', [OpportuniteController::class, 'assignAgents']);
    Route::delete('/{opportuniteId}/agents/{agentId}', [OpportuniteController::class, 'removeAgent']);
    Route::get('/{id}/agents', [OpportuniteController::class, 'getOpportuniteAgents']);

    Route::post('/{id}/competitors', [OpportuniteController::class, 'ajouterCompetitor']);
    Route::put('/{id}/competitors/{competitorId}', [OpportuniteController::class, 'updateCompetitor']);
    Route::delete('/{id}/competitors/{competitorId}', [OpportuniteController::class, 'retirerCompetitor']);

    Route::get('/{opportuniteId}/contacts', [OpportuniteContactController::class, 'index']);
    Route::post('/{opportuniteId}/contacts', [OpportuniteContactController::class, 'store']);
    Route::get('/{opportuniteId}/contacts/principal', [OpportuniteContactController::class, 'getPrincipal']);
    Route::get('/{opportuniteId}/contacts/{contactId}', [OpportuniteContactController::class, 'show']);
    Route::put('/{opportuniteId}/contacts/{contactId}', [OpportuniteContactController::class, 'update']);
    Route::delete('/{opportuniteId}/contacts/{contactId}', [OpportuniteContactController::class, 'destroy']);
    Route::post('/{opportuniteId}/contacts/{contactId}/set-principal', [OpportuniteContactController::class, 'setPrincipal']);
});

Route::prefix('competitors')->group(function () {
    Route::get('/actifs', [CompetitorController::class, 'actifs']);
    Route::get('/benchmark', [CompetitorController::class, 'benchmark']);
    Route::get('/', [CompetitorController::class, 'index']);
    Route::post('/', [CompetitorController::class, 'store']);
    Route::get('/{id}', [CompetitorController::class, 'show']);
    Route::put('/{id}', [CompetitorController::class, 'update']);
    Route::delete('/{id}', [CompetitorController::class, 'destroy']);
    Route::get('/{id}/opportunites', [CompetitorController::class, 'opportunites']);
    Route::get('/{id}/stats', [CompetitorController::class, 'statistiques']);
    Route::post('/{id}/update-stats', [CompetitorController::class, 'updateStatistiques']);
});

Route::prefix('propositions-commerciales')->group(function () {
    Route::get('/opportunite/{opportuniteId}', [PropositionCommercialeController::class, 'getByOpportunite']);
    Route::get('/', [PropositionCommercialeController::class, 'index']);
    Route::post('/', [PropositionCommercialeController::class, 'store']);
    Route::get('/{id}', [PropositionCommercialeController::class, 'show']);
    Route::put('/{id}', [PropositionCommercialeController::class, 'update']);
    Route::delete('/{id}', [PropositionCommercialeController::class, 'destroy']);
    Route::post('/{id}/convert-to-facture', [PropositionCommercialeController::class, 'convertToFacture']);
    Route::post('/{propositionId}/prestations', [PropositionCommercialeController::class, 'addPrestation']);
    Route::put('/prestations/{prestationId}', [PropositionCommercialeController::class, 'updatePrestation']);
    Route::delete('/prestations/{prestationId}', [PropositionCommercialeController::class, 'deletePrestation']);
});
