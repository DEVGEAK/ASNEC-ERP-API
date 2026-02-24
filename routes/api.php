<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\Api\ParametreStructureController;
use App\Http\Controllers\Api\TypeCompteBancaireController;
use App\Http\Controllers\Api\TypePrestationComptableController;
use App\Http\Controllers\AppNotificationController;
use App\Http\Controllers\Authentification\AuthController;
use Asnec\Consultations\App\Http\Controllers\ConsultationController;
use Asnec\Consultations\App\Http\Controllers\PrescriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix("v1")->middleware(['cors'])->group(function(){
    Route::post("authentification/web", [AuthController::class, "login"]);
    Route::middleware("auth:api")->group(function(){
        Route::post("logout", [AuthController::class, "logout"]);

        // ── Notifications système (générique, tous modules) ───────────────
        Route::prefix('notifications')->group(function () {
            Route::get('/',         [AppNotificationController::class, 'index']);
            Route::get('/count',    [AppNotificationController::class, 'count']);
            Route::get('/stream',   [AppNotificationController::class, 'stream']);
            Route::put('/lu-tout',  [AppNotificationController::class, 'marquerToutLu']);
            Route::put('/{id}/lu',  [AppNotificationController::class, 'marquerLu']);
            Route::delete('/{id}',  [AppNotificationController::class, 'destroy']);
        });

        // Routes pour les types de comptes bancaires
        Route::apiResource('type-compte-bancaires', TypeCompteBancaireController::class);

        // Routes pour les types de prestations comptables
        Route::apiResource('types-prestations-comptables', TypePrestationComptableController::class);
        Route::get('types-prestations-comptables-plans', [TypePrestationComptableController::class, 'getPlanComptables']);

        // Routes pour les paramètres de structure
        Route::apiResource('parametre-structure', ParametreStructureController::class);
        Route::get('parametre-structure-options', [ParametreStructureController::class, 'getOptions']);
        
        // Routes pour les agents
        Route::prefix('agents')->group(function () {
            Route::get('/', [AgentController::class, 'getAllAgents']);
            Route::get('/{id}', [AgentController::class, 'getAgent']);
            Route::post('/', [AgentController::class, 'createAgent']);
            Route::put('/{id}', [AgentController::class, 'updateAgent']);
            Route::delete('/{id}', [AgentController::class, 'deleteAgent']);
        });
        
        // Routes pour les consultations
        Route::apiResource('consultations', ConsultationController::class);

        // Route pour le chat IA sur les consultations
        Route::post('consultations/chat', [ConsultationController::class, 'chat']);

        // Routes pour les prescriptions des consultations
        Route::prefix('consultations/{consultationId}')->group(function () {
            Route::get('prescriptions', [PrescriptionController::class, 'getAllPrescriptions']);
            Route::get('ordonnances', [PrescriptionController::class, 'getOrdonnances']);
            Route::get('prescription-examens', [PrescriptionController::class, 'getPrescriptionExamens']);
            Route::get('prescription-soins', [PrescriptionController::class, 'getPrescriptionSoins']);
        });
        
        // Route de test pour la validation des prescriptions
        Route::post('test-prescription-validation', function(\Illuminate\Http\Request $request) {
            try {
                $data = $request->all();
                
                // Test avec structure correcte
                $validData = [
                    'prescriptions' => [
                        [
                            'type' => 'medicament',
                            'medicament' => [
                                'nom' => 'Paracétamol',
                                'dosage' => '500mg',
                                'forme' => 'comprimé',
                                'quantite' => 20,
                                'posologie' => '1 comprimé 3 fois par jour'
                            ]
                        ],
                        [
                            'type' => 'examen',
                            'examen' => [
                                'nom' => 'Glycémie',
                                'type' => 'biologie',
                                'instructions' => 'À jeun'
                            ]
                        ],
                        [
                            'type' => 'acte',
                            'acte' => [
                                'nom' => 'Pansement',
                                'type' => 'soins',
                                'instructions' => 'Changer tous les jours'
                            ]
                        ]
                    ]
                ];
                
                return response()->json([
                    'success' => true,
                    'message' => 'Structure correcte acceptée',
                    'prescriptions_validated' => count($validData['prescriptions']),
                    'structure' => $validData
                ]);
                
            } catch (Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur de validation : ' . $e->getMessage()
                ], 400);
            }
        });
    });
});
