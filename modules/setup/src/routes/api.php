<?php

use Asnec\Setup\App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/setups")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        Route::get("/", [SetupController::class, "getAllSetup"]);
        Route::get("/{id}", [SetupController::class, "getSetupById"]);
        Route::post("/", [SetupController::class, "storeSetup"]);
        Route::put("/{id}", [SetupController::class, "updateSetup"]);
        Route::delete("/{id}", [SetupController::class, "destroySetup"]);
    });
});
