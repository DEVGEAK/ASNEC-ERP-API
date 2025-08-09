<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\CtgmofInterface;
use Asnec\Budgetaire\App\Models\DocumentStrategique;
use Asnec\Budgetaire\App\Models\ElementDocument;
use Asnec\Budgetaire\App\Models\ElementDocumentRessource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CtgmofService implements CtgmofInterface
{
    use AuthUserTrait;

    public function getAllCtgmof()
    {
        return DocumentStrategique::where('type', 'ctgmof')
            ->with(['elements' => function ($query) {
                $query->where('type', 'objectif')
                    ->with(['ressources', 'parent']);
            }, "parent"])
            ->orderBy("created_at", "desc")
            ->get();
    }

    public function getCtgmofById(int $id)
    {
        return DocumentStrategique::where('type', 'ctgmof')
            ->where('id', $id)
            ->with(['elements' => function ($query) {
                $query->where('type', 'objectif')
                    ->with(['ressources', 'parent']);
            }])
            ->firstOrFail();
    }

    public function createCtgmof(array $data)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::create([
                'titre' => $data['titre'],
                'description' => $data['description'] ?? null,
                'type' => 'ctgmof',
                'parent_id' => $data['parent_id'],
                'date_initiation' => $data['date_initiation'] ?? null,
                'date_prevue_approbation' => $data['date_prevue_approbation'] ?? null,
                'objectif_principal' => $data['objectif_principal'] ?? null,
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['titre'])
            ]);

            foreach ($data['objectifs'] as $objectif) {
                $this->createObjectif($document->id, $objectif);
            }

            DB::commit();
            return $document->fresh(['elements' => function ($query) {
                $query->where('type', 'objectif')
                    ->with(['ressources', 'parent']);
            }]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du CTGMOF : ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateCtgmof(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::where('type', 'ctgmof')->findOrFail($id);

            // Supprimer tous les éléments documents et leurs ressources
            $objectifs = ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'objectif')
                ->get();

            foreach ($objectifs as $objectif) {
                // Supprimer les ressources liées
                ElementDocumentRessource::where('element_document_id', $objectif->id)->delete();
            }

            // Supprimer les objectifs
            ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'objectif')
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

            // Créer les nouveaux objectifs
            foreach ($data['objectifs'] as $objectif) {
                $this->createObjectif($document->id, $objectif);
            }

            DB::commit();
            return $document->fresh(['elements' => function ($query) {
                $query->where('type', 'objectif')
                    ->with(['ressources', 'parent']);
            }]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour du CTGMOF : ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteCtgmof(int $id)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::where('type', 'ctgmof')->findOrFail($id);

            // Récupérer tous les objectifs du document
            $objectifs = ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'objectif')
                ->get();

            // Supprimer d'abord les ressources pour chaque objectif
            foreach ($objectifs as $objectif) {
                ElementDocumentRessource::where('element_document_id', $objectif->id)->delete();
            }

            // Supprimer ensuite les objectifs
            ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'objectif')
                ->delete();

            // Enfin, supprimer le document CTGMOF
            $document->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la suppression du CTGMOF : ' . $e->getMessage());
            throw $e;
        }
    }

    public function createObjectif(int $documentId, array $objectif)
    {
        $element = ElementDocument::create([
            'documents_strategique_id' => $documentId,
            'parent_id' => $objectif['parent_id'], // ID de l'objectif du PAS
            'titre' => $objectif['titre'],
            'type' => 'objectif',
            'department_id' => $objectif['department_id'],
            //'responsable_id' => $objectif['responsable_id'],
            'budget_estime' => $objectif['budget_estime'],
            'slug' => Str::slug($objectif['titre'])
        ]);

        // Attacher les ressources
        if (isset($objectif['ressources'])) {
            $this->attachRessources($element->id, $objectif['ressources']);
        }

        return $element;
    }

    public function attachRessources(int $objectifId, array $ressources)
    {
        foreach ($ressources as $ressource) {
            ElementDocumentRessource::create([
                'element_document_id' => $objectifId,
                'ressource_id' => $ressource['id'],
                'qte' => $ressource['qte']
            ]);
        }
    }
}
