<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\IDeclarationTvaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class DeclarationTvaController extends Controller
{
    protected IDeclarationTvaService $declarationService;

    public function __construct(IDeclarationTvaService $declarationService)
    {
        $this->declarationService = $declarationService;
    }

    /**
     * Liste toutes les déclarations
     */
    public function index(): JsonResponse
    {
        try {
            $declarations = $this->declarationService->all();
            return response()->json([
                'status' => true,
                'data' => $declarations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une déclaration spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $declaration = $this->declarationService->find($id);
            return response()->json([
                'status' => true,
                'data' => $declaration
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Crée une nouvelle déclaration
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|exists:entreprises,id',
                'exercice_id' => 'required|exists:exercices_comptables,id',
                'regime_tva_id' => 'required|exists:regimes_tva,id',
                'periode_debut' => 'required|date',
                'periode_fin' => 'required|date|after:periode_debut',
                'type_declaration' => 'nullable|in:mensuelle,trimestrielle,annuelle,rectificative',
                'date_limite_depot' => 'required|date',
                'date_limite_paiement' => 'nullable|date',
                'date_declaration' => 'nullable|date',
                'credit_tva_anterieur' => 'nullable|numeric|min:0',
                'credit_tva_reporte' => 'nullable|numeric|min:0',
                'tva_collectee' => 'nullable|numeric|min:0',
                'tva_deductible' => 'nullable|numeric|min:0',
                'tva_a_payer' => 'nullable|numeric',
                'statut' => 'nullable|in:brouillon,validee,teledeclaree,payee,annulee',
                'date_teledeclaration' => 'nullable|date',
                'reference_teledeclaration' => 'nullable|string|max:100',
                'date_paiement' => 'nullable|date',
                'mode_paiement' => 'nullable|string|max:50',
                'reference_paiement' => 'nullable|string|max:100',
                'commentaires' => 'nullable|string',
                'observations' => 'nullable|string' // Alias pour compatibilité
            ]);
            
            // Mapper observations vers commentaires si nécessaire
            if (isset($validated['observations']) && !isset($validated['commentaires'])) {
                $validated['commentaires'] = $validated['observations'];
            }

            $declaration = $this->declarationService->create($validated);

            return response()->json([
                'status' => true,
                'data' => $declaration,
                'msg' => 'Déclaration créée avec succès'
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour une déclaration
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'sometimes|exists:entreprises,id',
                'exercice_id' => 'sometimes|exists:exercices_comptables,id',
                'regime_tva_id' => 'sometimes|exists:regimes_tva,id',
                'periode_debut' => 'sometimes|date',
                'periode_fin' => 'sometimes|date|after:periode_debut',
                'type_declaration' => 'nullable|in:mensuelle,trimestrielle,annuelle,rectificative',
                'date_limite_depot' => 'sometimes|date',
                'date_limite_paiement' => 'nullable|date',
                'date_declaration' => 'nullable|date',
                'credit_tva_anterieur' => 'nullable|numeric|min:0',
                'credit_tva_reporte' => 'nullable|numeric|min:0',
                'tva_collectee' => 'nullable|numeric|min:0',
                'tva_deductible' => 'nullable|numeric|min:0',
                'tva_a_payer' => 'nullable|numeric',
                'statut' => 'nullable|in:brouillon,validee,teledeclaree,payee,annulee',
                'date_teledeclaration' => 'nullable|date',
                'reference_teledeclaration' => 'nullable|string|max:100',
                'date_paiement' => 'nullable|date',
                'mode_paiement' => 'nullable|string|max:50',
                'reference_paiement' => 'nullable|string|max:100',
                'commentaires' => 'nullable|string',
                'observations' => 'nullable|string' // Alias pour compatibilité
            ]);
            
            // Mapper observations vers commentaires si nécessaire
            if (isset($validated['observations']) && !isset($validated['commentaires'])) {
                $validated['commentaires'] = $validated['observations'];
            }

            $declaration = $this->declarationService->update($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $declaration,
                'msg' => 'Déclaration mise à jour avec succès'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime une déclaration
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->declarationService->delete($id);
            return response()->json([
                'status' => true,
                'msg' => 'Déclaration supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les déclarations par statut
     */
    public function byStatut($statut): JsonResponse
    {
        try {
            $declarations = $this->declarationService->getByStatut($statut);
            return response()->json([
                'status' => true,
                'data' => $declarations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les déclarations par entreprise
     */
    public function byEntreprise($entrepriseId): JsonResponse
    {
        try {
            $declarations = $this->declarationService->getByEntreprise($entrepriseId);
            return response()->json([
                'status' => true,
                'data' => $declarations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les déclarations par exercice
     */
    public function byExercice($exerciceId): JsonResponse
    {
        try {
            $declarations = $this->declarationService->getByExercice($exerciceId);
            return response()->json([
                'status' => true,
                'data' => $declarations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Valide une déclaration
     */
    public function valider($id): JsonResponse
    {
        try {
            $declaration = $this->declarationService->valider($id);
            return response()->json([
                'status' => true,
                'data' => $declaration,
                'msg' => 'Déclaration validée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Télédéclare une déclaration
     */
    public function teledeclarer(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'reference_teledeclaration' => 'nullable|string|max:100'
            ]);

            $declaration = $this->declarationService->teledeclarer($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $declaration,
                'msg' => 'Déclaration télédéclarée avec succès'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Marque une déclaration comme payée
     */
    public function marquerPayee(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'date_paiement' => 'nullable|date',
                'mode_paiement' => 'nullable|string|max:50',
                'reference_paiement' => 'nullable|string|max:100'
            ]);

            $declaration = $this->declarationService->marquerPayee($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $declaration,
                'msg' => 'Déclaration marquée comme payée'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calcule les montants d'une déclaration
     */
    public function calculerMontants($id): JsonResponse
    {
        try {
            $declaration = $this->declarationService->calculerMontants($id);
            return response()->json([
                'status' => true,
                'data' => $declaration,
                'msg' => 'Montants calculés avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Génère le PDF d'une déclaration
     */
    public function genererPdf($id): JsonResponse
    {
        try {
            $pdf = $this->declarationService->genererPdf($id);
            return response()->json([
                'status' => true,
                'data' => $pdf,
                'msg' => 'PDF généré avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }
}
