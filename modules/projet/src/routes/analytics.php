<?php

use Asnec\Projet\App\Http\Controllers\ProjetAnalyticsController;
use Illuminate\Support\Facades\Route;

Route::prefix('analytics')->group(function () {
    Route::get('/overview',   [ProjetAnalyticsController::class, 'overview']);
    Route::get('/avancement', [ProjetAnalyticsController::class, 'avancement']);
    Route::get('/charge',     [ProjetAnalyticsController::class, 'charge']);
});
