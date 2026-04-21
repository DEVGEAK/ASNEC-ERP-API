<?php

use Asnec\Tenants\App\Http\Controllers\CountryController;
use Asnec\Tenants\App\Http\Controllers\TenantRegistrationController;
use Illuminate\Support\Facades\Route;

// Routes publiques — pas de resolve.tenant ni d'authentification
Route::prefix('api/v1/public')
    ->middleware(['cors'])
    ->group(function () {
        // Référentiel pays (pour le formulaire d'inscription)
        Route::get('/countries', [CountryController::class, 'index']);

        // Inscription tenant
        Route::prefix('tenants')->group(function () {
            Route::post('/register',         [TenantRegistrationController::class, 'register']);
            Route::get('/status/{slug}',     [TenantRegistrationController::class, 'status']);
            Route::get('/info/{slug}',       [TenantRegistrationController::class, 'info']);
        });
    });

// Routes privées — tenant résolu + authentifié
Route::prefix('api/v1/tenants')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {
        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            Route::post('/custom-domain', [TenantRegistrationController::class, 'setCustomDomain']);
        });
    });
