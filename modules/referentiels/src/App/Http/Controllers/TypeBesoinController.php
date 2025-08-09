<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\TypeBesoin;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TypeBesoinController extends ApiResponse
{
    /**
     * Affiche la liste des types de besoins
     */
    public function index(): JsonResponse
    {
        $typeBesoins = TypeBesoin::all();
        return $this->sendSuccessResponse("Liste des types de besoins", $typeBesoins);
    }

    /**
     * Enregistre un nouveau type de besoin
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'libelle' => 'required|string|max:255|unique:type_besoins'
        ]);

        $typeBesoin = TypeBesoin::create($request->all());

        return $this->sendSuccessResponse("Type de besoin créé avec succès", $typeBesoin);
    }

    /**
     * Affiche un type de besoin spécifique
     */
    public function show(TypeBesoin $typeBesoin): JsonResponse
    {
        return $this->sendSuccessResponse("Type de besoin", $typeBesoin);
    }

    /**
     * Met à jour un type de besoin
     */
    public function update(Request $request, TypeBesoin $typeBesoin): JsonResponse
    {
        $request->validate([
            'libelle' => 'required|string|max:255|unique:type_besoins,libelle,' . $typeBesoin->id
        ]);

        $typeBesoin->update($request->all());

        return $this->sendSuccessResponse("Type de besoin mis à jour avec succès", $typeBesoin);
    }

    /**
     * Supprime un type de besoin
     */
    public function destroy(TypeBesoin $typeBesoin): JsonResponse
    {
        $typeBesoin->delete();

        return $this->sendSuccessResponse("Type de besoin supprimé avec succès");
    }
} 