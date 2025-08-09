<?php
use Illuminate\Support\Facades\Route;


Route::prefix("api/v1/budgetaire")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

    });
});

