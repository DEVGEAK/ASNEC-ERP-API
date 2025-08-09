<?php

namespace Asnec\Depenses\App\Services;

use Asnec\Depenses\App\Interfaces\WorkflowComptabiliteInterface;
use Asnec\Depenses\App\Models\WorkflowDocument;
use Asnec\Depenses\App\Models\Comptabilite;
use Illuminate\Support\Facades\DB;

class WorkflowComptabiliteService extends AbstractWorkflowService implements WorkflowComptabiliteInterface
{
    public function __construct(DocumentHistoriqueService $documentHistoriqueService)
    {
        parent::__construct('comptabilite', Comptabilite::class, $documentHistoriqueService);
    }

    public function validateAccounting(int $id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);
            
            DB::beginTransaction();
            
            // Logique spécifique de validation comptable
            $comptabilite = Comptabilite::findOrFail($workflowDocument->document_engagement_id);
            $comptabilite->status = 'validé';
            $comptabilite->save();

            $workflowDocument->status_traitement = 'traité';
            $workflowDocument->date_traitement = now();
            $workflowDocument->save();

            $this->createDocumentHistory($workflowDocument->document_engagement_id, $data['motif'] ?? null);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function recordAccountingEntry(int $id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);
            
            DB::beginTransaction();
            
            // Logique spécifique d'enregistrement comptable
            $comptabilite = Comptabilite::findOrFail($workflowDocument->document_engagement_id);
            $comptabilite->status = 'enregistré';
            $comptabilite->save();

            // Ici, vous pouvez ajouter la logique pour enregistrer l'écriture comptable
            // Par exemple, créer une nouvelle écriture dans le journal comptable

            $workflowDocument->status_traitement = 'traité';
            $workflowDocument->date_traitement = now();
            $workflowDocument->save();

            $this->createDocumentHistory($workflowDocument->document_engagement_id, $data['motif'] ?? null);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function generateAccountingReport(int $id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);
            
            DB::beginTransaction();
            
            // Logique spécifique de génération de rapport comptable
            $comptabilite = Comptabilite::findOrFail($workflowDocument->document_engagement_id);
            $comptabilite->status = 'rapport_généré';
            $comptabilite->save();

            // Ici, vous pouvez ajouter la logique pour générer le rapport comptable
            // Par exemple, créer un nouveau document de rapport

            $workflowDocument->status_traitement = 'traité';
            $workflowDocument->date_traitement = now();
            $workflowDocument->save();

            $this->createDocumentHistory($workflowDocument->document_engagement_id, $data['motif'] ?? null);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function afterShare(WorkflowDocument $workflowDocument, array $data): void
    {
        // Logique spécifique après le partage d'un document comptable
        $comptabilite = Comptabilite::findOrFail($workflowDocument->document_engagement_id);
        $comptabilite->status = 'en_cours_de_traitement';
        $comptabilite->save();
    }

    protected function afterReject(WorkflowDocument $workflowDocument, array $data): void
    {
        // Logique spécifique après le rejet d'un document comptable
        $comptabilite = Comptabilite::findOrFail($workflowDocument->document_engagement_id);
        $comptabilite->status = 'rejeté';
        $comptabilite->etat_traitement = 'rejeté';
        $comptabilite->save();
    }

    protected function afterProcess(WorkflowDocument $workflowDocument, array $data): void
    {
        // Logique spécifique après le traitement d'un document comptable
        $comptabilite = Comptabilite::findOrFail($workflowDocument->document_engagement_id);
        $comptabilite->status = 'traité';
        $comptabilite->etat_traitement = 'traité';
        $comptabilite->save();
    }
} 