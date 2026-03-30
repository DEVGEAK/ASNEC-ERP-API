<?php

use Asnec\Projet\App\Http\Controllers\EtiquetteController;
use Illuminate\Support\Facades\Route;

Route::prefix('etiquettes')->group(function () {
    Route::post('/',        [EtiquetteController::class, 'store']);
    Route::put('/{id}',     [EtiquetteController::class, 'update']);
    Route::delete('/{id}',  [EtiquetteController::class, 'destroy']);
});
