<?php

use Asnec\Projet\App\Http\Controllers\PhaseController;
use Illuminate\Support\Facades\Route;

Route::prefix('phases')->group(function () {
    Route::post('/',        [PhaseController::class, 'store']);
    Route::get('/{id}',     [PhaseController::class, 'show']);
    Route::put('/{id}',     [PhaseController::class, 'update']);
    Route::delete('/{id}',  [PhaseController::class, 'destroy']);
});
