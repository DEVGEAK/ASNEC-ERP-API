<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Controllers\Controller;
use Asnec\Stocks\App\Http\Request\StoreCategoriePrestationRequest;
use Asnec\Stocks\App\Http\Request\UpdateCategoryPrestationRequest;
use Asnec\Stocks\App\Models\CategoriePrestation;
use Illuminate\Http\Request;

class CategoriePrestationController extends ApiResponse
{
    public function getAllCategoriePrestations(): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestations = CategoriePrestation::with([
                'prestations.current_tarification',
                'taxes',
                'compteStockPlanComptable',
                'compteVariationStockPlanComptable',
                'compteVentePlanComptable',
                'compteAchatPlanComptable'
            ])->get();
            return $this->sendSuccessResponse('Liste des categories prestations', $categoriePrestations);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCategoriePrestationById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::with([
                'prestations',
                'taxes',
                'compteStockPlanComptable',
                'compteVariationStockPlanComptable',
                'compteVentePlanComptable',
                'compteAchatPlanComptable'
            ])->findOrFail($id);
            
            return $this->sendSuccessResponse('Detail de la categorie prestation', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createCategoriePrestation(StoreCategoriePrestationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Valider d'abord la requête
            $validated = $request->validated();
            
            // Assigner automatiquement les comptes par défaut si non fournis
            $compteDefautVenteId = $request->input('compte_defaut_vente_id', null);
            $compteDefautAchatId = $request->input('compte_defaut_achat_id', null);
            
            if (!$compteDefautVenteId) {
                // Chercher le compte avec code 701 (vente)
                $compteVente = \Asnec\Comptabilite\App\Models\PlanComptableInstance::where('code', '701')
                    ->orWhere('code', 'LIKE', '701%')
                    ->first();
                if ($compteVente) {
                    $compteDefautVenteId = $compteVente->id;
                }
            }
            
            if (!$compteDefautAchatId) {
                // Chercher le compte avec code 601 (achat)
                $compteAchat = \Asnec\Comptabilite\App\Models\PlanComptableInstance::where('code', '601')
                    ->orWhere('code', 'LIKE', '601%')
                    ->first();
                if ($compteAchat) {
                    $compteDefautAchatId = $compteAchat->id;
                }
            }
            
            // Récupérer tous les champs nécessaires depuis la requête
            $createData = [
                'name' => $validated['name'],
                'code_categorie_prestation' => $validated['code_categorie_prestation'] ?? null,
                'type' => $validated['type'] ?? 'SERVICE',
                'compte_stock_plan_comptable_id' => $request->input('compte_stock_plan_comptable_id', null),
                'compte_variation_stock_plan_comptable_id' => $request->input('compte_variation_stock_plan_comptable_id', null),
                'compte_plan_comptable_vente_id' => $request->input('compte_plan_comptable_vente_id', null),
                'compte_plan_comptable_achat_id' => $request->input('compte_plan_comptable_achat_id', null),
                'compte_defaut_vente_id' => $compteDefautVenteId,
                'compte_defaut_achat_id' => $compteDefautAchatId,
                'slug' => \Illuminate\Support\Str::slug($request->name),
                'created_by' => auth()->user()->id,
            ];
            
            $categoriePrestation = CategoriePrestation::create($createData);
            
            // Attacher les taxes si fournies
            if ($request->has('taxe_ids') && is_array($request->input('taxe_ids'))) {
                $categoriePrestation->taxes()->attach($request->input('taxe_ids'));
            }
            
            // Recharger avec les relations pour la réponse
            $categoriePrestation->load([
                'taxes',
                'compteStockPlanComptable',
                'compteVariationStockPlanComptable',
                'compteVentePlanComptable',
                'compteAchatPlanComptable'
            ]);
            
            return $this->sendSuccessResponse('Categorie prestation cree avec succes', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategoriePrestation(UpdateCategoryPrestationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::findOrFail($id);
            
            // Valider d'abord la requête
            $validated = $request->validated();
            
            // Récupérer tous les champs nécessaires depuis la requête
            // Assigner automatiquement les comptes par défaut si non fournis et non déjà définis
            $compteDefautVenteId = $request->input('compte_defaut_vente_id', null);
            $compteDefautAchatId = $request->input('compte_defaut_achat_id', null);
            
            if (!$compteDefautVenteId && !$categoriePrestation->compte_defaut_vente_id) {
                // Chercher le compte avec code 701 (vente)
                $compteVente = \Asnec\Comptabilite\App\Models\PlanComptableInstance::where('code', '701')
                    ->orWhere('code', 'LIKE', '701%')
                    ->first();
                if ($compteVente) {
                    $compteDefautVenteId = $compteVente->id;
                }
            } elseif (!$compteDefautVenteId) {
                $compteDefautVenteId = $categoriePrestation->compte_defaut_vente_id;
            }
            
            if (!$compteDefautAchatId && !$categoriePrestation->compte_defaut_achat_id) {
                // Chercher le compte avec code 601 (achat)
                $compteAchat = \Asnec\Comptabilite\App\Models\PlanComptableInstance::where('code', '601')
                    ->orWhere('code', 'LIKE', '601%')
                    ->first();
                if ($compteAchat) {
                    $compteDefautAchatId = $compteAchat->id;
                }
            } elseif (!$compteDefautAchatId) {
                $compteDefautAchatId = $categoriePrestation->compte_defaut_achat_id;
            }
            
            $updateData = [
                'name' => $validated['name'],
                'code_categorie_prestation' => $validated['code_categorie_prestation'] ?? null,
                'type' => $validated['type'] ?? 'SERVICE',
                'compte_stock_plan_comptable_id' => $request->input('compte_stock_plan_comptable_id', null),
                'compte_variation_stock_plan_comptable_id' => $request->input('compte_variation_stock_plan_comptable_id', null),
                'compte_plan_comptable_vente_id' => $request->input('compte_plan_comptable_vente_id', null),
                'compte_plan_comptable_achat_id' => $request->input('compte_plan_comptable_achat_id', null),
                'compte_defaut_vente_id' => $compteDefautVenteId,
                'compte_defaut_achat_id' => $compteDefautAchatId,
                'slug' => \Illuminate\Support\Str::slug($request->name),
                'updated_by' => auth()->user()->id,
            ];
            
            $categoriePrestation->update($updateData);
            
            // Synchroniser les taxes si fournies
            if ($request->has('taxe_ids')) {
                $taxeIds = $request->input('taxe_ids', []);
                $categoriePrestation->taxes()->sync($taxeIds);
            }
            
            // Recharger avec les relations pour la réponse
            $categoriePrestation->load([
                'taxes',
                'compteStockPlanComptable',
                'compteVariationStockPlanComptable',
                'compteVentePlanComptable',
                'compteAchatPlanComptable'
            ]);
            
            return $this->sendSuccessResponse('Categorie prestation modifie avec succes', $categoriePrestation);
        } catch (\Exception $e) {
            \Log::error('Error updating CategoriePrestation:', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategoriePrestation(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::findOrFail($id);
            $categoriePrestation->delete();
            return $this->sendSuccessResponse($categoriePrestation, 'Categorie prestation supprime avec succes');
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

