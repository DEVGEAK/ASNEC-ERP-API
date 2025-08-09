<?php

use Asnec\Budgetaire\app\http\Controllers\CompteBancaireController;
use Asnec\Budgetaire\app\http\Controllers\DocumentStrategiqueController;
use Asnec\Budgetaire\app\http\Controllers\LigneBudgetaireController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/recettes")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

    });
});

