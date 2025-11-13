<?php

use Asnec\Raa\App\Http\Controllers\AdmissionController;
use Asnec\Raa\App\Http\Controllers\AntecedentHabitudeVieController;
use Asnec\Raa\App\Http\Controllers\AntecedentPatientController;
use Asnec\Raa\App\Http\Controllers\AntecedentPbMobiliteController;
use Asnec\Raa\App\Http\Controllers\AntecedentPbSensorielController;
use Asnec\Raa\App\Http\Controllers\AntecedentVaccinationController;
use Asnec\Raa\App\Http\Controllers\AssurancePatientController;
use Asnec\Raa\App\Http\Controllers\FactureController;
use Asnec\Raa\App\Http\Controllers\PaiementPrestationController;
use Asnec\Raa\App\Http\Controllers\PatientController;
use Asnec\Raa\App\Http\Controllers\ReceptionController;
use Asnec\Raa\App\Http\Controllers\ReductionController;
use Asnec\Raa\App\Http\Controllers\RendezVousController;
use Illuminate\Support\Facades\Route;


Route::prefix("api/v1/raa")->middleware(['cors'])->group(function(){
    Route::middleware(["auth:api", "check.token.expiration"])->group(function(){

        Route::prefix("rendez-vous")->group(function(){
            Route::controller(RendezVousController::class)->group(function(){
                Route::get("/", "getAllRendezVous");
                Route::get("/to-days", "showToDaysRendezVous");
                Route::get("/to-days-by-department", "showToDaysRendezVousByDepartment");
                Route::get("show/{id}", "getRendezVousById");
                Route::post("create", "createRendezVous");
                Route::put("update/{id}", "updateRendezVous");
                Route::delete("delete/{id}", "deleteRendezVous");
                Route::post("search", "searchRendezVous");
                Route::post('traiter/{id}', 'traiterRendezVous');
                Route::get('filter', 'filterRendezVous');
                // Nouvelles routes pour la gestion des créneaux
                Route::get('creneaux-libres/{agentId}/{date}', 'getCreneauxLibres');
                Route::post('verifier-creneau', 'verifierCreneauDisponible');
                Route::get('creneaux-occupes/{agentId}/{date}', 'getCreneauxOccupes');
            });
        });

        Route::prefix("patients")->group(function(){
            Route::controller(PatientController::class)->group(function(){
                Route::get("/", "getAllPatients");
                Route::get("/to-days", "showToDaysPatients");
                Route::get("show/{id}", "getPatientById");
                Route::post("create", "createPatient");
                Route::put("update/{id}", "updatePatient");
                Route::delete("delete/{id}", "deletePatient");
                Route::post("search", "searchPatients");
                Route::post("create-urgence", "createPatientUrgence");
            });

            Route::prefix("antecedents")->group(function(){
                Route::controller(AntecedentPatientController::class)->group(function(){
                    Route::get("/", "getAllRendezVous");
                    Route::get("show/{id}", "getRendezVousById");
                    Route::post("create", "createAntecdentPatient");
                    Route::put("update/{id}", "updateRendezVous");
                    Route::delete("delete/{id}", "deleteRendezVous");
                    Route::post("search", "searchRendezVous");
                });
                Route::prefix("habitude-vies")->group(function(){
                    Route::controller(AntecedentHabitudeVieController::class)->group(function(){
                        Route::get("/", "getAllRendezVous");
                        Route::get("show/{id}", "getRendezVousById");
                        Route::post("create", "createHabitudeViePatient");
                        Route::put("update/{id}", "updateRendezVous");
                        Route::delete("delete/{id}", "deleteRendezVous");
                        Route::post("search", "searchRendezVous");
                    });
                });
                Route::prefix("vaccinations")->group(function(){
                    Route::controller(AntecedentVaccinationController::class)->group(function(){
                        Route::get("/", "getAllRendezVous");
                        Route::get("show/{id}", "getRendezVousById");
                        Route::post("create", "createVaccinationPatient");
                        Route::put("update/{id}", "updateRendezVous");
                        Route::delete("delete/{id}", "deleteRendezVous");
                        Route::post("search", "searchRendezVous");
                    });
                });
                Route::prefix("pb-mobilites")->group(function(){
                    Route::controller(AntecedentPbMobiliteController::class)->group(function(){
                        Route::get("/", "getAllRendezVous");
                        Route::get("show/{id}", "getRendezVousById");
                        Route::post("create", "createPbMobilitePatient");
                        Route::put("update/{id}", "updateRendezVous");
                        Route::delete("delete/{id}", "deleteRendezVous");
                        Route::post("search", "searchRendezVous");
                    });
                });
                Route::prefix("pb-sensoriels")->group(function(){
                    Route::controller(AntecedentPbSensorielController::class)->group(function(){
                        Route::get("/", "getAllRendezVous");
                        Route::get("show/{id}", "getRendezVousById");
                        Route::post("create", "createPbSensorielPatient");
                        Route::put("update/{id}", "updateRendezVous");
                        Route::delete("delete/{id}", "deleteRendezVous");
                        Route::post("search", "searchRendezVous");
                    });
                });
            });
        });

        Route::prefix("receptions")->group(function(){
            Route::controller(ReceptionController::class)->group(function(){
                Route::get("/", "getAllReceptions");
                Route::get("/services", "getAllReceptionsService");
                Route::get("show/{id}", "getReceptiontById");
                Route::post("/search", "searchReceptions");
                Route::get("/to-days", "showToDaysReceptions");
                Route::post("create", "createReception");
                Route::put("update/{id}", "updateReception");
                Route::post("archive/{id}", "archiveReception");
            });
        });

        Route::prefix("admissions")->group(function(){
            Route::controller(AdmissionController::class)->group(function(){
                Route::get("/", "getAdmissionsByDepartment");
                Route::get("show/{id}", "show");
            });
        });

        Route::prefix("assurance-patients")->group(function(){
            Route::controller(AssurancePatientController::class)->group(function(){
                Route::get("/", "getAllAssurancePatients");
                Route::get("show/{id}", "getAssurancePatientById");
                Route::post("create", "createAssurancePatient");
                Route::put("update/{id}", "updateAssurancePatient");
                Route::post("search", "searchAssurancePatients");
            });
        });

        Route::prefix("factures")->group(function(){
            Route::controller(FactureController::class)->group(function(){
                Route::get("/filtered", "getFacturesFiltered");
                Route::get("/en-attente", "getFactureEnAttentePaiement");
                Route::get("/a-rembourse", "getFactureARembourse");
                Route::get("/partiellement-paye", "getFacturePartiellementPaye");
                Route::get("/paye", "getFacturePaye");
                Route::get("/", "getAllFactures");
                Route::get("show/{id}", "getFactureByID");
            });
        });

        Route::prefix("ventes")->group(function () {
            Route::controller(FactureController::class)->group(function () {
                Route::get("devis/filtered", "getFacturesFiltered");
                Route::get("devis", "getAllFactures");
                Route::get("devis/{id}", "getFactureByID");
            });
        });

        Route::prefix("reductions")->group(function(){
            Route::controller(ReductionController::class)->group(function(){
                Route::get("/", "getAllReductions");
                Route::get("show/{id}", "getReductionById");
                Route::post("create", "createReduction");
                Route::put("update/{id}", "updateReduction");
                Route::post("approval/{id}", "approvalReduction");
                Route::post("reject/{id}", "rejectReduction");
            });
        });

        Route::prefix("paiements")->group(function(){
            Route::controller(PaiementPrestationController::class)->group(function(){
                Route::post("create", "createPaiementPrestation");
            });
        });
    });
});

Route::prefix("api/v1/ventes")
    ->middleware(['cors', 'auth:api', 'check.token.expiration'])
    ->group(function () {
        Route::controller(FactureController::class)->group(function () {
            Route::get("devis/filtered", "getFacturesFiltered");
            Route::get("devis/en-attente", "getFactureEnAttentePaiement");
            Route::get("devis", "getAllFactures");
            Route::get("devis/{id}", "getFactureByID");
        });
    });
