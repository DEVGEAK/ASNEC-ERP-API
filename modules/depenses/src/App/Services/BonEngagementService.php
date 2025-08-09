<?php

namespace Asnec\Depenses\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Models\LigneBudgetaireElementDocument;
use Asnec\Depenses\App\Interfaces\BonEngagementInterface;
use Asnec\Depenses\App\Models\BonEngagement;
use Asnec\Depenses\App\Models\DocumentEngagement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BonEngagementService implements BonEngagementInterface
{
    use AuthUserTrait;

    protected $relations = [
        'documentEngagement' => [
            'expressionBesoin' => [
                'ligneBesoins',
                'departmentDemandeur',
                'user',
                'typeBesoin'
            ],
            'ligne_budgetaire' => [
                'ligne_budget_elements' => [
                    'initialisation_budget',
                    'ligne_budgetaire' => [
                        'paragraphe' => [
                            'article' => [
                                'chapitre' => [
                                    'titre'
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            'fournisseur',
            'files.file',
            'Historique_documents' => [
                'user',
                'departmentSender'
            ],
            'workflow_documents' => [
                'userSend',
                'userReceive',
                'departmentReceive',
                'departmentSend'
            ]
        ]
    ];

    protected $relations2 = [
        'documentEngagement' => [
            'expressionBesoin'
        ]
    ];

    public function getAllBonEngagements(): Collection
    {
        return BonEngagement::with($this->relations2)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAllBonEngagementsByDepartmentId(): Collection
    {
        return BonEngagement::with($this->relations2)
            ->whereHas('documentEngagement.workflow_documents', function ($query){
                $query->where('department_receive_id', $this->getDepartmentId());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAllBonEngagementsFinalValidation(): Collection
    {
        return BonEngagement::with($this->relations2)
            ->whereHas('documentEngagement.workflow_documents', function ($query){
                $query->where('department_receive_id', $this->getDepartmentId());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getBonEngagementById(int $id): mixed
    {
        return BonEngagement::with($this->relations)
            ->findOrFail($id);
    }

    public function createBonEngagement(array $data): mixed
    {
        try {

            $documentEngagement = DocumentEngagement::findOrFail($data['document_engagement_id']);
            $expressionBesoin = $documentEngagement->expressionBesoin;
            $expressionBesoin->etat_traitement = 'attente_validation_dcb';
            $expressionBesoin->save();
            

            $bonEngagement = new BonEngagement();
            $bonEngagement->ref = 'BE-' . Str::random(8);
            $bonEngagement->created_by = $this->getAuthenticatedUserId();
            $bonEngagement->document_engagement_id = $data['document_engagement_id'];
            $bonEngagement->date_emission = $data['date_emission'];
            $bonEngagement->montant_engagement = $data['montant_engagement'];
            $bonEngagement->status = 'brouillon';
            $bonEngagement->save();
            return $bonEngagement->load($this->relations);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateBonEngagement(array $data, int $id): mixed
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            $bonEngagement->update($data);
            return $bonEngagement->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function deleteBonEngagement(int $id): bool
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            return $bonEngagement->delete();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    public function validerBonEngagement(int $id): mixed
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            
            // Récupérer le document d'engagement associé
            $documentEngagement = $bonEngagement->documentEngagement;
            if (!$documentEngagement) {
                throw new \Exception("Aucun document d'engagement associé trouvé");
            }

            // Vérifier le solde disponible
            $ligneBudgetaireElementDocument = LigneBudgetaireElementDocument::whereHas('initialisation_budget', function($query) {
                    $query->where('etat', 'valide');
                })
                ->where('ligne_budgetaire_id', $documentEngagement->ligne_budgetaire_id)
                ->first();
            
            if (!$ligneBudgetaireElementDocument) {
                throw new \Exception("Aucune ligne budgétaire valide trouvée pour ce document. Vérifiez que l'initialisation du budget est validée.");
            }

            if ($bonEngagement->montant_engagement > $ligneBudgetaireElementDocument->solde_disponible) {
                throw new \Exception("Le montant de l'engagement ({$bonEngagement->montant_engagement}) est supérieur au solde disponible ({$ligneBudgetaireElementDocument->solde_disponible})");
            }

            // Mettre à jour le solde disponible
            $ligneBudgetaireElementDocument->update([
                'montant_engage' => $ligneBudgetaireElementDocument->montant_engage + $bonEngagement->montant_engagement,
                'solde_disponible' => $ligneBudgetaireElementDocument->solde_disponible - $bonEngagement->montant_engagement
            ]);

            // Valider le bon d'engagement
            $bonEngagement->update(['status' => 'valide']);
            
            return $bonEngagement->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error("Erreur lors de la validation du bon d'engagement: " . $e->getMessage());
            throw $e;
        }
    }

    public function rejeterBonEngagement(int $id): mixed
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            $bonEngagement->update(['status' => 'rejete']);
            return $bonEngagement->load($this->relations);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Final validation du bon d'engagement
     * @param int $id
     * @return mixed
     */
    public function finalValidation(int $id): mixed
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            if ($bonEngagement->conclusion_engagement == 'valide') {
                throw new \Exception("Le bon d'engagement est déjà validé");
            }
            $bonEngagement->update(['conclusion_engagement' => 'valide']);
            return $bonEngagement;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Archiver le bon d'engagement
     * @param int $id
     * @return mixed
     */
    public function archiverBonEngagement(int $id): mixed
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            if (!$bonEngagement->archive) {
                $bonEngagement->update(['archive' => true]);
            }
            if ($bonEngagement->archive) {
                throw new \Exception("Le bon d'engagement est déjà archivé");
            }
            return $bonEngagement;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Désarchiver le bon d'engagement
     * @param int $id
     * @return mixed
     */
    public function desarchiverBonEngagement(int $id): mixed
    {
        try {
            $bonEngagement = BonEngagement::findOrFail($id);
            if ($bonEngagement->archive) {
                $bonEngagement->update(['archive' => false]);
            }
            if (!$bonEngagement->archive) {
                throw new \Exception("Le bon d'engagement est déjà désarchivé");
            }
            return $bonEngagement;
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
}
