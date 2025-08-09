<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\PtapInterface;
use Asnec\Budgetaire\App\Models\DocumentStrategique;
use Asnec\Budgetaire\App\Models\ElementDocument;
use Asnec\Budgetaire\App\Models\ElementDocumentRessource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PtapService implements PtapInterface
{
    use AuthUserTrait;

    public function getAllPtap()
    {
        return DocumentStrategique::where('type', 'ptap')
            ->with("created_by")
            ->orderBy("created_at", "desc")
            ->get();
    }

    public function getPtapById(int $id)
    {
        return DocumentStrategique::where('type', 'ptap')
            ->where('id', $id)
            ->with(['elements' => function ($query) {
                $query->where('type', 'action')
                    ->with(['ressources', 'parent', 'department']);
            }])
            ->firstOrFail();
    }

    public function createPtap(array $data)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::create([
                'titre' => $data['titre'],
                'description' => $data['description'] ?? null,
                'type' => 'ptap',
                'parent_id' => $data['parent_id'],
                'date_initiation' => $data['date_initiation'] ?? null,
                'date_prevue_approbation' => $data['date_prevue_approbation'] ?? null,
                'objectif_principal' => $data['objectif_principal'] ?? null,
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['titre'])
            ]);

            foreach ($data['actions'] as $action) {
                $this->createAction($document->id, $action);
            }

            DB::commit();
            return $document->fresh(['elements' => function ($query) {
                $query->where('type', 'action')
                    ->with(['ressources', 'parent']);
            }]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du PTAP : ' . $e->getMessage());
            throw $e;
        }
    }

    public function updatePtap(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::where('type', 'ptap')->findOrFail($id);

            // Supprimer tous les éléments documents et leurs ressources
            $actions = ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'action')
                ->get();

            foreach ($actions as $action) {
                // Supprimer les ressources liées
                ElementDocumentRessource::where('element_document_id', $action->id)->delete();
            }

            // Supprimer les actions
            ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'action')
                ->delete();

            // Mettre à jour le document stratégique
            $document->update([
                'titre' => $data['titre'],
                'description' => $data['description'] ?? null,
                'parent_id' => $data['parent_id'],
                'date_initiation' => $data['date_initiation'] ?? null,
                'date_prevue_approbation' => $data['date_prevue_approbation'] ?? null,
                'objectif_principal' => $data['objectif_principal'] ?? null,
                'slug' => Str::slug($data['titre'])
            ]);

            // Créer les nouvelles actions
            foreach ($data['actions'] as $action) {
                $this->createAction($document->id, $action);
            }

            DB::commit();
            return $document->fresh(['elements' => function ($query) {
                $query->where('type', 'action')
                    ->with(['ressources', 'parent']);
            }]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour du PTAP : ' . $e->getMessage());
            throw $e;
        }
    }

    public function deletePtap(int $id)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::where('type', 'ptap')->findOrFail($id);

            // Récupérer toutes les actions du document
            $actions = ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'action')
                ->get();

            // Supprimer d'abord les ressources pour chaque action
            foreach ($actions as $action) {
                ElementDocumentRessource::where('element_document_id', $action->id)->delete();
            }

            // Supprimer ensuite les actions
            ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'action')
                ->delete();

            // Enfin, supprimer le document PTAP
            $document->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la suppression du PTAP : ' . $e->getMessage());
            throw $e;
        }
    }

    public function createAction(int $documentId, array $action)
    {
        $element = ElementDocument::create([
            'documents_strategique_id' => $documentId,
            'parent_id' => $action['parent_id'], // ID de l'objectif du CTGMOF
            'titre' => $action['titre'],
            'type' => 'action',
            'department_id' => $action['department_id'],
            'responsable_id' => $action['responsable_id'] ?? null,
            'budget_estime' => $action['budget_estime'],
            'slug' => Str::slug($action['titre'])
        ]);

        // Attacher les ressources
        if (isset($action['ressources'])) {
            $this->attachRessources($element->id, $action['ressources']);
        }

        return $element;
    }

    public function attachRessources(int $actionId, array $ressources)
    {
        foreach ($ressources as $ressource) {
            ElementDocumentRessource::create([
                'element_document_id' => $actionId,
                'ressource_id' => $ressource['id'],
                'qte' => $ressource['qte']
            ]);
        }
    }
    /**
     * @return mixed
     */
    public function getAllElementAction(): mixed
    {
        return ElementDocument::where('type', 'ACTION')
            ->orderBy("titre", "asc")
            ->get();
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function getAllElementActionById(int $id): mixed
    {
        return ElementDocument::where('type', 'ACTION')
            ->firstOrFail();
    }
}
