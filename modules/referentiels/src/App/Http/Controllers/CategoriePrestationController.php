<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Controllers\Controller;
use Asnec\Referentiels\App\Http\Request\StoreCategoriePrestationRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategoryPrestationRequest;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Illuminate\Http\Request;

class CategoriePrestationController extends ApiResponse
{
    public function getAllCategoriePrestations(): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestations = CategoriePrestation::with([
                'prestations.current_tarification',
                'tauxTvaVente',
                'tauxTvaAchat',
                'comptePlanComptableVente',
                'comptePlanComptableAchat'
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
                'tauxTvaVente',
                'tauxTvaAchat',
                'comptePlanComptableVente',
                'comptePlanComptableAchat'
            ])->findOrFail($id);
            
            // S'assurer que tous les champs sont bien présents dans la réponse
            $data = $categoriePrestation->toArray();
            
            // Debug: log les données pour vérification
            \Log::info('CategoriePrestation data:', [
                'id' => $id,
                'taux_tva_vente_id' => $categoriePrestation->taux_tva_vente_id,
                'taux_tva_achat_id' => $categoriePrestation->taux_tva_achat_id,
                'compte_plan_comptable_vente_id' => $categoriePrestation->compte_plan_comptable_vente_id,
                'compte_plan_comptable_achat_id' => $categoriePrestation->compte_plan_comptable_achat_id,
            ]);
            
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
            
            // Récupérer tous les champs nécessaires depuis la requête
            // Utiliser input() avec null par défaut pour s'assurer que les champs sont toujours inclus
            $createData = [
                'name' => $validated['name'],
                'code_categorie_prestation' => $validated['code_categorie_prestation'] ?? null,
                'taux_tva_vente_id' => $request->input('taux_tva_vente_id', null),
                'taux_tva_achat_id' => $request->input('taux_tva_achat_id', null),
                'compte_plan_comptable_vente_id' => $request->input('compte_plan_comptable_vente_id', null),
                'compte_plan_comptable_achat_id' => $request->input('compte_plan_comptable_achat_id', null),
                'slug' => \Illuminate\Support\Str::slug($request->name),
                'created_by' => auth()->user()->id,
            ];
            
            $categoriePrestation = CategoriePrestation::create($createData);
            
            // Recharger avec les relations pour la réponse
            $categoriePrestation->load([
                'tauxTvaVente',
                'tauxTvaAchat',
                'comptePlanComptableVente',
                'comptePlanComptableAchat'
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
            // Utiliser input() avec null par défaut pour s'assurer que les champs sont toujours inclus
            $updateData = [
                'name' => $validated['name'],
                'code_categorie_prestation' => $validated['code_categorie_prestation'] ?? null,
                'taux_tva_vente_id' => $request->input('taux_tva_vente_id', null),
                'taux_tva_achat_id' => $request->input('taux_tva_achat_id', null),
                'compte_plan_comptable_vente_id' => $request->input('compte_plan_comptable_vente_id', null),
                'compte_plan_comptable_achat_id' => $request->input('compte_plan_comptable_achat_id', null),
                'slug' => \Illuminate\Support\Str::slug($request->name),
                'updated_by' => auth()->user()->id,
            ];
            
            // Log pour debug
            \Log::info('Updating CategoriePrestation:', [
                'id' => $id,
                'updateData' => $updateData,
            ]);
            
            $categoriePrestation->update($updateData);
            
            // Recharger avec les relations pour la réponse
            $categoriePrestation->load([
                'tauxTvaVente',
                'tauxTvaAchat',
                'comptePlanComptableVente',
                'comptePlanComptableAchat'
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
