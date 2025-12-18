<?php

use Asnec\Etablissement\App\Http\Controllers\AnneeScolaireController;
use Asnec\Etablissement\App\Http\Controllers\ClasseController;
use Asnec\Etablissement\App\Http\Controllers\NiveauController;
use Asnec\Etablissement\App\Http\Controllers\InscriptionController;
use Asnec\Etablissement\App\Http\Controllers\EleveController;
use Asnec\Etablissement\App\Http\Controllers\EvaluationController;
use Asnec\Etablissement\App\Http\Controllers\MatiereController;
use Asnec\Etablissement\App\Http\Controllers\PeriodeController;
use Asnec\Etablissement\App\Http\Controllers\NoteController;
use Asnec\Etablissement\App\Http\Controllers\BulletinController;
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

        // Routes pour les matières
        Route::prefix("matieres")->group(function () {
            Route::controller(MatiereController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("/", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les périodes
        Route::prefix("periodes")->group(function () {
            Route::controller(PeriodeController::class)->group(function () {
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::post("/", "store");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les notes
        Route::prefix("notes")->group(function () {
            Route::controller(NoteController::class)->group(function () {
                Route::get("/evaluation/{evaluationId}", "getByEvaluation");
                Route::post("/", "store");
                Route::delete("/{id}", "destroy");
            });
        });

        // Routes pour les bulletins
        Route::prefix("bulletins")->group(function () {
            Route::controller(BulletinController::class)->group(function () {
                // Preview temps réel (calculs non sauvegardés)
                Route::get("/preview/eleve/{eleveId}/periode/{periodeId}", "preview");
                Route::get("/preview/classe/{classeId}/periode/{periodeId}", "previewClasse");

                // Génération officielle (sauvegarde en base)
                Route::post("/generer", "generer");
                Route::post("/generer/classe", "genererClasse");

                // CRUD bulletins validés
                Route::get("/", "index");
                Route::get("/{id}", "show");
                Route::put("/{id}/appreciation", "updateAppreciation");
                Route::post("/{id}/valider", "valider");
                Route::delete("/{id}", "destroy");
            });
        });
    });
});
