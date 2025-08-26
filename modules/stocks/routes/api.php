<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Stocks\App\Http\Controllers\StockController;
use Modules\Stocks\App\Http\Controllers\EntreeController;
use Modules\Stocks\App\Http\Controllers\CommandeController;
use Modules\Stocks\App\Http\Controllers\ExpressionBesoinController;
use Modules\Stocks\App\Http\Controllers\LotController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Routes protégées par authentification
Route::middleware('auth:sanctum')->prefix('stocks')->group(function () {
    
    // Routes pour les stocks
    Route::apiResource('stocks', StockController::class);
    
    // Routes pour les entrées
    Route::apiResource('entrees', EntreeController::class);
    Route::put('entrees/{id}/validate', [EntreeController::class, 'validate']);
    Route::put('entrees/{id}/cancel', [EntreeController::class, 'cancel']);
    
    // Routes pour les commandes
    Route::apiResource('commandes', CommandeController::class);
    Route::put('commandes/{id}/confirm', [CommandeController::class, 'confirm']);
    Route::put('commandes/{id}/mark-delivered', [CommandeController::class, 'markAsDelivered']);
    Route::put('commandes/{id}/cancel', [CommandeController::class, 'cancel']);
    Route::get('commandes/statut/{statut}', [CommandeController::class, 'getByStatus']);
    
    // Routes pour les expressions de besoin
    Route::apiResource('expression-besoin', ExpressionBesoinController::class);
    Route::put('expression-besoin/{id}/validate', [ExpressionBesoinController::class, 'validate']);
    Route::put('expression-besoin/{id}/cancel', [ExpressionBesoinController::class, 'cancel']);
    
    // Routes pour les lots
    Route::prefix('lots')->group(function () {
        Route::get('/', [LotController::class, 'index']);
        Route::get('/entrepot/{entrepotId}', [LotController::class, 'getLotsByEntrepot']);
        Route::get('/search', [LotController::class, 'search']);
        Route::get('/statistics', [LotController::class, 'statistics']);
        Route::get('/{lotId}', [LotController::class, 'show']);
    });
});

Route::middleware('auth:sanctum')->get('/stocks/user', function (Request $request) {
    return $request->user();
});