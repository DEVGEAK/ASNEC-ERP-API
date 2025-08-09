<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\DocumentStrategiqueInterface;
use Asnec\Budgetaire\App\Models\DocumentStrategique;
use Asnec\Budgetaire\App\Models\ElementDocument;
use Asnec\Budgetaire\App\Models\ElementDocumentRessource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DocumentStrategiqueService implements DocumentStrategiqueInterface
{
    use AuthUserTrait;

    public function createDocumentStrategique(array $data)
    {
        DB::beginTransaction();
        try {
            // Création du document stratégique
            $document = DocumentStrategique::create([
                'titre' => $data['titre'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'],
                'parent_id' => $data['parent_id'] ?? null,
                'date_initiation' => $data['date_initiation'] ?? now(),
                'date_prevue_approbation' => $data['date_prevue_approbation'] ?? null,
                'objectif_principal' => $data['objectif_principal'] ?? null,
                'slug' => Str::slug($data['titre']),
                'created_by' => $this->getAuthenticatedUserId(),
                'etat' => 'brouillon'
            ]);

            // Traitement selon le type de document
            switch ($data['type']) {
                case 'PAS':
                    if (!is_null($data['parent_id'])) {
                        throw new \Exception("Un PAS ne peut pas avoir de document parent");
                    }
                    $this->createElementsForPAS($document->id, $data['axes']);
                    break;

                case 'CTGMOF':
                    if (is_null($data['parent_id'])) {
                        throw new \Exception("Un CTGMOF doit avoir un document parent");
                    }
                    $this->createElementsForCTGMOF($document->id, $data['objectifs']);
                    break;

                case 'PTAP':
                    if (is_null($data['parent_id'])) {
                        throw new \Exception("Un PTAP doit avoir un document parent");
                    }
                    $this->createElementsForPTAP($document->id, $data['actions']);
                    break;
            }

            DB::commit();
            return $document->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            throw $e;
        }
    }

    public function createElementsForPAS(int $documentId, array $axes)
    {
        foreach ($axes as $axe) {
            // Création de l'axe
            $elementAxe = ElementDocument::create([
                'titre' => $axe['titre'],
                'type' => 'AXE',
                'documents_strategique_id' => $documentId,
                'parent_id' => null,
                'slug' => Str::slug($axe['titre']),
            ]);

            // Création des objectifs pour cet axe
            foreach ($axe['objectifs'] as $objectif) {
                ElementDocument::create([
                    'titre' => $objectif['titre'],
                    'type' => 'OBJECTIF',
                    'documents_strategique_id' => $documentId,
                    'parent_id' => $elementAxe->id,
                    'responsable_id' => $objectif['responsable_id'],
                    'date_prevue_debu' => $objectif['date_prevue_debut'],
                    'date_prevue_fin' => $objectif['date_prevue_fin'],
                    'slug' => Str::slug($objectif['titre']),
                ]);
            }
        }
    }

    public function createElementsForCTGMOF(int $documentId, array $objectifs)
    {
        foreach ($objectifs as $objectif) {
            $element = ElementDocument::create([
                'titre' => $objectif['titre'],
                'type' => 'OBJECTIF',
                'documents_strategique_id' => $documentId,
                'department_id' => $objectif['department_id'],
                'responsable_id' => $objectif['responsable_id'],
                'budget_estime' => $objectif['budget_estime'],
                'slug' => Str::slug($objectif['titre']),
            ]);

            // Gestion des ressources
            if (isset($objectif['ressources'])) {
                foreach ($objectif['ressources'] as $ressourceId) {
                    ElementDocumentRessource::create([
                        'element_document_id' => $element->id,
                        'ressource_id' => $ressourceId
                    ]);
                }
            }
        }
    }

    public function createElementsForPTAP(int $documentId, array $actions)
    {
        foreach ($actions as $action) {
            $element = ElementDocument::create([
                'titre' => $action['titre'],
                'type' => 'ACTION',
                'documents_strategique_id' => $documentId,
                'department_id' => $action['department_id'],
                'responsable_id' => $action['responsable_id'],
                'budget_estime' => $action['budget_estime'],
                'slug' => Str::slug($action['titre']),
            ]);

            // Gestion des ressources
            if (isset($action['ressources'])) {
                foreach ($action['ressources'] as $ressourceId) {
                    ElementDocumentRessource::create([
                        'element_document_id' => $element->id,
                        'ressource_id' => $ressourceId
                    ]);
                }
            }
        }
    }
}
