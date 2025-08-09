<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\PasInterface;
use Asnec\Budgetaire\App\Models\DocumentStrategique;
use Asnec\Budgetaire\App\Models\ElementDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PasService implements PasInterface
{
    use AuthUserTrait;

    public function getAllPas()
    {
        return DocumentStrategique::where('type', 'pas')
            ->with(["created_by", "updated_by"])
            ->orderBy("created_at", "desc")
            ->get();
    }

    public function getPasById(int $id)
    {
        return DocumentStrategique::where('type', 'pas')
            ->where('id', $id)
            ->with(['elements' => function ($query) {
                $query->where('type', 'axe')
                    ->with(['enfants' => function ($query) {
                        $query->where('type', 'objectif');
                    }]);
            }])
            ->firstOrFail();
    }

    public function createPas(array $data)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::create([
                'titre' => $data['titre'],
                'description' => $data['description'] ?? null,
                'type' => 'pas',
                'date_initiation' => $data['date_initiation'] ?? null,
                'date_prevue_approbation' => $data['date_prevue_approbation'] ?? null,
                'objectif_principal' => $data['objectif_principal'] ?? null,
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['titre'])
            ]);

            foreach ($data['axes'] as $axe) {
                $this->createAxe($document->id, $axe);
            }

            DB::commit();
            return $document;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du PAS : ' . $e->getMessage());
            throw $e;
        }
    }

    public function updatePas(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::where('type', 'pas')->findOrFail($id);

            // Supprimer tous les éléments documents et leurs enfants
            $axes = ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'axe')
                ->get();

            foreach ($axes as $axe) {
                // Supprimer d'abord les objectifs (enfants)
                ElementDocument::where('parent_id', $axe->id)
                    ->where('type', 'objectif')
                    ->delete();
            }

            // Supprimer ensuite les axes
            ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'axe')
                ->delete();

            // Mettre à jour le document stratégique
            $document->update([
                'titre' => $data['titre'],
                'description' => $data['description'] ?? null,
                'date_initiation' => $data['date_initiation'] ?? null,
                'date_prevue_approbation' => $data['date_prevue_approbation'] ?? null,
                'objectif_principal' => $data['objectif_principal'] ?? null,
                'slug' => Str::slug($data['titre'])
            ]);

            // Créer les nouveaux axes et objectifs
            foreach ($data['axes'] as $axe) {
                $this->createAxe($document->id, $axe);
            }

            DB::commit();
            return $document->fresh(['elements' => function ($query) {
                $query->where('type', 'axe')
                    ->with(['enfants' => function ($query) {
                        $query->where('type', 'objectif');
                    }]);
            }]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour du PAS : ' . $e->getMessage());
            throw $e;
        }
    }

    public function deletePas(int $id)
    {
        DB::beginTransaction();
        try {
            $document = DocumentStrategique::where('type', 'pas')->findOrFail($id);

            // Récupérer tous les axes du document
            $axes = ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'axe')
                ->get();

            // Supprimer d'abord les objectifs (enfants) pour chaque axe
            foreach ($axes as $axe) {
                ElementDocument::where('parent_id', $axe->id)
                    ->where('type', 'objectif')
                    ->delete();
            }

            // Supprimer ensuite les axes
            ElementDocument::where('documents_strategique_id', $document->id)
                ->where('type', 'axe')
                ->delete();

            // Enfin, supprimer le document PAS
            $document->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la suppression du PAS : ' . $e->getMessage());
            throw $e;
        }
    }

    public function createAxe(int $documentId, array $axe)
    {
        $axeElement = ElementDocument::create([
            'documents_strategique_id' => $documentId,
            'titre' => $axe['titre'],
            'type' => 'axe',
        ]);

        foreach ($axe['objectifs'] as $objectif) {
            $this->createObjectif($axeElement->id, $objectif);
        }

        return $axeElement;
    }

    public function createObjectif(int $axeId, array $objectif)
    {
        return ElementDocument::create([
            'parent_id' => $axeId,
            'titre' => $objectif['titre'],
            'type' => 'objectif',
            //'responsable_id' => $objectif['responsable_id'],
            'date_prevue_debu' => $objectif['date_prevue_debut'],
            'date_prevue_fin' => $objectif['date_prevue_fin'],
        ]);
    }
}
