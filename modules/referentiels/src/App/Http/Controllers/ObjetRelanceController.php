<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\ObjetRelance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ObjetRelanceController extends ApiResponse
{
    /**
     * Charger les relations de manière sécurisée
     */
    private function loadObjetRelanceRelations(ObjetRelance $objetRelance): void
    {
        if (!is_null($objetRelance->getAttribute('created_by'))) {
            $objetRelance->load(['created_by']);
        }

        if (!is_null($objetRelance->getAttribute('updated_by'))) {
            $objetRelance->load(['updated_by']);
        }
    }

    /**
     * Récupérer tous les objets de relance
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $query = ObjetRelance::query();

            // Filtres
            if ($request->has('actif') && $request->actif !== null) {
                $query->where('actif', $request->boolean('actif'));
            }

            if ($request->has('search') && !empty($request->search)) {
                $query->byName($request->search);
            }

            // Tri
            $sortBy = $request->get('sort_by', 'name');
            $sortOrder = $request->get('sort_order', 'asc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = min($request->get('per_page', 15), 100);
            $objetsRelance = $query->paginate($perPage);

            return $this->sendSuccessResponse("Objets de relance récupérés", $objetsRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer un objet de relance spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = ObjetRelance::findOrFail($id);
            $this->loadObjetRelanceRelations($objetRelance);

            return $this->sendSuccessResponse("Objet de relance trouvé", $objetRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer un nouvel objet de relance
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Validation
            $validatedData = $request->validate([
                'name' => 'required|string|max:100|unique:objet_relances,name',
                'description' => 'nullable|string',
                'actif' => 'nullable|boolean'
            ]);

            $objetRelance = ObjetRelance::create([
                'name' => $validatedData['name'],
                'description' => $validatedData['description'] ?? null,
                'actif' => $validatedData['actif'] ?? true,
                'created_by' => auth()->id(),
            ]);

            $this->loadObjetRelanceRelations($objetRelance);

            return $this->sendSuccessResponse("Objet de relance créé avec succès", $objetRelance);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour un objet de relance
     */
    public function update(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = ObjetRelance::findOrFail($id);

            // Validation
            $validatedData = $request->validate([
                'name' => 'required|string|max:100|unique:objet_relances,name,' . $id,
                'description' => 'nullable|string',
                'actif' => 'nullable|boolean'
            ]);

            $objetRelance->update([
                'name' => $validatedData['name'],
                'description' => $validatedData['description'] ?? null,
                'actif' => $validatedData['actif'] ?? $objetRelance->actif,
                'updated_by' => auth()->id(),
            ]);

            $this->loadObjetRelanceRelations($objetRelance);

            return $this->sendSuccessResponse("Objet de relance mis à jour avec succès", $objetRelance);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer un objet de relance
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = ObjetRelance::findOrFail($id);

            // Vérifier s'il y a des suivis associés
            $nombreSuivis = $objetRelance->suivis()->count();
            if ($nombreSuivis > 0) {
                return $this->sendErrorResponse(
                    "Impossible de supprimer cet objet de relance car il est utilisé dans {$nombreSuivis} suivi(s)",
                    [],
                    400
                );
            }

            $objetRelance->delete();

            return $this->sendSuccessResponse("Objet de relance supprimé avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les objets de relance actifs pour les sélecteurs
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $objetsRelance = ObjetRelance::actifs()
                                       ->orderBy('name')
                                       ->get(['id', 'name', 'description']);

            return $this->sendSuccessResponse("Objets de relance actifs", $objetsRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = ObjetRelance::findOrFail($id);

            $objetRelance->update([
                'actif' => !$objetRelance->actif,
                'updated_by' => auth()->id()
            ]);

            $status = $objetRelance->actif ? 'activé' : 'désactivé';

            return $this->sendSuccessResponse("Objet de relance {$status} avec succès", $objetRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les statistiques des objets de relance
     */
    public function getStatistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = [
                'total' => ObjetRelance::count(),
                'actifs' => ObjetRelance::actifs()->count(),
                'inactifs' => ObjetRelance::where('actif', false)->count(),
                'avec_suivis' => ObjetRelance::has('suivis')->count(),
                'sans_suivis' => ObjetRelance::doesntHave('suivis')->count()
            ];

            return $this->sendSuccessResponse("Statistiques des objets de relance", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}