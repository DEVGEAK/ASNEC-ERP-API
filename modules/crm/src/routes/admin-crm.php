<?php

use Asnec\Crm\App\Http\Controllers\CategorieOpportuniteController;
use Asnec\Crm\App\Http\Controllers\CrmAssistantController;
use Asnec\Crm\App\Http\Controllers\CrmGlobalAssistantController;
use Asnec\Crm\App\Http\Controllers\CrmParametreController;
use Asnec\Crm\App\Http\Controllers\EquipeController;
use Asnec\Crm\App\Http\Controllers\ModeleFactureController;
use Asnec\Crm\App\Http\Controllers\SourceLeadController;
use Asnec\Crm\App\Http\Controllers\SecteurActiviteTiersController;
use Asnec\Crm\App\Http\Controllers\TypeActiviteTiersController;
use Asnec\Crm\App\Http\Controllers\TypeNoteTiersController;
use Asnec\Crm\App\Http\Controllers\TypeRelanceTiersController;
use Illuminate\Support\Facades\Route;

Route::prefix('type-activites-tiers')->group(function () {
    Route::get('/', [TypeActiviteTiersController::class, 'getAllTypeActiviteTiers']);
    Route::get('/{id}', [TypeActiviteTiersController::class, 'getTypeActiviteTiers']);
    Route::post('/', [TypeActiviteTiersController::class, 'createTypeActiviteTiers']);
    Route::put('/{id}', [TypeActiviteTiersController::class, 'updateTypeActiviteTiers']);
    Route::delete('/{id}', [TypeActiviteTiersController::class, 'deleteTypeActiviteTiers']);
});

Route::prefix('source-leads')->group(function () {
    Route::get('/', [SourceLeadController::class, 'getAllSourceLeads']);
    Route::get('/{id}', [SourceLeadController::class, 'getSourceLead']);
    Route::post('/', [SourceLeadController::class, 'createSourceLead']);
    Route::put('/{id}', [SourceLeadController::class, 'updateSourceLead']);
    Route::delete('/{id}', [SourceLeadController::class, 'deleteSourceLead']);
});

Route::prefix('secteur-activites-tiers')->group(function () {
    Route::get('/', [SecteurActiviteTiersController::class, 'getAllSecteurActiviteTiers']);
    Route::get('/{id}', [SecteurActiviteTiersController::class, 'getSecteurActiviteTiers']);
    Route::post('/', [SecteurActiviteTiersController::class, 'createSecteurActiviteTiers']);
    Route::put('/{id}', [SecteurActiviteTiersController::class, 'updateSecteurActiviteTiers']);
    Route::delete('/{id}', [SecteurActiviteTiersController::class, 'deleteSecteurActiviteTiers']);
});

Route::prefix('type-relance-tiers')->group(function () {
    Route::get('/', [TypeRelanceTiersController::class, 'getAllTypeRelanceTiers']);
    Route::get('/{id}', [TypeRelanceTiersController::class, 'getTypeRelanceTiers']);
    Route::post('/', [TypeRelanceTiersController::class, 'createTypeRelanceTiers']);
    Route::put('/{id}', [TypeRelanceTiersController::class, 'updateTypeRelanceTiers']);
    Route::delete('/{id}', [TypeRelanceTiersController::class, 'deleteTypeRelanceTiers']);
});

Route::prefix('type-note-tiers')->group(function () {
    Route::get('/', [TypeNoteTiersController::class, 'getAllTypeNoteTiers']);
    Route::get('/{id}', [TypeNoteTiersController::class, 'getTypeNoteTiers']);
    Route::post('/', [TypeNoteTiersController::class, 'createTypeNoteTiers']);
    Route::put('/{id}', [TypeNoteTiersController::class, 'updateTypeNoteTiers']);
    Route::delete('/{id}', [TypeNoteTiersController::class, 'deleteTypeNoteTiers']);
});

Route::post('assistant/chat', [CrmAssistantController::class, 'chat']);
Route::post('chat', [CrmGlobalAssistantController::class, 'chat']);

Route::prefix('equipes')->group(function () {
    Route::get('/', [EquipeController::class, 'index']);
    Route::get('/{id}', [EquipeController::class, 'show']);
    Route::post('/', [EquipeController::class, 'store']);
    Route::put('/{id}', [EquipeController::class, 'update']);
    Route::delete('/{id}', [EquipeController::class, 'destroy']);
    Route::post('/{id}/agents', [EquipeController::class, 'assignAgents']);
    Route::delete('/{equipeId}/agents/{agentId}', [EquipeController::class, 'removeAgent']);
    Route::get('/{id}/agents', [EquipeController::class, 'getAgents']);
    Route::put('/{id}/toggle-status', [EquipeController::class, 'toggleStatus']);
});

Route::prefix('categorie-opportunite')->group(function () {
    Route::get('/', [CategorieOpportuniteController::class, 'index']);
    Route::get('/{id}', [CategorieOpportuniteController::class, 'show']);
    Route::post('/', [CategorieOpportuniteController::class, 'store']);
    Route::put('/{id}', [CategorieOpportuniteController::class, 'update']);
    Route::delete('/{id}', [CategorieOpportuniteController::class, 'destroy']);
});

Route::prefix('parametres')->group(function () {
    Route::get('/', [CrmParametreController::class, 'index']);
    Route::get('/active', [CrmParametreController::class, 'getActive']);
    Route::get('/lead-colors', [CrmParametreController::class, 'getLeadColors']);
    Route::get('/opportunite-colors', [CrmParametreController::class, 'getOpportuniteColors']);
    Route::get('/{id}', [CrmParametreController::class, 'show']);
    Route::post('/', [CrmParametreController::class, 'store']);
    Route::put('/{id}', [CrmParametreController::class, 'update']);
    Route::delete('/{id}', [CrmParametreController::class, 'destroy']);
});

Route::prefix('modele-factures')->group(function () {
    Route::get('/', [ModeleFactureController::class, 'index']);
    Route::get('/active', [ModeleFactureController::class, 'getActive']);
    Route::get('/{id}', [ModeleFactureController::class, 'show']);
    Route::post('/', [ModeleFactureController::class, 'store']);
    Route::put('/{id}', [ModeleFactureController::class, 'update']);
    Route::delete('/{id}', [ModeleFactureController::class, 'destroy']);
    Route::post('/{id}/set-default', [ModeleFactureController::class, 'setDefault']);
});

Route::prefix('facture/configuration')->group(function () {
    Route::get('/active', [ModeleFactureController::class, 'getActive']);
});
