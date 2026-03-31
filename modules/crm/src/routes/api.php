<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/crm')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
        require __DIR__ . '/admin-crm.php';
        require __DIR__ . '/leads.php';
        require __DIR__ . '/tiers.php';
        require __DIR__ . '/relances.php';
        require __DIR__ . '/opportunites.php';
    });
});
