<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/projet')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
        require __DIR__ . '/projets.php';
        require __DIR__ . '/phases.php';
        require __DIR__ . '/taches.php';
        require __DIR__ . '/jalons.php';
        require __DIR__ . '/etiquettes.php';
    });
});
