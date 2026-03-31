<?php

use Illuminate\Support\Facades\Route;
use Asnec\Agenda\App\Http\Controllers\EvenementAgendaController;
use Asnec\Agenda\App\Http\Controllers\RappelController;

/*
|--------------------------------------------------------------------------
| API Routes pour le module Agenda
|--------------------------------------------------------------------------
|
| Ici vous pouvez enregistrer les routes API pour votre module.
| Ces routes sont chargées par le ServiceProvider et sont automatiquement
| assignées au middleware "api" group.
|
*/

Route::prefix("api/v1/agenda")->middleware(['cors', 'resolve.tenant'])->group(function(){

    // Route de test (sans auth pour le test)

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        // Statistiques (doit être avant les routes avec {id})
        Route::get('/stats', [EvenementAgendaController::class, 'getStats']);

        // Routes pour les vues temporelles (doivent être avant les routes avec {id})
        Route::get('/evenements/month/{year}/{month}', [EvenementAgendaController::class, 'getByMonth']);
        Route::get('/evenements/week/{date}', [EvenementAgendaController::class, 'getByWeek']);
        Route::get('/evenements/day/{date}', [EvenementAgendaController::class, 'getByDay']);

        // Routes CRUD pour les événements
        Route::get('/evenements', [EvenementAgendaController::class, 'index']);
        Route::post('/evenements', [EvenementAgendaController::class, 'store']);
        Route::get('/evenements/{id}', [EvenementAgendaController::class, 'show']);
        Route::put('/evenements/{id}', [EvenementAgendaController::class, 'update']);
        Route::delete('/evenements/{id}', [EvenementAgendaController::class, 'destroy']);

        // Route pour déplacer un événement (drag & drop)
        Route::put('/evenements/{id}/move', [EvenementAgendaController::class, 'move']);

        // Routes pour les rappels
        Route::get('/evenements/{evenementId}/rappels', [RappelController::class, 'index']);
        Route::post('/evenements/{evenementId}/rappels', [RappelController::class, 'store']);
        Route::put('/rappels/{id}', [RappelController::class, 'update']);
        Route::delete('/rappels/{id}', [RappelController::class, 'destroy']);
    });
});
