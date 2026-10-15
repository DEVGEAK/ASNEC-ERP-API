<?php

use Asnec\Notifications\App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/notifications')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::middleware(['check.token.expiration'])->group(function () {
        Route::get('/',          [NotificationController::class, 'index']);
        Route::get('/count',     [NotificationController::class, 'count']);
        Route::get('/stream',    [NotificationController::class, 'stream']);
        // lu-tout AVANT /{id}/lu pour éviter le conflit de route
        Route::put('/lu-tout',   [NotificationController::class, 'markAllAsRead']);
        Route::put('/{id}/lu',   [NotificationController::class, 'markAsRead']);
        Route::delete('/{id}',   [NotificationController::class, 'destroy']);
    });
});
