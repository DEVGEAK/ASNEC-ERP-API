<?php

use Asnec\Projet\App\Http\Controllers\ProjetController;
use Asnec\Projet\App\Http\Controllers\PhaseController;
use Asnec\Projet\App\Http\Controllers\TacheController;
use Asnec\Projet\App\Http\Controllers\JalonController;
use Asnec\Projet\App\Http\Controllers\EtiquetteController;
use Asnec\Projet\App\Http\Controllers\ProjetEquipeController;
use Asnec\Projet\App\Http\Controllers\ProjetFichierController;
use Illuminate\Support\Facades\Route;

Route::prefix('projets')->group(function () {

    Route::get('/',                                 [ProjetController::class, 'index']);
    Route::post('/',                                [ProjetController::class, 'store']);
    Route::get('/{id}',                             [ProjetController::class, 'show']);
    Route::put('/{id}',                             [ProjetController::class, 'update']);
    Route::delete('/{id}',                          [ProjetController::class, 'destroy']);
    Route::patch('/{id}/archiver',                  [ProjetController::class, 'archiver']);
    Route::patch('/{id}/restaurer',                 [ProjetController::class, 'restaurer']);
    Route::patch('/{id}/avancement',                [ProjetController::class, 'recalculerAvancement']);
    Route::get('/{id}/feuilles-de-route',           [ProjetController::class, 'feuillesDeRoute']);

    // Phases (liste + réordonner via projet)
    Route::get('/{projetId}/phases',                [PhaseController::class, 'index']);
    Route::patch('/{projetId}/phases/reordonner',   [PhaseController::class, 'reordonner']);

    // Tâches (liste via projet)
    Route::get('/{projetId}/taches',                [TacheController::class, 'index']);

    // Jalons (liste via projet)
    Route::get('/{projetId}/jalons',                [JalonController::class, 'index']);

    // Étiquettes (liste via projet)
    Route::get('/{projetId}/etiquettes',            [EtiquetteController::class, 'index']);

    // Équipes
    Route::get('/{projetId}/equipes',                                           [ProjetEquipeController::class, 'index']);
    Route::post('/{projetId}/equipes',                                          [ProjetEquipeController::class, 'store']);
    Route::post('/{projetId}/equipes/sync',                                     [ProjetEquipeController::class, 'sync']);
    Route::delete('/{projetId}/equipes/{equipeId}',                             [ProjetEquipeController::class, 'destroy']);
    Route::patch('/{projetId}/equipes/{equipeId}/agents/{agentId}',             [ProjetEquipeController::class, 'updateAgent']);
    Route::delete('/{projetId}/equipes/{equipeId}/agents/{agentId}',            [ProjetEquipeController::class, 'destroyAgent']);

    // Fichiers projet
    Route::get('/{projetId}/fichiers',                          [ProjetFichierController::class, 'index']);
    Route::post('/{projetId}/fichiers',                         [ProjetFichierController::class, 'store']);
    Route::delete('/{projetId}/fichiers/{fichierId}',           [ProjetFichierController::class, 'destroy']);
});
