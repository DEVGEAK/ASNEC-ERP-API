<?php

use App\Http\Controllers\Api\CompteBancaireController;
use App\Http\Controllers\Api\ParametreStructureController;
use App\Http\Controllers\Api\TypeCompteBancaireController;
use App\Http\Controllers\Api\TypePrestationComptableController;
use App\Http\Controllers\Authentification\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix("v1")->middleware(['cors'])->group(function(){
    Route::post("authentification/web", [AuthController::class, "login"]);
    Route::middleware("auth:api")->group(function(){
        Route::post("logout", [AuthController::class, "logout"]);

        // Routes pour les types de comptes bancaires
        Route::apiResource('type-compte-bancaires', TypeCompteBancaireController::class);

        // Routes pour les comptes bancaires
        Route::apiResource('compte-bancaires', CompteBancaireController::class);
        Route::get('compte-bancaires-types', [CompteBancaireController::class, 'getTypes']);

        // Routes pour les types de prestations comptables
        Route::apiResource('types-prestations-comptables', TypePrestationComptableController::class);
        Route::get('types-prestations-comptables-plans', [TypePrestationComptableController::class, 'getPlanComptables']);

        // Routes pour les paramètres de structure
        Route::apiResource('parametre-structure', ParametreStructureController::class);
        Route::get('parametre-structure-options', [ParametreStructureController::class, 'getOptions']);
    });
});
