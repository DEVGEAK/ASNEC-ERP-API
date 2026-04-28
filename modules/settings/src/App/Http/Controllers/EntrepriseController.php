<?php

namespace Asnec\Settings\App\Http\Controllers;

use Asnec\Settings\App\Interfaces\IEntrepriseService;
use Asnec\Settings\App\Http\Requests\StoreEntrepriseRequest;
use Asnec\Settings\App\Http\Requests\UpdateEntrepriseRequest;
use Asnec\Settings\App\Models\Entreprise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

class EntrepriseController extends Controller
{
    protected IEntrepriseService $service;

    public function __construct(IEntrepriseService $service)
    {
        $this->service = $service;
    }

    public function index(): JsonResponse
    {
        try {
            $entreprises = $this->service->getAllEntreprises();
            return response()->json([
                'status' => true,
                'msg' => 'Entreprises récupérées avec succès',
                'data' => $entreprises
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des entreprises',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $entreprise = $this->service->getEntrepriseById($id);
            if (!$entreprise) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Entreprise non trouvée',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Entreprise récupérée avec succès',
                'data' => $entreprise
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de l\'entreprise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    public function store(StoreEntrepriseRequest $request): JsonResponse
    {
        try {
            $entreprise = $this->service->createEntreprise($request->validated());
            return response()->json([
                'status' => true,
                'msg' => 'Entreprise créée avec succès',
                'data' => $entreprise
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création de l\'entreprise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    public function update(UpdateEntrepriseRequest $request, int $id): JsonResponse
    {
        try {
            $entreprise = $this->service->updateEntreprise($id, $request->validated());
            if (!$entreprise) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Entreprise non trouvée',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Entreprise mise à jour avec succès',
                'data' => $entreprise
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de l\'entreprise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $deleted = $this->service->deleteEntreprise($id);
            if (!$deleted) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Entreprise non trouvée ou non supprimée',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Entreprise supprimée avec succès',
                'data' => null
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de l\'entreprise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    public function uploadLogo(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        try {
            $entreprise = Entreprise::find($id);
            if (!$entreprise) {
                return response()->json(['status' => false, 'msg' => 'Entreprise non trouvée'], 404);
            }

            // Supprimer l'ancien logo
            if ($entreprise->logo_path && Storage::disk('public')->exists($entreprise->logo_path)) {
                Storage::disk('public')->delete($entreprise->logo_path);
            }

            $file = $request->file('logo');
            $ext  = $file->getClientOriginalExtension();
            $path = $file->storeAs('logos/entreprises/' . $id, 'logo.' . $ext, 'public');

            $entreprise->update(['logo_path' => $path]);

            return response()->json([
                'status' => true,
                'msg'    => 'Logo mis à jour avec succès.',
                'data'   => $entreprise,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'msg' => $e->getMessage()], 500);
        }
    }

    public function getActives(): JsonResponse
    {
        try {
            $entreprises = $this->service->getActives();
            return response()->json([
                'status' => true,
                'msg' => 'Entreprises actives récupérées avec succès',
                'data' => $entreprises
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des entreprises actives',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleActif(int $id): JsonResponse
    {
        try {
            $entreprise = $this->service->toggleActif($id);
            if (!$entreprise) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Entreprise non trouvée',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Entreprise mise à jour avec succès',
                'data' => $entreprise
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de l\'entreprise',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}
