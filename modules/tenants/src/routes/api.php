<?php

use Asnec\Tenants\App\Http\Controllers\TenantRegistrationController;
use Illuminate\Support\Facades\Route;

// Routes privées — tenant résolu + authentifié
Route::prefix('api/v1/tenants')
    ->middleware(['cors', 'resolve.tenant'])
    ->group(function () {
        Route::middleware(['check.token.expiration'])->group(function () {
            Route::post('/custom-domain', [TenantRegistrationController::class, 'setCustomDomain']);
        });
    });
