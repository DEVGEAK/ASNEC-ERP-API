<?php

use Illuminate\Support\Facades\Route;
use Asnec\Projet\App\Http\Controllers\ProjetController;
use Asnec\Projet\App\Http\Controllers\PhaseController;
use Asnec\Projet\App\Http\Controllers\TacheController;
use Asnec\Projet\App\Http\Controllers\JalonController;
use Asnec\Projet\App\Http\Controllers\EtiquetteController;
use Asnec\Projet\App\Http\Controllers\TacheFichierController;
use Asnec\Projet\App\Http\Controllers\ProjetEquipeController;
use Asnec\Projet\App\Http\Controllers\ProjetFichierController;

/*
|--------------------------------------------------------------------------
| API Routes — Module Projet
|--------------------------------------------------------------------------
*/

Route::prefix('api/v1/projet')->middleware(['cors'])->group(function () {

    Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {

        // ── Projets ───────────────────────────────────────────────────────────
        Route::get('/projets',                                          [ProjetController::class, 'index']);
        Route::post('/projets',                                         [ProjetController::class, 'store']);
        Route::get('/projets/{id}',                                     [ProjetController::class, 'show']);
        Route::put('/projets/{id}',                                     [ProjetController::class, 'update']);
        Route::delete('/projets/{id}',                                  [ProjetController::class, 'destroy']);
        Route::patch('/projets/{id}/archiver',                          [ProjetController::class, 'archiver']);
        Route::patch('/projets/{id}/restaurer',                         [ProjetController::class, 'restaurer']);
        Route::patch('/projets/{id}/avancement',                        [ProjetController::class, 'recalculerAvancement']);
        Route::get('/projets/{id}/feuilles-de-route',                   [ProjetController::class, 'feuillesDeRoute']);

        // ── Phases ────────────────────────────────────────────────────────────
        Route::get('/projets/{projetId}/phases',                        [PhaseController::class, 'index']);
        Route::post('/phases',                                          [PhaseController::class, 'store']);
        Route::get('/phases/{id}',                                      [PhaseController::class, 'show']);
        Route::put('/phases/{id}',                                      [PhaseController::class, 'update']);
        Route::delete('/phases/{id}',                                   [PhaseController::class, 'destroy']);
        Route::patch('/projets/{projetId}/phases/reordonner',           [PhaseController::class, 'reordonner']);

        // ── Tâches ────────────────────────────────────────────────────────────
        Route::get('/projets/{projetId}/taches',                        [TacheController::class, 'index']);
        Route::post('/taches',                                          [TacheController::class, 'store']);
        Route::get('/taches/{id}',                                      [TacheController::class, 'show']);
        Route::put('/taches/{id}',                                      [TacheController::class, 'update']);
        Route::delete('/taches/{id}',                                   [TacheController::class, 'destroy']);
        Route::patch('/taches/{id}/statut',                             [TacheController::class, 'changerStatut']);
        Route::patch('/taches/{id}/deplacer',                           [TacheController::class, 'deplacerVersPhase']);

        // Assignations
        Route::post('/taches/{id}/assigner',                            [TacheController::class, 'assigner']);
        Route::delete('/taches/{id}/desassigner/{userId}',              [TacheController::class, 'desassigner']);

        // Dépendances
        Route::post('/taches/{id}/dependances',                         [TacheController::class, 'ajouterDependance']);
        Route::delete('/taches/dependances/{dependanceId}',             [TacheController::class, 'supprimerDependance']);

        // ── Jalons ────────────────────────────────────────────────────────────
        Route::get('/projets/{projetId}/jalons',                        [JalonController::class, 'index']);
        Route::post('/jalons',                                          [JalonController::class, 'store']);
        Route::get('/jalons/{id}',                                      [JalonController::class, 'show']);
        Route::put('/jalons/{id}',                                      [JalonController::class, 'update']);
        Route::delete('/jalons/{id}',                                   [JalonController::class, 'destroy']);
        Route::patch('/jalons/{id}/atteint',                            [JalonController::class, 'marquerAtteint']);
        Route::patch('/jalons/{id}/manque',                             [JalonController::class, 'marquerManque']);

        // ── Étiquettes ────────────────────────────────────────────────────────
        Route::get('/projets/{projetId}/etiquettes',                    [EtiquetteController::class, 'index']);
        Route::post('/etiquettes',                                      [EtiquetteController::class, 'store']);
        Route::put('/etiquettes/{id}',                                  [EtiquetteController::class, 'update']);
        Route::delete('/etiquettes/{id}',                               [EtiquetteController::class, 'destroy']);
        Route::post('/taches/{tacheId}/etiquettes/{etiquetteId}/attacher',   [EtiquetteController::class, 'attacherATache']);
        Route::delete('/taches/{tacheId}/etiquettes/{etiquetteId}/detacher', [EtiquetteController::class, 'detacherDeTache']);

        // ── Fichiers Tâche ────────────────────────────────────────────────────
        Route::get('/taches/{tacheId}/fichiers',                        [TacheFichierController::class, 'index']);
        Route::post('/taches/{tacheId}/fichiers',                       [TacheFichierController::class, 'store']);
        Route::delete('/taches/{tacheId}/fichiers/{fichierId}',         [TacheFichierController::class, 'destroy']);

        // ── Équipes Projet ────────────────────────────────────────────────────
        Route::get('/projets/{projetId}/equipes',                       [ProjetEquipeController::class, 'index']);
        Route::post('/projets/{projetId}/equipes',                      [ProjetEquipeController::class, 'store']);
        Route::delete('/projets/{projetId}/equipes/{equipeId}',         [ProjetEquipeController::class, 'destroy']);
        Route::post('/projets/{projetId}/equipes/sync',                 [ProjetEquipeController::class, 'sync']);

        // ── Fichiers Projet ───────────────────────────────────────────────────
        Route::get('/projets/{projetId}/fichiers',                      [ProjetFichierController::class, 'index']);
        Route::post('/projets/{projetId}/fichiers',                     [ProjetFichierController::class, 'store']);
        Route::delete('/projets/{projetId}/fichiers/{fichierId}',       [ProjetFichierController::class, 'destroy']);
    });
});
