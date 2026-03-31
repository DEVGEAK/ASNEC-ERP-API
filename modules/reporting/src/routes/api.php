<?php
use Illuminate\Support\Facades\Route;


Route::prefix("api/v1/chantiers")->middleware(['cors', 'resolve.tenant'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

    });
});

