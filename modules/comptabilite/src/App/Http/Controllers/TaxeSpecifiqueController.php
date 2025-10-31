<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\ITaxeSpecifiqueService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class TaxeSpecifiqueController extends Controller
{
    protected ITaxeSpecifiqueService $taxeService;

    public function __construct(ITaxeSpecifiqueService $taxeService)
    {
        $this->taxeService = $taxeService;
    }

    /**
     * Liste toutes les taxes spécifiques
     */
    public function index(): JsonResponse
    {
        try {
            $taxes = $this->taxeService->all();
            return response()->json([
                'status' => true,
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une taxe spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $taxe = $this->taxeService->find($id);
            return response()->json([
                'status' => true,
                'data' => $taxe
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Crée une nouvelle taxe spécifique
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|exists:entreprises,id',
                'code_taxe' => 'required|string|max:20',
                'libelle' => 'required|string|max:100',
                'type_taxe' => 'required|in:impot_societes,taxe_locale,contribution_speciale,autre',
                'taux_pourcentage' => 'nullable|numeric|min:0|max:100',
                'montant_fixe' => 'nullable|numeric|min:0',
                'base_calcul' => 'nullable|in:resultat_net,chiffre_affaires,valeur_ajoutee,autre',
                'periodicite' => 'nullable|in:mensuelle,trimestrielle,semestrielle,annuelle',
                'compte_charge_id' => 'nullable|exists:plan_comptable,id',
                'compte_dette_id' => 'nullable|exists:plan_comptable,id',
                'date_debut_validite' => 'nullable|date',
                'date_fin_validite' => 'nullable|date|after:date_debut_validite',
                'actif' => 'boolean',
                'description' => 'nullable|string'
            ]);
            
            // Mapper libelle vers libelle_taxe pour le modèle
            if (isset($validated['libelle'])) {
                $validated['libelle_taxe'] = $validated['libelle'];
            }
            
            // Mapper montant_fixe vers montant_forfaitaire pour le modèle
            if (isset($validated['montant_fixe'])) {
                $validated['montant_forfaitaire'] = $validated['montant_fixe'];
            }

            $taxe = $this->taxeService->create($validated);

            return response()->json([
                'status' => true,
                'data' => $taxe,
                'msg' => 'Taxe spécifique créée avec succès'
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
     * Met à jour une taxe spécifique
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'sometimes|exists:entreprises,id',
                'code_taxe' => 'sometimes|string|max:20',
                'libelle' => 'sometimes|string|max:100',
                'type_taxe' => 'sometimes|in:impot_societes,taxe_locale,contribution_speciale,autre',
                'taux_pourcentage' => 'nullable|numeric|min:0|max:100',
                'montant_fixe' => 'nullable|numeric|min:0',
                'base_calcul' => 'nullable|in:resultat_net,chiffre_affaires,valeur_ajoutee,autre',
                'periodicite' => 'nullable|in:mensuelle,trimestrielle,semestrielle,annuelle',
                'compte_charge_id' => 'nullable|exists:plan_comptable,id',
                'compte_dette_id' => 'nullable|exists:plan_comptable,id',
                'date_debut_validite' => 'nullable|date',
                'date_fin_validite' => 'nullable|date|after:date_debut_validite',
                'actif' => 'boolean',
                'description' => 'nullable|string'
            ]);
            
            // Mapper libelle vers libelle_taxe pour le modèle
            if (isset($validated['libelle'])) {
                $validated['libelle_taxe'] = $validated['libelle'];
            }
            
            // Mapper montant_fixe vers montant_forfaitaire pour le modèle
            if (isset($validated['montant_fixe'])) {
                $validated['montant_forfaitaire'] = $validated['montant_fixe'];
            }

            $taxe = $this->taxeService->update($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $taxe,
                'msg' => 'Taxe spécifique mise à jour avec succès'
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
     * Supprime une taxe spécifique
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->taxeService->delete($id);
            return response()->json([
                'status' => true,
                'msg' => 'Taxe spécifique supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taxes actives
     */
    public function actives(): JsonResponse
    {
        try {
            $taxes = $this->taxeService->getActives();
            return response()->json([
                'status' => true,
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taxes par entreprise
     */
    public function byEntreprise($entrepriseId): JsonResponse
    {
        try {
            $taxes = $this->taxeService->getByEntreprise($entrepriseId);
            return response()->json([
                'status' => true,
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taxes par type
     */
    public function byType($type): JsonResponse
    {
        try {
            $taxes = $this->taxeService->getByType($type);
            return response()->json([
                'status' => true,
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active/Désactive une taxe
     */
    public function toggleActif($id): JsonResponse
    {
        try {
            $taxe = $this->taxeService->toggleActif($id);
            return response()->json([
                'status' => true,
                'data' => $taxe,
                'msg' => 'Statut modifié avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }
}
