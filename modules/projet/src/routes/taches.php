<?php

use Asnec\Projet\App\Http\Controllers\TacheController;
use Asnec\Projet\App\Http\Controllers\TacheEquipeController;
use Asnec\Projet\App\Http\Controllers\TacheFichierController;
use Asnec\Projet\App\Http\Controllers\EtiquetteController;
use Illuminate\Support\Facades\Route;

Route::prefix('taches')->group(function () {
    Route::post('/',                                            [TacheController::class, 'store']);
    Route::get('/{id}',                                         [TacheController::class, 'show']);
    Route::put('/{id}',                                         [TacheController::class, 'update']);
    Route::delete('/{id}',                                      [TacheController::class, 'destroy']);
    Route::patch('/{id}/statut',                                [TacheController::class, 'changerStatut']);
    Route::patch('/{id}/deplacer',                              [TacheController::class, 'deplacerVersPhase']);

    // Assignations
    Route::post('/{id}/assigner',                               [TacheController::class, 'assigner']);
    Route::delete('/{id}/desassigner/{userId}',                 [TacheController::class, 'desassigner']);

    // Dépendances
    Route::post('/{id}/dependances',                            [TacheController::class, 'ajouterDependance']);
    Route::delete('/dependances/{dependanceId}',                [TacheController::class, 'supprimerDependance']);

    // Fichiers tâche
    Route::get('/{tacheId}/fichiers',                           [TacheFichierController::class, 'index']);
    Route::post('/{tacheId}/fichiers',                          [TacheFichierController::class, 'store']);
    Route::delete('/{tacheId}/fichiers/{fichierId}',            [TacheFichierController::class, 'destroy']);

    // Étiquettes tâche
    Route::post('/{tacheId}/etiquettes/{etiquetteId}/attacher',         [EtiquetteController::class, 'attacherATache']);
    Route::delete('/{tacheId}/etiquettes/{etiquetteId}/detacher',       [EtiquetteController::class, 'detacherDeTache']);

    // Équipes & membres d'une tâche
    Route::get('/{tacheId}/equipes',                                    [TacheEquipeController::class, 'index']);
    Route::post('/{tacheId}/equipes',                                   [TacheEquipeController::class, 'store']);
    Route::delete('/{tacheId}/equipes/{equipeId}',                      [TacheEquipeController::class, 'destroy']);
    Route::patch('/{tacheId}/equipes/{equipeId}/agents/{agentId}',      [TacheEquipeController::class, 'updateAgent']);
    Route::delete('/{tacheId}/equipes/{equipeId}/agents/{agentId}',     [TacheEquipeController::class, 'destroyAgent']);
});
