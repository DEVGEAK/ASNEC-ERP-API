<?php

use Asnec\Users\App\Http\Controllers\identification\IdentificationUserController;
use Asnec\Users\App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;


Route::prefix("api/v1/users")->middleware(['cors', 'resolve.tenant'])->group(function(){

    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){
        Route::get("/", [UserController::class, "getAllUsers"]);
        Route::get("/{id}", [UserController::class, "getUserById"]);
        Route::post("/", [IdentificationUserController::class, "createUser"]);
        Route::put("/{id}", [IdentificationUserController::class, "updateUser"]);
        Route::post("/toggle-status-system/{id}", [UserController::class, "toggleStatusSystem"]);
        Route::post("create-by-agent-id", [IdentificationUserController::class, "createUserByAgenId"]);
    });
});
