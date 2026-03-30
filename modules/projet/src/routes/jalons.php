<?php

use Asnec\Projet\App\Http\Controllers\JalonController;
use Illuminate\Support\Facades\Route;

Route::prefix('jalons')->group(function () {
    Route::post('/',                [JalonController::class, 'store']);
    Route::get('/{id}',             [JalonController::class, 'show']);
    Route::put('/{id}',             [JalonController::class, 'update']);
    Route::delete('/{id}',          [JalonController::class, 'destroy']);
    Route::patch('/{id}/atteint',   [JalonController::class, 'marquerAtteint']);
    Route::patch('/{id}/manque',    [JalonController::class, 'marquerManque']);
});
