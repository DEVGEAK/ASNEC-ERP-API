<?php

namespace Asnec\Depenses\App\Services;

use Asnec\Depenses\App\Interfaces\WorkflowLiquidationInterface;
use Asnec\Depenses\App\Models\WorkflowDocument;
use Asnec\Depenses\App\Models\Liquidation;
use Illuminate\Support\Facades\DB;

class WorkflowLiquidationService extends AbstractWorkflowService implements WorkflowLiquidationInterface
{
    public function __construct(DocumentHistoriqueService $documentHistoriqueService)
    {
        parent::__construct('liquidation', Liquidation::class, $documentHistoriqueService);
    }

    public function validateLiquidation(int $id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);
            
            DB::beginTransaction();
            
            // Logique spécifique de validation de liquidation
            $liquidation = Liquidation::findOrFail($workflowDocument->document_engagement_id);
            $liquidation->status = 'validé';
            $liquidation->save();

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

    public function processPayment(int $id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);
            
            DB::beginTransaction();
            
            // Logique spécifique de traitement du paiement
            $liquidation = Liquidation::findOrFail($workflowDocument->document_engagement_id);
            $liquidation->status = 'paiement_en_cours';
            $liquidation->save();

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

    public function generatePaymentOrder(int $id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);
            
            DB::beginTransaction();
            
            // Logique spécifique de génération d'ordre de paiement
            $liquidation = Liquidation::findOrFail($workflowDocument->document_engagement_id);
            $liquidation->status = 'ordre_paiement_généré';
            $liquidation->save();

            // Ici, vous pouvez ajouter la logique pour générer l'ordre de paiement
            // Par exemple, créer un nouveau document d'ordre de paiement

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
        // Logique spécifique après le partage d'un document de liquidation
        $liquidation = Liquidation::findOrFail($workflowDocument->document_engagement_id);
        $liquidation->status = 'en_cours_de_traitement';
        $liquidation->save();
    }

    protected function afterReject(WorkflowDocument $workflowDocument, array $data): void
    {
        // Logique spécifique après le rejet d'un document de liquidation
        $liquidation = Liquidation::findOrFail($workflowDocument->document_engagement_id);
        $liquidation->status = 'rejeté';
        $liquidation->etat_traitement = 'rejeté';
        $liquidation->save();
    }

    protected function afterProcess(WorkflowDocument $workflowDocument, array $data): void
    {
        // Logique spécifique après le traitement d'un document de liquidation
        $liquidation = Liquidation::findOrFail($workflowDocument->document_engagement_id);
        $liquidation->status = 'traité';
        $liquidation->etat_traitement = 'traité';
        $liquidation->save();
    }
} 