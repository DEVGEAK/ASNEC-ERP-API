<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\CategorieExamen;
use Asnec\Referentiels\App\Http\Request\StoreCategorieExamenRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategorieExamenRequest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategorieExamenController extends ApiResponse
{
    protected $relations = [
        'department',
        'createdBy',
        'updatedBy'
    ];

    /**
     * Afficher la liste des catégories d'examens
     */
    public function index(Request $request)
    {
        try {
            $query = CategorieExamen::with($this->relations);

            // Filtrer par département si spécifié
            if ($request->has('department_id')) {
                $query->byDepartment($request->department_id);
            }

            // Filtrer par statut si spécifié
            if ($request->has('status')) {
                $query->where('status', $request->boolean('status'));
            }

            // Filtrer les actifs seulement
            if ($request->boolean('actif_only')) {
                $query->actif();
            }

            // Recherche par terme
            if ($request->has('search') && !empty($request->search)) {
                $query->search($request->search);
            }

            // Ordonner par code par défaut
            $query->orderBy('code', 'asc');

            // Pagination ou tous les résultats
            if ($request->has('per_page')) {
                $items = $query->paginate($request->get('per_page', 15));
            } else {
                $items = $query->get();
            }

            return $this->sendSuccessResponse("Liste des catégories d'examens", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Afficher une catégorie d'examen spécifique
     */
    public function show($id)
    {
        try {
            $item = CategorieExamen::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Catégorie d'examen trouvée", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une nouvelle catégorie d'examen
     */
    public function store(StoreCategorieExamenRequest $request)
    {
        try {
            DB::beginTransaction();

            $validatedData = $request->validated();

            // Ajouter l'ID de l'utilisateur qui crée
            if (auth()->check()) {
                $validatedData['created_by'] = auth()->id();
            }

            $item = CategorieExamen::create($validatedData);

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Catégorie d'examen créée avec succès", $item, 201);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour une catégorie d'examen
     */
    public function update(UpdateCategorieExamenRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $item = CategorieExamen::findOrFail($id);
            $validatedData = $request->validated();

            // Ajouter l'ID de l'utilisateur qui modifie
            if (auth()->check()) {
                $validatedData['updated_by'] = auth()->id();
            }

            $item->update($validatedData);

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Catégorie d'examen mise à jour avec succès", $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une catégorie d'examen (soft delete)
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $item = CategorieExamen::findOrFail($id);
            $item->delete();

            DB::commit();

            return $this->sendSuccessResponse("Catégorie d'examen supprimée avec succès");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Restaurer une catégorie d'examen supprimée
     */
    public function restore($id)
    {
        try {
            DB::beginTransaction();

            $item = CategorieExamen::withTrashed()->findOrFail($id);
            $item->restore();

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Catégorie d'examen restaurée avec succès", $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les catégories d'examens actives
     */
    public function active()
    {
        try {
            $items = CategorieExamen::with($this->relations)
                ->actif()
                ->orderBy('code', 'asc')
                ->get();

            return $this->sendSuccessResponse("Catégories d'examens actives", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les statistiques des catégories d'examens
     */
    public function statistics()
    {
        try {
            $total = CategorieExamen::count();
            $actives = CategorieExamen::actif()->count();
            $inactives = $total - $actives;

            $parDepartement = CategorieExamen::with('department')
                ->select('department_id', DB::raw('count(*) as total'))
                ->groupBy('department_id')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->department->name ?? 'Non défini' => $item->total];
                });

            $stats = [
                'total' => $total,
                'actives' => $actives,
                'inactives' => $inactives,
                'pourcentage_actives' => $total > 0 ? round(($actives / $total) * 100, 2) : 0,
                'par_departement' => $parDepartement
            ];

            return $this->sendSuccessResponse("Statistiques des catégories d'examens", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifier l'unicité du code
     */
    public function checkCode(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string',
                'id' => 'nullable|integer'
            ]);

            $query = CategorieExamen::byCode($request->code);

            // Exclure l'ID actuel lors de la modification
            if ($request->has('id')) {
                $query->where('id', '!=', $request->id);
            }

            $exists = $query->exists();

            return response()->json([
                'available' => !$exists,
                'message' => $exists ? 'Ce code est déjà utilisé' : 'Code disponible'
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatus($id)
    {
        try {
            DB::beginTransaction();

            $item = CategorieExamen::findOrFail($id);
            $item->status = !$item->status;

            if (auth()->check()) {
                $item->updated_by = auth()->id();
            }

            $item->save();

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            $message = $item->status ? 'Catégorie d\'examen activée' : 'Catégorie d\'examen désactivée';
            return $this->sendSuccessResponse($message, $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les catégories d'examens par département
     */
    public function getByDepartment($departmentId)
    {
        try {
            $items = CategorieExamen::with($this->relations)
                ->byDepartment($departmentId)
                ->actif()
                ->orderBy('code', 'asc')
                ->get();

            return $this->sendSuccessResponse("Catégories d'examens du département", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}