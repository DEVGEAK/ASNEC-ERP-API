<?php

use App\Http\Controllers\Authentification\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix("v1")->middleware(['cors'])->group(function(){
    Route::post("authentification/web", [AuthController::class, "login"]);
    Route::middleware("auth:api")->group(function(){
        Route::post("logout", [AuthController::class, "logout"]);
    });
});
