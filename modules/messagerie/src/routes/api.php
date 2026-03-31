<?php

use Asnec\Messagerie\App\Http\Controllers\MessageController;
use Asnec\Messagerie\App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/messages')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
        // Routes statiques AVANT les routes dynamiques
        Route::get('/envoi',          [MessageController::class, 'envoi']);
        Route::get('/count',          [MessageController::class, 'count']);
        Route::put('/lu-tout',        [MessageController::class, 'markAllAsRead']);

        // CRUD principal
        Route::get('/',               [MessageController::class, 'index']);
        Route::post('/',              [MessageController::class, 'store']);
        Route::get('/{id}',           [MessageController::class, 'show']);
        Route::put('/{id}/lu',        [MessageController::class, 'markAsRead']);
        Route::put('/{id}/favori',    [MessageController::class, 'toggleFavori']);
        Route::post('/{id}/reponses', [MessageController::class, 'reply']);
        Route::post('/{id}/frappe',   [MessageController::class, 'frappe']);
        Route::delete('/{id}',        [MessageController::class, 'destroy']);
    });
});

// Push notifications — abonnement navigateur
Route::prefix('api/v1/push')->middleware(['cors', 'auth:api', 'check.token.expiration'])->group(function () {
    Route::post('/subscribe',    [PushSubscriptionController::class, 'store']);
    Route::delete('/subscribe',  [PushSubscriptionController::class, 'destroy']);
});
