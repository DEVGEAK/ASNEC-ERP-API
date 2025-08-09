<?php

use Asnec\Budgetaire\App\Http\Controllers\CompteBancaireController;
use Asnec\Budgetaire\App\Http\Controllers\CtgmofController;
use Asnec\Budgetaire\App\Http\Controllers\LigneBudgetaireController;
use Asnec\Budgetaire\App\Http\Controllers\PasController;
use Asnec\Budgetaire\App\Http\Controllers\PtapController;
use Asnec\Budgetaire\App\Http\Controllers\InitialisationBudgetController;
use Illuminate\Support\Facades\Route;
use Asnec\Budgetaire\App\Http\Controllers\TitreController;
use Asnec\Budgetaire\App\Http\Controllers\ChapitreController;
use Asnec\Budgetaire\App\Http\Controllers\ArticleController;
use Asnec\Budgetaire\App\Http\Controllers\ParagrapheController;

Route::prefix("api/v1/budgetaire")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        Route::prefix("documents-strategiques")->group(function(){
            Route::get("/hierarchie/{id}", [\Asnec\Budgetaire\App\Http\Controllers\DocumentStrategiqueController::class, "getHierarchieComplete"]);
            Route::get("/", [\Asnec\Budgetaire\App\Http\Controllers\DocumentStrategiqueController::class, "getDocumentsStrategiques"]);
            Route::get("/elements", [\Asnec\Budgetaire\App\Http\Controllers\DocumentStrategiqueController::class, "getElementsDocument"]);

            Route::prefix("pas")->group(function(){
                Route::controller(PasController::class)->group(function(){
                    Route::post("/", "create");
                    Route::get("/", "index");
                    Route::get("/{id}", "show");
                    Route::put("/{id}", "update");
                    Route::delete("/{id}", "delete");

                });
            });

            Route::prefix("ctgmof")->group(function(){
                Route::controller(CtgmofController::class)->group(function(){
                    Route::post("/", "create");
                    Route::get("/", "index");
                    Route::get("/{id}", "show");
                    Route::put("/{id}", "update");
                    Route::delete("/{id}", "delete");
                });
            });

            Route::prefix("ptap")->group(function(){
                Route::controller(PtapController::class)->group(function(){
                    Route::post("/", "create");
                    Route::get("/action", "getAllElementAction");
                    Route::get("/", "index");
                    Route::get("/{id}", "show");
                    Route::get("/action/{id}", "getAllElementAction");
                    Route::put("/{id}", "update");
                    Route::delete("/{id}", "delete");
                });
            });
        });

        Route::prefix("comptes-bancaires")->group(function(){
            Route::controller(CompteBancaireController::class)->group(function(){
                Route::get("/", "getAllComptes");
                Route::get("/{id}", "getCompteById");
                Route::post("/", "createCompte");
                Route::put("/{id}", "updateCompte");
                Route::delete("/{id}", "deleteCompte");
            });
        });

        Route::prefix("lignes-budgetaires")->group(function(){
            Route::controller(LigneBudgetaireController::class)->group(function(){
                Route::get("/", "getAllLignesBudgetaires");
                Route::get("/all", "all");
                Route::get("/{id}", "getLigneBudgetaireById");
                Route::post("/", "createLigneBudgetaire");
                Route::put("/{id}", "updateLigneBudgetaire");
                Route::delete("/{id}", "deleteLigneBudgetaire");
                Route::get("/exercice", "getValidBudgetLines");
            });
        });

        Route::prefix('budgets')->group(function () {
            Route::get('/', [InitialisationBudgetController::class, 'index']);
            Route::post('/', [InitialisationBudgetController::class, 'store']);
            Route::get('/{id}', [InitialisationBudgetController::class, 'show']);
            Route::put('/{id}', [InitialisationBudgetController::class, 'update']);
            Route::delete('/{id}', [InitialisationBudgetController::class, 'destroy']);
            Route::post('/{id}/validate', [InitialisationBudgetController::class, 'validateBudget']);
            Route::post('/{id}/close', [InitialisationBudgetController::class, 'closeBudget']);
            Route::post('/{id}/update-compte-solde', [InitialisationBudgetController::class, 'updateCompteBancaireSolde']);
        });

        Route::apiResource('titres', TitreController::class);
        Route::apiResource('chapitres', ChapitreController::class);
        Route::apiResource('articles', ArticleController::class);
        Route::apiResource('paragraphes', ParagrapheController::class);
        Route::apiResource('lignes-budgetaires', LigneBudgetaireController::class);

    });
});

