<?php

namespace Asnec\Depenses\App\Services;

use Asnec\Depenses\App\Interfaces\WorkflowEngagementInterface;
use Asnec\Depenses\App\Models\WorkflowDocument;
use Asnec\Depenses\App\Models\ExpressionBesoin;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class WorkflowEngagementService extends AbstractWorkflowService implements WorkflowEngagementInterface
{
    public function __construct(DocumentHistoriqueService $documentHistoriqueService)
    {
        parent::__construct('engagement', ExpressionBesoin::class, $documentHistoriqueService);
    }

    /**
     * Transfert de l'expression de besoin vers la Direction Générale
     */
    public function transfertExpressionDG(array $data): mixed
    {
        try {
            if (!isset($data['document_engagement_id'])) {
                throw new \Exception("L'ID du document est requis");
            }

            DB::beginTransaction();

            // Vérifier si l'expression de besoin existe
            $expressionBesoin = ExpressionBesoin::findOrFail($data['document_engagement_id']);

            // Vérifier si l'expression n'est pas déjà en cours de traitement
            if ($expressionBesoin->etat_traitement === 'en cours') {
                throw new \Exception("Cette expression est déjà en cours de traitement");
            }

            $data['status'] = 'envoye';
            $data['status_traitement'] = 'en cours';
            $data['motif'] = $data['motif'] ?? "Transfert DG pour validation";

            // Mise à jour de l'expression de besoin
            $expressionBesoin->status = 'en cours de traitement';
            $expressionBesoin->etat_traitement = 'en cours';
            $expressionBesoin->save();

            // Création du document workflow
            $workflowDocument = $this->createWorkflowDocument($data);
            
            // Création de l'historique
            $this->documentHistoriqueService->createHistorique(
                $data['document_engagement_id'], 
                $data['motif']
            );

            DB::commit();
            return $workflowDocument;

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new \Exception("L'expression de besoin n'a pas été trouvée");
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Transfert de l'expression vers la Logistique
     */
    public function transfertExpressionLogistique(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'envoye';
            $data['status_traitement'] = 'en cours';
            $data['motif'] = $data['motif'] ?? "Transfert de l'expression vers la Logistique";

            $workflowDocument = $this->createWorkflowDocument($data);
            $expressionBesoin = ExpressionBesoin::findOrFail($data['document_engagement_id']);
            $expressionBesoin->etat_traitement = 'approuvée';
            $expressionBesoin->save();
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], "Transfert vers la Logistique");

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Transfert du bon de commande vers la Direction des Finances
     */
    public function transfertBonCommandeDEF(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'transfert';
            $data['status_traitement'] = 'en cours';
            $data['motif'] = $data['motif'] ?? "Transfert du bon de commande vers la Direction des Finances";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Visa du bon de commande par la Direction des Finances
     */
    public function visaBonCommandeDF(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'validé';
            $data['status_traitement'] = 'traité';
            $data['motif'] = $data['motif'] ?? "Visa du bon de commande par la Direction des Finances";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Transfert du bon de commande vers la Direction du Contrôle Budgétaire
     */
    public function transfertBonCommandeDCB(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'transfert';
            $data['status_traitement'] = 'en cours';
            $data['motif'] = $data['motif'] ?? "Transfert du bon de commande vers la Direction du Contrôle Budgétaire";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Visa du bon de commande par la Direction du Contrôle Budgétaire
     */
    public function visaBonCommandeDCB(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'validé';
            $data['status_traitement'] = 'traité';
            $data['motif'] = $data['motif'] ?? "Visa du bon de commande par la Direction du Contrôle Budgétaire";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Transfert du bon de commande vers la Direction Générale
     */
    public function transfertBonCommandeDG(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'transfert';
            $data['status_traitement'] = 'en cours';
            $data['motif'] = $data['motif'] ?? "Transfert du bon de commande vers la Direction Générale";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Signature du bon de commande par la Direction Générale
     */
    public function signatureBonCommandeDG(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'validé';
            $data['status_traitement'] = 'traité';
            $data['motif'] = $data['motif'] ?? "Signature du bon de commande par la Direction Générale";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Rejet de l'expression de besoin par la Direction Générale
     */
    public function rejetExpressionBesoinDG(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $expressionBesoin = ExpressionBesoin::findOrFail($data['document_engagement_id']);
            $expressionBesoin->status = 'rejeté par DG';
            $expressionBesoin->etat_traitement = 'rejeté';
            $expressionBesoin->save();

            $data['status'] = 'renvoyer';
            $data['status_traitement'] = 'rejeté';
            $data['motif'] = $data['motif'] ?? "Rejet de l'expression de besoin par la Direction Générale";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Rejet du bon de commande par la Direction des Finances
     */
    public function rejetBonCommandeDEF(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'renvoyer';
            $data['status_traitement'] = 'rejeté';
            $data['motif'] = $data['motif'] ?? "Rejet du bon de commande par la Direction des Finances";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Rejet du bon de commande par la Direction du Contrôle Budgétaire
     */
    public function rejetBonCommandeDCB(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'renvoyer';
            $data['status_traitement'] = 'rejeté';
            $data['motif'] = $data['motif'] ?? "Rejet du bon de commande par la Direction du Contrôle Budgétaire";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Rejet du bon de commande par la Direction Générale
     */
    public function rejetBonCommandeDG(array $data): mixed
    {
        try {
            DB::beginTransaction();

            $data['status'] = 'renvoyer';
            $data['status_traitement'] = 'rejeté';
            $data['motif'] = $data['motif'] ?? "Rejet du bon de commande par la Direction Générale";

            $workflowDocument = $this->createWorkflowDocument($data);
            $this->documentHistoriqueService->createHistorique($data['document_engagement_id'], $data['motif']);

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function afterShare(WorkflowDocument $workflowDocument, array $data): void
    {
        $expressionBesoin = ExpressionBesoin::findOrFail($workflowDocument->document_engagement_id);
        $expressionBesoin->status = 'en cours de traitement';
        $expressionBesoin->save();
    }

    protected function afterReject(WorkflowDocument $workflowDocument, array $data): void
    {
        $expressionBesoin = ExpressionBesoin::findOrFail($workflowDocument->document_engagement_id);
        $expressionBesoin->status = 'rejeté';
        $expressionBesoin->etat_traitement = 'rejeté';
        $expressionBesoin->save();
    }

    protected function afterProcess(WorkflowDocument $workflowDocument, array $data): void
    {
        $expressionBesoin = ExpressionBesoin::findOrFail($workflowDocument->document_engagement_id);
        $expressionBesoin->status = 'traité';
        $expressionBesoin->etat_traitement = 'traité';
        $expressionBesoin->save();
    }
}
