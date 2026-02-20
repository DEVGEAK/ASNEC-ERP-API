<?php

use Illuminate\Support\Facades\Route;
use Asnec\Ventes\App\Http\Controllers\DevisController;

/*
|--------------------------------------------------------------------------
| API Routes pour le module Ventes
|--------------------------------------------------------------------------
|
| Ici vous pouvez enregistrer les routes API pour votre module.
| Ces routes sont chargées par le ServiceProvider et sont automatiquement
| assignées au middleware "api" group.
|
*/

Route::prefix("api/v1/ventes")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        // Routes pour les devis
        Route::controller(DevisController::class)->prefix('devis')->group(function () {
            // Routes pour les listes filtrées et spécifiques
            Route::get("/filtered", "getDevisFiltered");
            Route::get("/en-attente", "getDevisEnAttente");
            Route::get("/valides", "getDevisValides");
            Route::get("/status/{status}", "getDevisByStatus");

            // Routes CRUD standard
            Route::get("/", "index");
            Route::get("/{id}", "show");
            Route::post("/", "store");
            Route::put("/{id}", "update");
            Route::delete("/{id}", "destroy");

            // Actions spécifiques
            Route::post("/{id}/confirmer", "confirmer");
            Route::post("/{id}/envoyer", "envoyer");
        });

    });
});
