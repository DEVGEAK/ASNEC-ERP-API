<?php

namespace Asnec\Laboratoires\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Laboratoires\App\Models\ExamenTypePrelevementContenant;
use Asnec\Laboratoires\App\Http\Request\StoreExamenTypePrelevementContenantRequest;
use Asnec\Laboratoires\App\Http\Request\UpdateExamenTypePrelevementContenantRequest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamenTypePrelevementContenantController extends ApiResponse
{
    protected $relations = [
        'typePrelevement',
        // 'examen',
        // 'contenant',
        'createdBy',
        'updatedBy'
    ];

    /**
     * Afficher la liste des examens-types-prélèvement-contenants
     */
    public function index(Request $request)
    {
        try {
            $query = ExamenTypePrelevementContenant::with($this->relations);

            // Filtrer par examen si spécifié
            if ($request->has('examen_id')) {
                $query->byExamen($request->examen_id);
            }

            // Filtrer par type de prélèvement si spécifié
            if ($request->has('type_prelevement_id')) {
                $query->byTypePrelevement($request->type_prelevement_id);
            }

            // Filtrer par contenant si spécifié
            if ($request->has('contenant_id')) {
                $query->where('contenant_id', $request->contenant_id);
            }

            // Filtrer les obligatoires seulement
            if ($request->boolean('obligatoire_only')) {
                $query->obligatoire();
            }

            // Recherche par terme
            if ($request->has('search') && !empty($request->search)) {
                $query->search($request->search);
            }

            // Ordonner par priorité par défaut
            $query->orderByPriorite();

            // Pagination ou tous les résultats
            if ($request->has('per_page')) {
                $items = $query->paginate($request->get('per_page', 15));
            } else {
                $items = $query->get();
            }

            return $this->sendSuccessResponse("Liste des configurations examen-type-prélèvement-contenant", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Afficher une configuration spécifique
     */
    public function show($id)
    {
        try {
            $item = ExamenTypePrelevementContenant::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Configuration trouvée", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une nouvelle configuration
     */
    public function store(StoreExamenTypePrelevementContenantRequest $request)
    {
        try {
            DB::beginTransaction();

            $validatedData = $request->validated();

            // Ajouter l'ID de l'utilisateur qui crée
            if (auth()->check()) {
                $validatedData['created_by'] = auth()->id();
            }

            $item = ExamenTypePrelevementContenant::create($validatedData);

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Configuration créée avec succès", $item, 201);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour une configuration
     */
    public function update(UpdateExamenTypePrelevementContenantRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $item = ExamenTypePrelevementContenant::findOrFail($id);
            $validatedData = $request->validated();

            // Ajouter l'ID de l'utilisateur qui modifie
            if (auth()->check()) {
                $validatedData['updated_by'] = auth()->id();
            }

            $item->update($validatedData);

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Configuration mise à jour avec succès", $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une configuration (soft delete)
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $item = ExamenTypePrelevementContenant::findOrFail($id);
            $item->delete();

            DB::commit();

            return $this->sendSuccessResponse("Configuration supprimée avec succès");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Restaurer une configuration supprimée
     */
    public function restore($id)
    {
        try {
            DB::beginTransaction();

            $item = ExamenTypePrelevementContenant::withTrashed()->findOrFail($id);
            $item->restore();

            // Charger les relations
            $item->load($this->relations);

            DB::commit();

            return $this->sendSuccessResponse("Configuration restaurée avec succès", $item);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les configurations pour un examen spécifique, ordonnées par priorité
     */
    public function getByExamen($examenId)
    {
        try {
            $items = ExamenTypePrelevementContenant::with($this->relations)
                ->byExamen($examenId)
                ->orderByPriorite()
                ->get();

            return $this->sendSuccessResponse("Configurations pour l'examen", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Réorganiser l'ordre de priorité des configurations pour un examen
     */
    public function reorderPriorities(Request $request, $examenId)
    {
        try {
            $request->validate([
                'configurations' => 'required|array',
                'configurations.*.id' => 'required|integer|exists:examen_type_prelevement_contenant,id',
                'configurations.*.ordre_priorite' => 'required|integer|min:1'
            ]);

            DB::beginTransaction();

            foreach ($request->configurations as $config) {
                ExamenTypePrelevementContenant::where('id', $config['id'])
                    ->where('examen_id', $examenId)
                    ->update([
                        'ordre_priorite' => $config['ordre_priorite'],
                        'updated_by' => auth()->id()
                    ]);
            }

            DB::commit();

            // Retourner les configurations mises à jour
            $updatedItems = ExamenTypePrelevementContenant::with($this->relations)
                ->byExamen($examenId)
                ->orderByPriorite()
                ->get();

            return $this->sendSuccessResponse("Ordre de priorité mis à jour avec succès", $updatedItems);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Dupliquer les configurations d'un examen vers un autre
     */
    public function duplicateConfigurations(Request $request)
    {
        try {
            $request->validate([
                'source_examen_id' => 'required|integer',
                'target_examen_id' => 'required|integer|different:source_examen_id'
            ]);

            DB::beginTransaction();

            $sourceConfigurations = ExamenTypePrelevementContenant::byExamen($request->source_examen_id)->get();

            if ($sourceConfigurations->isEmpty()) {
                return $this->sendErrorResponse(new Exception("Aucune configuration trouvée pour l'examen source"));
            }

            $duplicatedConfigurations = [];

            foreach ($sourceConfigurations as $config) {
                $duplicatedConfig = $config->replicate();
                $duplicatedConfig->examen_id = $request->target_examen_id;
                $duplicatedConfig->created_by = auth()->id();
                $duplicatedConfig->updated_by = null;
                $duplicatedConfig->save();

                $duplicatedConfigurations[] = $duplicatedConfig->load($this->relations);
            }

            DB::commit();

            return $this->sendSuccessResponse("Configurations dupliquées avec succès", $duplicatedConfigurations, 201);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendErrorResponse($e);
        }
    }
}