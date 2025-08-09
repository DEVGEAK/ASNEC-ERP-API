<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Models\LigneBudgetaireElementDocument;
use Asnec\Depenses\App\Interfaces\WorkflowDocumentInterface;
use Asnec\Depenses\App\Models\BonEngagement;
use Asnec\Depenses\App\Models\DocumentEngagement;
use Asnec\Depenses\App\Models\DocumentHistorique;
use Asnec\Depenses\App\Models\ExpressionBesoin;
use Asnec\Depenses\App\Models\Mandat;
use Asnec\Depenses\App\Models\WorkflowDocument;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class WorkflowDocumentService implements WorkflowDocumentInterface
{
    use AuthUserTrait;
    /**
     * Share a document with another department
     *
     * @param array $data
     * @return mixed
     */
    public function shareDocument(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $data['document_engagement_id'])
            ->first();
            $expressionBesoin->etat_traitement = 'en_cours';
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareDocumentDLP(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $data['document_engagement_id'])->first();
            $expressionBesoin->etat_traitement = 'approuvée';
            $expressionBesoin->info_expression_besoin = 1;
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareDocumentDEF(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $data['document_engagement_id'])->first();
            $expressionBesoin->etat_traitement = 'attente_validation_def';
            $expressionBesoin->info_expression_besoin = 1;
            $expressionBesoin->step_bon_commande_initie_logistique = 1;
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareDocumentDCB(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoin = BonEngagement::where('document_engagement_id', $data['document_engagement_id'])->first();
            $expressionBesoin->etat_traitement = 'attente_validation_dcb';
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareDocumentDG(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoin = BonEngagement::where('document_engagement_id', $data['document_engagement_id'])->first();
            $expressionBesoin->etat_traitement = 'attente_validation_dg';
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rejectDocument($id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);

            if ($workflowDocument->status_traitement === 'traité') {
                throw new \Exception("Ce document a déjà été traité et ne peut pas être rejeté.");
            }

            DB::beginTransaction();
            $workflowDocument->status_traitement = 'rejeté';
            $workflowDocument->status = 'renvoyer';
            $workflowDocument->department_send_id = $workflowDocument->department_receive_id;
            $workflowDocument->date_traitement = now();
            $workflowDocument->motif = $data['motif'];
            $workflowDocument->save();

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $workflowDocument->document_engagement_id,
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoins = ExpressionBesoin::where('document_engagement_id', $workflowDocument->document_engagement_id)->get();

            foreach ($expressionBesoins as $expressionBesoin) {
                $expressionBesoin->status = 'brouillon';
                $expressionBesoin->etat_traitement = 'rejétée';
                $expressionBesoin->save();
            }

            DB::commit();
            return $workflowDocument;
        } catch (ModelNotFoundException $e) {
            throw new \Exception("Le document workflow n'a pas été trouvé.");
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rejectMandatDepense($id, array $data): mixed
    {
        try {
            $workflowDocument = WorkflowDocument::findOrFail($id);

            if ($workflowDocument->status_traitement === 'traité') {
                throw new \Exception("Ce document a déjà été traité et ne peut pas être rejeté.");
            }

            DB::beginTransaction();
            $workflowDocument->status_traitement = 'rejeté';
            $workflowDocument->status = 'renvoyer';
            $workflowDocument->department_send_id = $workflowDocument->department_receive_id;
            $workflowDocument->date_traitement = now();
            $workflowDocument->motif = $data['motif'];
            $workflowDocument->save();

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $workflowDocument->document_engagement_id,
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoins = ExpressionBesoin::where('document_engagement_id', $workflowDocument->document_engagement_id)->get();

            foreach ($expressionBesoins as $expressionBesoin) {
                $expressionBesoin->status = 'brouillon';
                $expressionBesoin->etat_traitement = 'rejétée';
                $expressionBesoin->save();
            }

            DB::commit();
            return $workflowDocument;
        } catch (ModelNotFoundException $e) {
            throw new \Exception("Le document workflow n'a pas été trouvé.");
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function signDocumentDG(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create document history
            $workflowDocument = DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => "Signature du DG",
                'department_sender_id' => null,
            ]);

            // Mettre à jour l'expression de besoin si elle existe
            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $data['document_engagement_id'])->first();
            if ($expressionBesoin) {
                $expressionBesoin->etat_traitement = 'termine';
                $expressionBesoin->info_bon_commande = 1;
                $expressionBesoin->save();
            }

            //Cherche d'abord le document engagement
            $documentEngagement = DocumentEngagement::where('id', $data['document_engagement_id'])->first();
            $documentEngagementParent = DocumentEngagement::where('id', $documentEngagement->parent_id)->first();
            //Mets à jour maintenant son expression de besoin
            $expressionBesoinParent = ExpressionBesoin::where('document_engagement_id', $documentEngagementParent->id)->first();
            $expressionBesoinParent->etat_traitement = 'termine';
            $expressionBesoinParent->info_bon_commande = 1;
            $expressionBesoinParent->save();
            // Mettre à jour le bon d'engagement s'il existe
            $bonEngagement = BonEngagement::where('document_engagement_id', $data['document_engagement_id'])->first();
            if ($bonEngagement) {
                $bonEngagement->etat_traitement = 'termine';
                $bonEngagement->conclusion_engagement = 1;
                $bonEngagement->save();
            }

            // Vérifier qu'au moins un des deux documents existe
            if (!$expressionBesoin && !$bonEngagement) {
                throw new \Exception("Aucun document trouvé pour cet engagement");
            }

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    //MANDAT
    public function shareMandatToDCB(array $data): mixed
    {
        try {
            DB::beginTransaction();
            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            $expressionBesoin = Mandat::where('document_engagement_id', $data['document_engagement_id'])->first();
            $expressionBesoin->etat_traitement = 'attente_validation_dcb';
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareMandatToDG(array $data): mixed
    {
        try {
            DB::beginTransaction();

            // Récupérer le mandat
            $mandat = Mandat::where('document_engagement_id', $data['document_engagement_id'])->first();
            if (!$mandat) {
                throw new \Exception("Mandat non trouvé");
            }

            // Récupérer le document d'engagement associé
            $documentEngagement = DocumentEngagement::where('id', $data['document_engagement_id'])->first();
            if (!$documentEngagement) {
                throw new \Exception("Aucun document d'engagement associé trouvé");
            }

            $documentEngagementParent = DocumentEngagement::where('parent_id', $documentEngagement->id)->first();

            // Vérifier la ligne budgétaire
            $ligneBudgetaireElementDocument = LigneBudgetaireElementDocument::whereHas('initialisation_budget', function($query) {
                    $query->where('etat', 'valide');
                })
                ->where('ligne_budgetaire_id', $documentEngagementParent->ligne_budgetaire_id)
                ->first();

            if (!$ligneBudgetaireElementDocument) {
                throw new \Exception("Aucune ligne budgétaire valide trouvée pour ce document. Vérifiez que l'initialisation du budget est validée.");
            }

            // Mettre à jour uniquement le montant mandaté sans réduire le solde
            $ligneBudgetaireElementDocument->update([
                'montant_mandate' => $ligneBudgetaireElementDocument->montant_mandate + $mandat->montant
            ]);

            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => $data['motif'] ?? null,
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            // Mettre à jour le statut du mandat
            $mandat->etat_traitement = 'attente_validation_dg';
            $mandat->status = 'valide';
            $mandat->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareMandatToAgentComptable(array $data): mixed
    {
        try {
            DB::beginTransaction();

            // Récupérer le mandat
            $mandat = Mandat::where('document_engagement_id', $data['document_engagement_id'])->first();
            if (!$mandat) {
                throw new \Exception("Mandat non trouvé");
            }

            // Récupérer le document d'engagement associé
            $documentEngagement = DocumentEngagement::where('id', $data['document_engagement_id'])->first();
            if (!$documentEngagement) {
                throw new \Exception("Aucun document d'engagement associé trouvé");
            }

            $documentEngagementParent = DocumentEngagement::where('parent_id', $documentEngagement->id)->first();

            // Vérifier la ligne budgétaire
            /*$ligneBudgetaireElementDocument = LigneBudgetaireElementDocument::whereHas('initialisation_budget', function($query) {
                    $query->where('etat', 'valide');
                })
                ->where('ligne_budgetaire_id', $documentEngagementParent->ligne_budgetaire_id)
                ->first();

            if (!$ligneBudgetaireElementDocument) {
                throw new \Exception("Aucune ligne budgétaire valide trouvée pour ce document. Vérifiez que l'initialisation du budget est validée.");
            }

            // Mettre à jour uniquement le montant mandaté sans réduire le solde
            $ligneBudgetaireElementDocument->update([
                'montant_mandate' => $ligneBudgetaireElementDocument->montant_mandate + $mandat->montant
            ]);*/

            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => "Transmission Mandat Agent Comptable",
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            // Mettre à jour le statut du mandat
            $mandat->etat_traitement = 'agent_comptable';
            $mandat->status = 'valide';
            $mandat->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareMandatToServiceDepenses(array $data): mixed
    {
        try {
            DB::beginTransaction();

            // Récupérer le mandat
            $mandat = Mandat::where('document_engagement_id', $data['document_engagement_id'])->first();
            if (!$mandat) {
                throw new \Exception("Mandat non trouvé");
            }

            // Récupérer le document d'engagement associé
            $documentEngagement = DocumentEngagement::where('id', $data['document_engagement_id'])->first();
            if (!$documentEngagement) {
                throw new \Exception("Aucun document d'engagement associé trouvé");
            }

            $documentEngagementParent = DocumentEngagement::where('parent_id', $documentEngagement->id)->first();

            // Vérifier la ligne budgétaire
            /*$ligneBudgetaireElementDocument = LigneBudgetaireElementDocument::whereHas('initialisation_budget', function($query) {
                    $query->where('etat', 'valide');
                })
                ->where('ligne_budgetaire_id', $documentEngagementParent->ligne_budgetaire_id)
                ->first();

            if (!$ligneBudgetaireElementDocument) {
                throw new \Exception("Aucune ligne budgétaire valide trouvée pour ce document. Vérifiez que l'initialisation du budget est validée.");
            }

            // Mettre à jour uniquement le montant mandaté sans réduire le solde
            $ligneBudgetaireElementDocument->update([
                'montant_mandate' => $ligneBudgetaireElementDocument->montant_mandate + $mandat->montant
            ]);*/

            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => "Transmission Mandat Service Depenses",
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            // Mettre à jour le statut du mandat
            $mandat->etat_traitement = 'depense';
            $mandat->status = 'valide';
            $mandat->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function shareMandatToServiceFondsEtValeurs(array $data): mixed
    {
        try {
            DB::beginTransaction();

            // Récupérer le mandat
            $mandat = Mandat::where('document_engagement_id', $data['document_engagement_id'])->first();
            if (!$mandat) {
                throw new \Exception("Mandat non trouvé");
            }

            // Récupérer le document d'engagement associé
            $documentEngagement = DocumentEngagement::where('id', $data['document_engagement_id'])->first();
            if (!$documentEngagement) {
                throw new \Exception("Aucun document d'engagement associé trouvé");
            }

            $documentEngagementParent = DocumentEngagement::where('parent_id', $documentEngagement->id)->first();

            // Vérifier la ligne budgétaire
            /*$ligneBudgetaireElementDocument = LigneBudgetaireElementDocument::whereHas('initialisation_budget', function($query) {
                    $query->where('etat', 'valide');
                })
                ->where('ligne_budgetaire_id', $documentEngagementParent->ligne_budgetaire_id)
                ->first();

            if (!$ligneBudgetaireElementDocument) {
                throw new \Exception("Aucune ligne budgétaire valide trouvée pour ce document. Vérifiez que l'initialisation du budget est validée.");
            }

            // Mettre à jour uniquement le montant mandaté sans réduire le solde
            $ligneBudgetaireElementDocument->update([
                'montant_mandate' => $ligneBudgetaireElementDocument->montant_mandate + $mandat->montant
            ]);*/

            // Create workflow document
            $workflowDocument = WorkflowDocument::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_send_id' => $this->getAuthenticatedUserId(),
                'department_send_id' => $this->getDepartmentId(),
                'department_receive_id' => $data['department_receive_id'],
                'user_receive_id' => $data['user_receive_id'] ?? null,
                'status' => $data['status'],
                'motif' => $data['motif'] ?? null,
                'status_traitement' => 'en cours',
                'date_send' => now(),
            ]);

            // Create document history
            DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => "Transmission Service fonds et valeur",
                'department_sender_id' => $this->getDepartmentId(),
            ]);

            // Mettre à jour le statut du mandat
            $mandat->etat_traitement = 'attente_validation_dg';
            $mandat->status = 'valide';
            $mandat->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function signMandatDG(array $data): mixed
    {
        try {
            DB::beginTransaction();

            // Create document history
            $workflowDocument = DocumentHistorique::create([
                'document_engagement_id' => $data['document_engagement_id'],
                'user_id' => $this->getAuthenticatedUserId(),
                'motif' => "Signature du DG",
                'department_sender_id' => null,
            ]);

            $mandat = Mandat::where('document_engagement_id', $data['document_engagement_id'])->first();
            $mandat->etat_traitement = 'signe';
            $mandat->save();

            $expressionBesoin = ExpressionBesoin::where('document_engagement_id', $data['document_engagement_id'])->first();
            $expressionBesoin->info_mandat = 1;
            $expressionBesoin->save();

            DB::commit();
            return $workflowDocument;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
