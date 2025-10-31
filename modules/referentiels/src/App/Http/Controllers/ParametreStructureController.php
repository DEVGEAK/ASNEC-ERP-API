<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use Asnec\Referentiels\App\Http\Requests\StoreParametreStructureRequest;
use Asnec\Referentiels\App\Http\Requests\UpdateParametreStructureRequest;
use Asnec\Referentiels\App\Interfaces\IParametreStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParametreStructureController
{
    protected IParametreStructureService $service;

    public function __construct(IParametreStructureService $service)
    {
        $this->service = $service;
    }

    /**
     * Affiche la liste des paramètres de structure
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['search', 'type_structure', 'ville', 'is_active', 'is_principale']);
            $parametres = $this->service->getAllParametresStructure($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Liste des paramètres de structure récupérée avec succès',
                'data' => $parametres
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des paramètres de structure',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un paramètre de structure spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $parametre = $this->service->getParametreStructureById($id);

            if (!$parametre) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Paramètre de structure non trouvé',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Paramètre de structure récupéré avec succès',
                'data' => $parametre
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération du paramètre de structure',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée un nouveau paramètre de structure
     */
    public function store(StoreParametreStructureRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            
            // Récupérer le fichier logo si présent
            if ($request->hasFile('logo')) {
                $data['logo'] = $request->file('logo');
            }

            $parametre = $this->service->createParametreStructure($data);

            return response()->json([
                'status' => true,
                'msg' => 'Paramètre de structure créé avec succès',
                'data' => $parametre
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création du paramètre de structure',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour un paramètre de structure
     */
    public function update(UpdateParametreStructureRequest $request, int $id): JsonResponse
    {
        try {
            $data = $request->validated();
            
            // Récupérer le fichier logo si présent
            if ($request->hasFile('logo')) {
                $data['logo'] = $request->file('logo');
            }

            $parametre = $this->service->updateParametreStructure($id, $data);

            return response()->json([
                'status' => true,
                'msg' => 'Paramètre de structure mis à jour avec succès',
                'data' => $parametre
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du paramètre de structure',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime un paramètre de structure
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->deleteParametreStructure($id);

            return response()->json([
                'status' => true,
                'msg' => 'Paramètre de structure supprimé avec succès',
                'data' => null
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du paramètre de structure',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les options pour les formulaires
     */
    public function getOptions(): JsonResponse
    {
        try {
            $options = $this->service->getOptions();

            return response()->json([
                'status' => true,
                'msg' => 'Options récupérées avec succès',
                'data' => $options
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des options',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère la structure principale
     */
    public function getPrincipale(): JsonResponse
    {
        try {
            $parametre = $this->service->getStructurePrincipale();

            return response()->json([
                'status' => true,
                'msg' => 'Structure principale récupérée avec succès',
                'data' => $parametre
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de la structure principale',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}

