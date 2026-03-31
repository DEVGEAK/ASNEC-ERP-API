<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes pour le module Plannification
|--------------------------------------------------------------------------
|
| Ici vous pouvez enregistrer les routes API pour votre module.
| Ces routes sont chargées par le ServiceProvider et sont automatiquement
| assignées au middleware "api" group.
|
*/

Route::prefix("api/v1/plannifications")->middleware(['cors', 'resolve.tenant'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        // Définir vos routes ici
        // Exemple:
        // Route::get("/", [Controller::class, "index"]);
        // Route::get("/{id}", [Controller::class, "show"]);
        // Route::post("/", [Controller::class, "store"]);
        // Route::put("/{id}", [Controller::class, "update"]);
        // Route::delete("/{id}", [Controller::class, "destroy"]);
    });
});
