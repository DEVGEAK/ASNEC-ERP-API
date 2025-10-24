<?php

use Illuminate\Support\Facades\Route;
use Asnec\Crm\App\Http\Controllers\TypeActiviteTiersController;
use Asnec\Crm\App\Http\Controllers\SourceLeadController;
use Asnec\Crm\App\Http\Controllers\SecteurActiviteTiersController;
use Asnec\Crm\App\Http\Controllers\TypeRelanceTiersController;
use Asnec\Crm\App\Http\Controllers\TypeNoteTiersController;
use Asnec\Crm\App\Http\Controllers\PaysController;
use Asnec\Crm\App\Http\Controllers\VilleController;
use Asnec\Crm\App\Http\Controllers\LeadController;
use Asnec\Crm\App\Http\Controllers\LeadAgentController;
use Asnec\Crm\App\Http\Controllers\LeadContactController;
use Asnec\Crm\App\Http\Controllers\OpportuniteController;
use Asnec\Crm\App\Http\Controllers\OpportuniteContactController;
use Asnec\Crm\App\Http\Controllers\NoteController;
use Asnec\Crm\App\Http\Controllers\TiersController;
use Asnec\Crm\App\Http\Controllers\ContactTiersController;
use Asnec\Crm\App\Http\Controllers\ObjetRelanceController;
use Asnec\Crm\App\Http\Controllers\SuiviRelanceTiersController;
use Asnec\Crm\App\Http\Controllers\ActiviteCrmController;
use Asnec\Crm\App\Http\Controllers\HistoriqueLeadController;
use Asnec\Crm\App\Http\Controllers\LeadStatistiqueController;

Route::prefix("api/v1/crm")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        // Routes pour les types d'activités tiers
        Route::prefix('type-activites-tiers')->group(function () {
            Route::get('/', [TypeActiviteTiersController::class, 'getAllTypeActiviteTiers']);
            Route::get('/{id}', [TypeActiviteTiersController::class, 'getTypeActiviteTiers']);
            Route::post('/', [TypeActiviteTiersController::class, 'createTypeActiviteTiers']);
            Route::put('/{id}', [TypeActiviteTiersController::class, 'updateTypeActiviteTiers']);
            Route::delete('/{id}', [TypeActiviteTiersController::class, 'deleteTypeActiviteTiers']);
        });

        // Routes pour les sources de leads
        Route::prefix('source-leads')->group(function () {
            Route::get('/', [SourceLeadController::class, 'getAllSourceLeads']);
            Route::get('/{id}', [SourceLeadController::class, 'getSourceLead']);
            Route::post('/', [SourceLeadController::class, 'createSourceLead']);
            Route::put('/{id}', [SourceLeadController::class, 'updateSourceLead']);
            Route::delete('/{id}', [SourceLeadController::class, 'deleteSourceLead']);
        });

        // Routes pour les secteurs d'activités tiers
        Route::prefix('secteur-activites-tiers')->group(function () {
            Route::get('/', [SecteurActiviteTiersController::class, 'getAllSecteurActiviteTiers']);
            Route::get('/{id}', [SecteurActiviteTiersController::class, 'getSecteurActiviteTiers']);
            Route::post('/', [SecteurActiviteTiersController::class, 'createSecteurActiviteTiers']);
            Route::put('/{id}', [SecteurActiviteTiersController::class, 'updateSecteurActiviteTiers']);
            Route::delete('/{id}', [SecteurActiviteTiersController::class, 'deleteSecteurActiviteTiers']);
        });

        // Routes pour les types de relance tiers
        Route::prefix('type-relance-tiers')->group(function () {
            Route::get('/', [TypeRelanceTiersController::class, 'getAllTypeRelanceTiers']);
            Route::get('/{id}', [TypeRelanceTiersController::class, 'getTypeRelanceTiers']);
            Route::post('/', [TypeRelanceTiersController::class, 'createTypeRelanceTiers']);
            Route::put('/{id}', [TypeRelanceTiersController::class, 'updateTypeRelanceTiers']);
            Route::delete('/{id}', [TypeRelanceTiersController::class, 'deleteTypeRelanceTiers']);
        });

        // Routes pour les types de note tiers
        Route::prefix('type-note-tiers')->group(function () {
            Route::get('/', [TypeNoteTiersController::class, 'getAllTypeNoteTiers']);
            Route::get('/{id}', [TypeNoteTiersController::class, 'getTypeNoteTiers']);
            Route::post('/', [TypeNoteTiersController::class, 'createTypeNoteTiers']);
            Route::put('/{id}', [TypeNoteTiersController::class, 'updateTypeNoteTiers']);
            Route::delete('/{id}', [TypeNoteTiersController::class, 'deleteTypeNoteTiers']);
        });

        // Routes pour les pays
        Route::prefix('pays')->group(function () {
            Route::get('/', [PaysController::class, 'getAllPays']);
            Route::get('/{id}', [PaysController::class, 'getPays']);
            Route::post('/', [PaysController::class, 'createPays']);
            Route::put('/{id}', [PaysController::class, 'updatePays']);
            Route::delete('/{id}', [PaysController::class, 'deletePays']);
        });

        // Routes pour les villes
        Route::prefix('villes')->group(function () {
            Route::get('/', [VilleController::class, 'getAllVilles']);
            Route::get('/pays/{paysId}', [VilleController::class, 'getVillesByPays']);
            Route::get('/{id}', [VilleController::class, 'getVille']);
            Route::post('/', [VilleController::class, 'createVille']);
            Route::put('/{id}', [VilleController::class, 'updateVille']);
            Route::delete('/{id}', [VilleController::class, 'deleteVille']);
        });

        // Routes pour les statistiques des leads
        Route::prefix('leads/statistiques')->group(function () {
            Route::get('/', [LeadStatistiqueController::class, 'getStatistiques']);
            Route::get('/par-etat', [LeadStatistiqueController::class, 'getStatistiquesParEtat']);
            Route::get('/par-source', [LeadStatistiqueController::class, 'getStatistiquesParSource']);
            Route::get('/taux-conversion', [LeadStatistiqueController::class, 'getTauxConversion']);
        });

        // Routes pour les leads
        Route::prefix('leads')->group(function () {
            Route::get('/', [LeadController::class, 'getAllLeads']);

            // Route pour le chat IA d'analyse des leads (AVANT les routes avec {id})
            Route::post('chat', [LeadController::class, 'chat']);

            Route::post('/', [LeadController::class, 'createLead']);
            Route::get('/{id}', [LeadController::class, 'getLead']);
            Route::put('/{id}', [LeadController::class, 'updateLead']);
            Route::delete('/{id}', [LeadController::class, 'deleteLead']);

            // Routes spécifiques pour la gestion des agents
            Route::post('/{id}/agents', [LeadController::class, 'assignAgents']);
            Route::put('/{id}/agents/sync', [LeadController::class, 'syncAgents']);
            Route::delete('/{leadId}/agents/{agentId}', [LeadController::class, 'removeAgent']);
            Route::get('/{id}/agents', [LeadController::class, 'getLeadAgents']);

            // Routes pour l'historique et changement d'état
            Route::get('/{id}/historique', [LeadController::class, 'getHistorique']);
            Route::put('/{id}/change-etat', [LeadController::class, 'changeEtat']);
            
            // Routes pour les contacts de leads
            Route::get('/{leadId}/contacts', [LeadContactController::class, 'index']);
            Route::post('/{leadId}/contacts', [LeadContactController::class, 'store']);
            Route::get('/{leadId}/contacts/principal', [LeadContactController::class, 'getPrincipal']);
            Route::get('/{leadId}/contacts/{contactId}', [LeadContactController::class, 'show']);
            Route::put('/{leadId}/contacts/{contactId}', [LeadContactController::class, 'update']);
            Route::delete('/{leadId}/contacts/{contactId}', [LeadContactController::class, 'destroy']);
            Route::post('/{leadId}/contacts/{contactId}/set-principal', [LeadContactController::class, 'setPrincipal']);

            // Routes pour l'historique des leads
            Route::get('/{leadId}/historique', [HistoriqueLeadController::class, 'getHistoriqueByLead']);
            Route::get('/{leadId}/historique/recent', [HistoriqueLeadController::class, 'getRecentHistoriqueByLead']);
        });

        // Routes pour les agents de leads
        Route::prefix('lead-agents')->group(function () {
            Route::get('/', [LeadAgentController::class, 'getAllLeadAgents']);
        });

        // Routes pour les opportunités
        Route::prefix('opportunites')->group(function () {
            Route::get('/', [OpportuniteController::class, 'getAllOpportunites']);
            Route::get('/{id}', [OpportuniteController::class, 'getOpportunite']);
            Route::post('/', [OpportuniteController::class, 'createOpportunite']);
            Route::put('/{id}', [OpportuniteController::class, 'updateOpportunite']);
            Route::delete('/{id}', [OpportuniteController::class, 'deleteOpportunite']);
            
            // Routes spécifiques pour la gestion des agents
            Route::post('/{id}/agents', [OpportuniteController::class, 'assignAgents']);
            Route::delete('/{opportuniteId}/agents/{agentId}', [OpportuniteController::class, 'removeAgent']);
            Route::get('/{id}/agents', [OpportuniteController::class, 'getOpportuniteAgents']);
            
            // Routes pour les contacts d'opportunités
            Route::get('/{opportuniteId}/contacts', [OpportuniteContactController::class, 'index']);
            Route::post('/{opportuniteId}/contacts', [OpportuniteContactController::class, 'store']);
            Route::get('/{opportuniteId}/contacts/principal', [OpportuniteContactController::class, 'getPrincipal']);
            Route::get('/{opportuniteId}/contacts/{contactId}', [OpportuniteContactController::class, 'show']);
            Route::put('/{opportuniteId}/contacts/{contactId}', [OpportuniteContactController::class, 'update']);
            Route::delete('/{opportuniteId}/contacts/{contactId}', [OpportuniteContactController::class, 'destroy']);
            Route::post('/{opportuniteId}/contacts/{contactId}/set-principal', [OpportuniteContactController::class, 'setPrincipal']);
        });

        // Routes pour les notes
        Route::prefix('notes')->group(function () {
            Route::get('/', [NoteController::class, 'getAllNotes']);
            Route::get('/{id}', [NoteController::class, 'getNote']);
            Route::post('/', [NoteController::class, 'createNote']);
            Route::put('/{id}', [NoteController::class, 'updateNote']);
            Route::delete('/{id}', [NoteController::class, 'deleteNote']);
            
            // Routes spécifiques pour récupérer les notes par entité
            Route::get('/tiers/{tiersId}', [NoteController::class, 'getNotesByTiers']);
            Route::get('/opportunite/{opportuniteId}', [NoteController::class, 'getNotesByOpportunite']);
            Route::get('/lead/{leadId}', [NoteController::class, 'getNotesByLead']);
        });

        // Routes pour les tiers
        Route::prefix('tiers')->group(function () {
            Route::get('/', [TiersController::class, 'index']);
            Route::post('/', [TiersController::class, 'store']);

            // Routes spécifiques pour les conversions et statuts (AVANT les routes avec {id})
            Route::get('/clients', [TiersController::class, 'getClients']);
            Route::get('/prospects', [TiersController::class, 'getProspects']);
            Route::get('/fournisseurs', [TiersController::class, 'getFournisseurs']);
            Route::get('/statistiques-conversions', [TiersController::class, 'getStatistiquesConversions']);

            // Routes avec {id} spécifiques
            Route::get('/{id}/conversions-possibles', [TiersController::class, 'getConversionsPossibles']);
            Route::get('/{id}/historique-statuts', [TiersController::class, 'getHistoriqueStatuts']);
            Route::post('/{id}/convertir', [TiersController::class, 'convertirTiers']);
            Route::post('/{id}/desactiver-statut', [TiersController::class, 'desactiverStatut']);
            Route::put('/{id}/convert-to-client', [TiersController::class, 'convertProspectToClient']);

            // Routes génériques avec {id} en dernier
            Route::get('/{id}', [TiersController::class, 'show']);
            Route::put('/{id}', [TiersController::class, 'update']);
            Route::delete('/{id}', [TiersController::class, 'destroy']);

            // Routes pour les contacts de tiers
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

        // Routes pour les objets de relance
        Route::prefix('objet-relances')->group(function () {
            Route::get('/', [ObjetRelanceController::class, 'index']);
            Route::get('/{id}', [ObjetRelanceController::class, 'show']);
            Route::post('/', [ObjetRelanceController::class, 'store']);
            Route::put('/{id}', [ObjetRelanceController::class, 'update']);
            Route::delete('/{id}', [ObjetRelanceController::class, 'destroy']);
        });

        // Routes pour les relances
        Route::prefix('suivi-relances-tiers')->group(function () {
            Route::get('/', [SuiviRelanceTiersController::class, 'getAllSuiviRelances']);
            Route::get('/{id}', [SuiviRelanceTiersController::class, 'getSuiviRelance']);
            Route::post('/', [SuiviRelanceTiersController::class, 'createSuiviRelance']);
            Route::put('/{id}', [SuiviRelanceTiersController::class, 'updateSuiviRelance']);
            Route::delete('/{id}', [SuiviRelanceTiersController::class, 'deleteSuiviRelance']);
            
            // Routes spécifiques pour récupérer les relances par entité
            Route::get('/tiers/{tiersId}', [SuiviRelanceTiersController::class, 'getRelancesByTiers']);
            Route::get('/lead/{leadId}', [SuiviRelanceTiersController::class, 'getRelancesByLead']);
            Route::get('/opportunite/{opportuniteId}', [SuiviRelanceTiersController::class, 'getRelancesByOpportunite']);
        });

        // Routes pour les activités CRM
        Route::prefix('activites')->group(function () {
            Route::get('/', [ActiviteCrmController::class, 'index']);
            Route::get('/{id}', [ActiviteCrmController::class, 'show']);
            Route::post('/', [ActiviteCrmController::class, 'store']);
            Route::put('/{id}', [ActiviteCrmController::class, 'update']);
            Route::delete('/{id}', [ActiviteCrmController::class, 'destroy']);
            
            // Routes spécifiques pour récupérer les activités par entité
            Route::get('/tiers/{tiersId}', [ActiviteCrmController::class, 'getActivitesByTiers']);
            Route::get('/lead/{leadId}', [ActiviteCrmController::class, 'getActivitesByLead']);
            Route::get('/opportunite/{opportuniteId}', [ActiviteCrmController::class, 'getActivitesByOpportunite']);
        });

    });

});
