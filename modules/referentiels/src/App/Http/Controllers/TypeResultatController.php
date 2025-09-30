<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\TypeResultat;
use Asnec\Referentiels\App\Http\Request\StoreTypeResultatRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTypeResultatRequest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TypeResultatController extends ApiResponse
{
    protected $relations = [
        'createdBy',
        'updatedBy'
    ];

    /**
     * Afficher la liste des types de résultats
     */
    public function index(Request $request)
    {
        try {
            $query = TypeResultat::with($this->relations);

            // Filtrer par statut si spécifié
            if ($request->has('actif')) {
                $query->where('actif', $request->boolean('actif'));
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

            return $this->sendSuccessResponse("Liste des types de résultats", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Afficher un type de résultat spécifique
     */
    public function show($id)
    {
        try {
            $item = TypeResultat::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Type de résultat trouvé", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer un nouveau type de résultat
     */
    public function store(StoreTypeResultatRequest $request)
    {
        try {
            DB::beginTransaction();

            $validatedData = $request->validated();

            // Ajouter l'ID de l'utilisateur qui crée
            if (auth()->check()) {
                $validatedData['created_by'] = auth()->id();
            }

            $item = TypeResultat::create($validatedData);

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Type de résultat créé avec succès", $item, 201);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour un type de résultat
     */
    public function update(UpdateTypeResultatRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $item = TypeResultat::findOrFail($id);
            $validatedData = $request->validated();

            // Ajouter l'ID de l'utilisateur qui modifie
            if (auth()->check()) {
                $validatedData['updated_by'] = auth()->id();
            }

            $item->update($validatedData);

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Type de résultat mis à jour avec succès", $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer un type de résultat (soft delete)
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $item = TypeResultat::findOrFail($id);
            $item->delete();

            DB::commit();

            return $this->sendSuccessResponse("Type de résultat supprimé avec succès");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Restaurer un type de résultat supprimé
     */
    public function restore($id)
    {
        try {
            DB::beginTransaction();

            $item = TypeResultat::withTrashed()->findOrFail($id);
            $item->restore();

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Type de résultat restauré avec succès", $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les types de résultats actifs
     */
    public function active()
    {
        try {
            $items = TypeResultat::with($this->relations)
                ->actif()
                ->orderBy('code', 'asc')
                ->get();

            return $this->sendSuccessResponse("Types de résultats actifs", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les statistiques des types de résultats
     */
    public function statistics()
    {
        try {
            $total = TypeResultat::count();
            $actifs = TypeResultat::actif()->count();
            $inactifs = $total - $actifs;

            $stats = [
                'total' => $total,
                'actifs' => $actifs,
                'inactifs' => $inactifs,
                'pourcentage_actifs' => $total > 0 ? round(($actifs / $total) * 100, 2) : 0,
            ];

            return $this->sendSuccessResponse("Statistiques des types de résultats", $stats);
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

            $query = TypeResultat::byCode($request->code);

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

            $item = TypeResultat::findOrFail($id);
            $item->actif = !$item->actif;

            if (auth()->check()) {
                $item->updated_by = auth()->id();
            }

            $item->save();

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            $message = $item->actif ? 'Type de résultat activé' : 'Type de résultat désactivé';
            return $this->sendSuccessResponse($message, $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }
}