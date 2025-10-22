<?php

use Asnec\Crm\App\Http\Controllers\CrmController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/crms")->middleware(['cors'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        Route::get("/", [CrmController::class, "getAllCrm"]);
        Route::get("/{id}", [CrmController::class, "getCrmById"]);
        Route::post("/", [CrmController::class, "storeCrm"]);
        Route::put("/{id}", [CrmController::class, "updateCrm"]);
        Route::delete("/{id}", [CrmController::class, "destroyCrm"]);
    });
});
