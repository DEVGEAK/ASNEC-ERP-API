<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Depenses\App\Http\Requests\BonCaisseRequest;
use Asnec\Depenses\App\Services\BonCaisseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BonCaisseController extends Controller
{
    protected $bonCaisseService;

    public function __construct(BonCaisseService $bonCaisseService)
    {
        $this->bonCaisseService = $bonCaisseService;
    }

    /**
     * Afficher tous les bons de caisse
     */
    public function index(): JsonResponse
    {
        try {
            $bonCaisses = $this->bonCaisseService->getAllBonCaisses();
            return response()->json([
                'success' => true,
                'data' => $bonCaisses
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des bons de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher tous les bons de caisse par département
     */
    public function getBonCaissesByDepartmentId(): JsonResponse
    {
        try {
            $bonCaisses = $this->bonCaisseService->getAllBonCaissesByDepartmentId();
            return response()->json([
                'success' => true,
                'data' => $bonCaisses
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des bons de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher un bon de caisse spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $bonCaisse = $this->bonCaisseService->getBonCaisseById($id);
            return response()->json([
                'success' => true,
                'data' => $bonCaisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Créer un nouveau bon de caisse
     */
    public function store(BonCaisseRequest $request): JsonResponse
    {
        try {
            $bonCaisse = $this->bonCaisseService->createBonCaisse($request->validated());
            return response()->json([
                'success' => true,
                'message' => 'Bon de caisse créé avec succès',
                'data' => $bonCaisse
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour un bon de caisse
     */
    public function update(BonCaisseRequest $request, int $id): JsonResponse
    {
        try {
            $bonCaisse = $this->bonCaisseService->updateBonCaisse($request->validated(), $id);
            return response()->json([
                'success' => true,
                'message' => 'Bon de caisse mis à jour avec succès',
                'data' => $bonCaisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un bon de caisse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->bonCaisseService->deleteBonCaisse($id);
            return response()->json([
                'success' => true,
                'message' => 'Bon de caisse supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Valider un bon de caisse
     */
    public function valider(int $id): JsonResponse
    {
        try {
            $bonCaisse = $this->bonCaisseService->validerBonCaisse($id);
            return response()->json([
                'success' => true,
                'message' => 'Bon de caisse validé avec succès',
                'data' => $bonCaisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rejeter un bon de caisse
     */
    public function rejeter(int $id): JsonResponse
    {
        try {
            $bonCaisse = $this->bonCaisseService->rejeterBonCaisse($id);
            return response()->json([
                'success' => true,
                'message' => 'Bon de caisse rejeté avec succès',
                'data' => $bonCaisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du rejet du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Traitement du bon de caisse (paiement ou rejet)
     */
    public function traitementBonCaisse(Request $request, int $id): JsonResponse
    {
        try {
            $request->validate([
                'action' => 'required|in:approuver,rejeter',
                'observations' => 'nullable|string'
            ]);

            $bonCaisse = $this->bonCaisseService->traitementBonCaisse(
                $id,
                $request->action,
                $request->observations
            );

            $message = $request->action === 'approuver' 
                ? 'Bon de caisse approuvé et mis en instance de paiement' 
                : 'Bon de caisse rejeté';

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $bonCaisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du traitement du bon de caisse: ' . $e->getMessage()
            ], 500);
        }
    }
}
