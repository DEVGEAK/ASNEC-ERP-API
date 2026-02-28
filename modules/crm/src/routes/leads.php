<?php

use Asnec\Crm\App\Http\Controllers\HistoriqueLeadController;
use Asnec\Crm\App\Http\Controllers\LeadAgentController;
use Asnec\Crm\App\Http\Controllers\LeadContactController;
use Asnec\Crm\App\Http\Controllers\LeadController;
use Asnec\Crm\App\Http\Controllers\LeadEmailController;
use Asnec\Crm\App\Http\Controllers\LeadSmsController;
use Asnec\Crm\App\Http\Controllers\LeadStatistiqueController;
use Asnec\Crm\App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::prefix('leads/statistiques')->group(function () {
    Route::get('/', [LeadStatistiqueController::class, 'getStatistiques']);
    Route::get('/par-etat', [LeadStatistiqueController::class, 'getStatistiquesParEtat']);
    Route::get('/par-source', [LeadStatistiqueController::class, 'getStatistiquesParSource']);
    Route::get('/taux-conversion', [LeadStatistiqueController::class, 'getTauxConversion']);
    Route::get('/indicateurs-avances', [LeadStatistiqueController::class, 'getIndicateursAvances']);
});

Route::prefix('leads')->group(function () {
    Route::get('/', [LeadController::class, 'getAllLeads']);
    Route::get('/filtered', [LeadController::class, 'getLeadsFiltered']);
    Route::post('/', [LeadController::class, 'createLead']);
    Route::get('/{id}', [LeadController::class, 'getLead']);
    Route::put('/{id}', [LeadController::class, 'updateLead']);
    Route::delete('/{id}', [LeadController::class, 'deleteLead']);

    Route::post('/{id}/agents', [LeadController::class, 'assignAgents']);
    Route::put('/{id}/agents/sync', [LeadController::class, 'syncAgents']);
    Route::delete('/{leadId}/agents/{agentId}', [LeadController::class, 'removeAgent']);
    Route::get('/{id}/agents', [LeadController::class, 'getLeadAgents']);

    Route::get('/{id}/historique', [LeadController::class, 'getHistorique']);
    Route::put('/{id}/change-etat', [LeadController::class, 'changeEtat']);

    Route::post('/{leadId}/send-email', [LeadEmailController::class, 'sendToLead']);
    Route::post('/{leadId}/send-template-email', [LeadEmailController::class, 'sendTemplateToLead']);
    Route::post('/{leadId}/send-proposal', [LeadEmailController::class, 'sendProposal']);
    Route::post('/send-bulk-email', [LeadEmailController::class, 'sendBulkToLeads']);

    Route::post('/{leadId}/send-sms', [LeadSmsController::class, 'sendToLead']);
    Route::post('/send-bulk-sms', [LeadSmsController::class, 'sendBulkToLeads']);

    Route::get('/{leadId}/contacts', [LeadContactController::class, 'index']);
    Route::post('/{leadId}/contacts', [LeadContactController::class, 'store']);
    Route::get('/{leadId}/contacts/principal', [LeadContactController::class, 'getPrincipal']);
    Route::get('/{leadId}/contacts/{contactId}', [LeadContactController::class, 'show']);
    Route::put('/{leadId}/contacts/{contactId}', [LeadContactController::class, 'update']);
    Route::delete('/{leadId}/contacts/{contactId}', [LeadContactController::class, 'destroy']);
    Route::post('/{leadId}/contacts/{contactId}/set-principal', [LeadContactController::class, 'setPrincipal']);

    Route::get('/{leadId}/historique', [HistoriqueLeadController::class, 'getHistoriqueByLead']);
    Route::get('/{leadId}/historique/recent', [HistoriqueLeadController::class, 'getRecentHistoriqueByLead']);
});

Route::prefix('lead-agents')->group(function () {
    Route::get('/', [LeadAgentController::class, 'getAllLeadAgents']);
});

Route::prefix('notes')->group(function () {
    Route::get('/', [NoteController::class, 'getAllNotes']);
    Route::get('/{id}', [NoteController::class, 'getNote']);
    Route::post('/', [NoteController::class, 'createNote']);
    Route::put('/{id}', [NoteController::class, 'updateNote']);
    Route::delete('/{id}', [NoteController::class, 'deleteNote']);
    Route::get('/tiers/{tiersId}', [NoteController::class, 'getNotesByTiers']);
    Route::get('/opportunite/{opportuniteId}', [NoteController::class, 'getNotesByOpportunite']);
    Route::get('/lead/{leadId}', [NoteController::class, 'getNotesByLead']);
});
