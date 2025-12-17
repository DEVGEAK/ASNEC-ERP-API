<?php

use Asnec\Etablissement\App\Http\Controllers\AnneeScolaireController;
use Asnec\Etablissement\App\Http\Controllers\ClasseController;
use Asnec\Etablissement\App\Http\Controllers\NiveauController;
use Asnec\Etablissement\App\Http\Controllers\InscriptionController;
use Asnec\Etablissement\App\Http\Controllers\EleveController;
use Asnec\Etablissement\App\Http\Controllers\EvaluationController;
use Illuminate\Support\Facades\Route;

Route::prefix("api/v1/etablissement")->middleware(['cors'])->group(function () {
    Route::middleware(["auth:api", "check.token.expiration"])->group(function () {
        
        // Routes pour les années scolaires
        Route::prefix("annees-scolaires")->group(function () {
            Route::controller(AnneeScolaireController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("/", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
                Route::get("/department/{departmentId}", "getByDepartment");
                Route::get("/active/list", "getActive");
            });
        });

        // Routes pour les classes
        Route::prefix("classes")->group(function () {
            Route::controller(ClasseController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/active/list", "getActive");
                Route::get("/department/{departmentId}", "getByDepartment");
                Route::get("/niveau/{niveauId}", "getByNiveau");
                Route::get("/{id}/eleves", "getElevesByClasse"); // Doit être avant /{id}
                Route::get("/{id}", "show");
                Route::post("/", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les niveaux
        Route::prefix("niveaux")->group(function () {
            Route::controller(NiveauController::class)->group(function () {
                Route::get("/", "index");
            });
        });

        // Routes pour les inscriptions
        Route::prefix("inscriptions")->group(function () {
            Route::controller(InscriptionController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("/", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les élèves
        Route::prefix("eleves")->group(function () {
            Route::controller(EleveController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/{id}", "show");
            });
        });

        // Routes pour les évaluations
        Route::prefix("evaluations")->group(function () {
            Route::controller(EvaluationController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("/", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });
    });
});
