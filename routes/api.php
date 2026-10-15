<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminPlanController;
use App\Http\Controllers\Admin\AdminTenantController;
use App\Http\Controllers\Admin\AdminTenantLicenceController;
use App\Http\Controllers\Admin\AdminTenantModuleController;
use App\Http\Controllers\Admin\AdminTenantSubscriptionController;
use App\Http\Controllers\AgentController;
use Asnec\Tenants\App\Http\Controllers\CountryController;
use Asnec\Tenants\App\Http\Controllers\TenantRegistrationController;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\ParametreStructureController;
use App\Http\Controllers\Api\TypeCompteBancaireController;
use App\Http\Controllers\Api\TypePrestationComptableController;
use App\Http\Controllers\Authentification\AuthController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

// ─── Routes publiques (sans tenant, sans auth) ───────────────────────────────
Route::middleware(['cors'])->group(function () {
    // Référentiel pays — formulaire d'inscription
    Route::get('v1/countries', [CountryController::class, 'index']);

    // Inscription & suivi provisionnement tenant
    Route::post('v1/tenants/register',         [TenantRegistrationController::class, 'register']);
    Route::get('v1/tenants/status/{slug}',     [TenantRegistrationController::class, 'status']);
    Route::get('v1/tenants/info/{slug}',       [TenantRegistrationController::class, 'info']);
});

// ─── Super Admin Panel ────────────────────────────────────────────────────────
Route::prefix('admin')->middleware(['cors'])->group(function () {
    // Auth publique
    Route::post('auth/login', [AdminAuthController::class, 'login']);

    // Auth protégée
    Route::middleware('admin.auth')->group(function () {
        Route::post('auth/logout', [AdminAuthController::class, 'logout']);
        Route::get('auth/me',     [AdminAuthController::class, 'me']);

        // Tenants
        Route::get('tenants',                          [AdminTenantController::class, 'index']);
        Route::get('tenants/{slug}',                   [AdminTenantController::class, 'show']);
        Route::patch('tenants/{slug}/status',          [AdminTenantController::class, 'updateStatus']);

        // Plans (catalogue)
        Route::get('plans',                            [AdminPlanController::class, 'index']);
        Route::post('plans',                           [AdminPlanController::class, 'store']);
        Route::patch('plans/{id}',                     [AdminPlanController::class, 'update']);
        Route::delete('plans/{id}',                    [AdminPlanController::class, 'destroy']);

        // Abonnements tenant ← plan
        Route::get('tenants/{slug}/subscriptions',     [AdminTenantSubscriptionController::class, 'index']);
        Route::post('tenants/{slug}/subscriptions',    [AdminTenantSubscriptionController::class, 'store']);

        // Licences tenant
        Route::get('tenants/{slug}/licences',          [AdminTenantLicenceController::class, 'index']);
        Route::post('tenants/{slug}/licences',         [AdminTenantLicenceController::class, 'store']);
        Route::patch('tenants/{slug}/licences/{id}/status', [AdminTenantLicenceController::class, 'updateStatus']);

        // Modules tenant
        Route::get('tenants/{slug}/modules',           [AdminTenantModuleController::class, 'index']);
        Route::put('tenants/{slug}/modules',           [AdminTenantModuleController::class, 'bulkUpdate']);

        // Authentification broadcasting Reverb — canal privé admin
        Route::post('broadcasting/auth', function (Request $request) {
            $socketId    = $request->socket_id;
            $channelName = $request->channel_name;

            if ($channelName !== 'private-admin') {
                return response()->json(['error' => 'Canal non autorisé'], 403);
            }

            $secret    = config('broadcasting.connections.reverb.secret');
            $key       = config('broadcasting.connections.reverb.key');
            $signature = hash_hmac('sha256', "{$socketId}:{$channelName}", $secret);

            return response()->json(['auth' => "{$key}:{$signature}"]);
        });
    });
});

// ─── Broadcasting auth — canaux privés et de présence (Reverb) ───────────────
Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
    return Broadcast::auth($request);
})->middleware(['cors', 'resolve.tenant', 'check.token.expiration']);

Route::prefix('v1')->middleware(['cors', 'resolve.tenant'])->group(function () {
    Route::post('authentification/web', [AuthController::class, 'login']);
    Route::get('auth/check-token', [AuthController::class, 'checkToken']);

    Route::middleware(['check.token.expiration'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

        Route::apiResource('type-compte-bancaires', TypeCompteBancaireController::class);

        Route::apiResource('types-prestations-comptables', TypePrestationComptableController::class);
        Route::get('types-prestations-comptables-plans', [TypePrestationComptableController::class, 'getPlanComptables']);

        Route::apiResource('parametre-structure', ParametreStructureController::class);
        Route::get('parametre-structure-options', [ParametreStructureController::class, 'getOptions']);

        Route::prefix('agents')->group(function () {
            Route::get('/', [AgentController::class, 'getAllAgents']);
            Route::get('/{id}', [AgentController::class, 'getAgent']);
            Route::post('/', [AgentController::class, 'createAgent']);
            Route::put('/{id}', [AgentController::class, 'updateAgent']);
            Route::delete('/{id}', [AgentController::class, 'deleteAgent']);
        });
    });
});
