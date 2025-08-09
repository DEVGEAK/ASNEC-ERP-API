<?php

namespace Asnec\Budgetaire\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budgetaire\App\Interfaces\InitialisationBudgetInterface;
use Asnec\Budgetaire\App\Models\InitialisationBudget;
use Asnec\Budgetaire\App\Models\LigneBudgetaireElementDocument;
use Asnec\Budgetaire\App\Models\LigneBudgetaireCompteBancaire;
use Asnec\Budgetaire\App\Models\CompteBancaire;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;

class InitialisationBudgetService implements InitialisationBudgetInterface
{
    use AuthUserTrait;
    public function getAllBudgets(): \Illuminate\Database\Eloquent\Collection
    {
        try {
            return InitialisationBudget::with([
                "created_by", "updated_by", "documents_strategique",
            ])
                ->orderBy("created_at", "desc")
                ->get();
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la récupération des budgets: ' . $e->getMessage());
        }
    }

    public function getBudgetById($id) {
        try {
            // Récupération du budget avec ses relations
            $budget = InitialisationBudget::with([
                'created_by',
                'documents_strategique' => [
                    'parent',
                    'elements' => [
                        'department',
                        'ligne_budget_elements' => [
                            'ligne_budgetaire',
                        ]
                    ],
                ]
            ])->findOrFail($id);

            // Restructuration des données par département
            $budgetData = $budget->toArray();
            $departmentsData = [];

            foreach ($budgetData['documents_strategique']['elements'] as $element) {
                $departmentId = $element['department_id'];
                $departmentName = $element['department']['name'];

                if (!isset($departmentsData[$departmentId])) {
                    $departmentsData[$departmentId] = [
                        'id' => $departmentId,
                        'name' => $departmentName,
                        'description' => $element['department']['description'],
                        'elements' => [],
                        'total_budget_prevu' => 0
                    ];
                }

                $departmentsData[$departmentId]['elements'][] = $element;

                // Calculer le total des budgets prévus pour ce département
                foreach ($element['ligne_budget_elements'] as $lbe) {
                    $departmentsData[$departmentId]['total_budget_prevu'] += $lbe['bugdet_prevu'];
                }
            }

            // Mettre à jour la structure de la réponse
            $result = [
                'id' => $budgetData['id'],
                'titre' => $budgetData['titre'],
                'date_ouverture' => $budgetData['date_ouverture'],
                'date_cloture' => $budgetData['date_cloture'],
                'etat' => $budgetData['etat'],
                'montant_total_estime' => $budgetData['montant_total_estime'],
                'documents_strategique' => [
                    'id' => $budgetData['documents_strategique']['id'],
                    'titre' => $budgetData['documents_strategique']['titre'],
                    'type' => $budgetData['documents_strategique']['type'],
                    'description' => $budgetData['documents_strategique']['description']
                ],
                'departments' => array_values($departmentsData)
            ];
            return $result;
        } catch (ModelNotFoundException $e) {
            return [
                'status' => false,
                'msg' => 'Budget non trouvé',
                'errors' => 'Budget non trouvé avec l\'ID: ' . $id
            ];
        } catch (Exception $e) {
            return [
                'status' => false,
                'msg' => 'Une erreur s\'est produite',
                'errors' => 'Erreur lors de la récupération du budget: ' . $e->getMessage()
            ];
        }
    }


    /*public function getBudgetById($id)
    {
        try {
            $budget = InitialisationBudget::with([
                'created_by',
                'documents_strategique'=>[
                    'parent',
                    'elements'=>[
                        'department',
                        'ligne_budget_elements'=>[
                            'ligne_budgetaire',
                            'element_document.department'
                        ]
                    ],
                ]
                ])->findOrFail($id);
            return $budget;
        } catch (ModelNotFoundException $e) {
            throw new ModelNotFoundException('Budget non trouvé avec l\'ID: ' . $id);
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la récupération du budget: ' . $e->getMessage());
        }
    }*/

    public function createBudget(array $data)
    {
        try {
            return DB::transaction(function () use ($data) {
                // Calculer le montant total estimé à partir des lignes budgétaires
                $montantTotalEstime = 0;
                if (isset($data['ligne_element_documents'])) {
                    foreach ($data['ligne_element_documents'] as $ligne) {
                        $montantTotalEstime += $ligne['bugdet_prevu'];
                    }
                }

                $budget = InitialisationBudget::create([
                    'titre' => $data['titre'],
                    'referentiel' => $data['referentiel'] ?? null,
                    'description' => $data['description'] ?? null,
                    'date_ouverture' => $data['date_ouverture'] ?? null,
                    'date_cloture' => $data['date_cloture'] ?? null,
                    'montant_total_estime' => $montantTotalEstime,
                    'documents_strategique_id' => $data['documents_strategique_id'],
                    'etat' => 'brouillon',
                    'created_by'=>$this->getAuthenticatedUserId()
                ]);

                if (isset($data['ligne_element_documents'])) {
                    foreach ($data['ligne_element_documents'] as $ligne) {
                        LigneBudgetaireElementDocument::create([
                            'bugdet_prevu' => $ligne['bugdet_prevu'],
                            'element_document_id' => $ligne['element_document_id'],
                            'ligne_budgetaire_id' => $ligne['ligne_budgetaire_id'],
                            'initialisation_budget_id' => $budget->id,
                            'solde_disponible'=> $ligne['bugdet_prevu']
                        ]);
                    }
                }

                return $budget->load('ligne_budgetaire_element_document');
            });
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la création du budget: ' . $e->getMessage());
        }
    }

    public function updateBudget($id, array $data)
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $budget = InitialisationBudget::findOrFail($id);

                if ($budget->etat !== 'brouillon') {
                    throw new Exception('Seul un budget en brouillon peut être modifié');
                }

                $budget->update([
                    'code' => $data['code'],
                    'titre' => $data['titre'],
                    'referentiel' => $data['referentiel'] ?? null,
                    'description' => $data['description'] ?? null,
                    'date_ouverture' => $data['date_ouverture'] ?? null,
                    'date_cloture' => $data['date_cloture'] ?? null,
                    'montant_total_estime' => $data['montant_total_estime'] ?? 0,
                    'documents_strategique_id' => $data['documents_strategique_id']
                ]);

                if (isset($data['ligne_element_documents'])) {
                    // Supprimer les anciennes lignes
                    $budget->ligne_element_documents()->delete();

                    // Créer les nouvelles lignes
                    foreach ($data['ligne_element_documents'] as $ligne) {
                        LigneBudgetaireElementDocument::create([
                            'bugdet_prevu' => $ligne['bugdet_prevu'],
                            'fonds_annee_cours' => $ligne['fonds_annee_cours'] ?? null,
                            'fonds_reste_couvrir' => $ligne['fonds_reste_couvrir'] ?? null,
                            'element_document_id' => $ligne['element_document_id'],
                            'ligne_budgetaire_id' => $ligne['ligne_budgetaire_id'],
                            'initialisation_budget_id' => $budget->id
                        ]);
                    }
                }

                return $budget->load('ligne_element_documents');
            });
        } catch (ModelNotFoundException $e) {
            throw new ModelNotFoundException('Budget non trouvé avec l\'ID: ' . $id);
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la mise à jour du budget: ' . $e->getMessage());
        }
    }

    public function deleteBudget($id)
    {
        try {
            $budget = InitialisationBudget::findOrFail($id);

            if ($budget->etat !== 'brouillon') {
                throw new Exception('Seul un budget en brouillon peut être supprimé');
            }

            return $budget->delete();
        } catch (ModelNotFoundException $e) {
            throw new ModelNotFoundException('Budget non trouvé avec l\'ID: ' . $id);
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la suppression du budget: ' . $e->getMessage());
        }
    }

    public function validateBudget($id)
    {
        try {
            $budget = InitialisationBudget::findOrFail($id);

            if ($budget->etat !== 'brouillon') {
                throw new Exception('Seul un budget en brouillon peut être validé');
            }

            $budget->update(['etat' => 'valide']);
            return $budget;
        } catch (ModelNotFoundException $e) {
            throw new ModelNotFoundException('Budget non trouvé avec l\'ID: ' . $id);
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la validation du budget: ' . $e->getMessage());
        }
    }

    public function updateCompteBancaireSolde($id)
    {
        try {
            return DB::transaction(function () use ($id) {
                // Étape 1: Vérifier que le budget existe
                $budget = InitialisationBudget::findOrFail($id);

                // Étape 2: Récupérer toutes les lignes budgétaires avec leurs fonds_annee_anterieur
                $lignesBudgetaires = LigneBudgetaireElementDocument::where('initialisation_budget_id', $id)
                    ->whereNotNull('fonds_annee_anterieur')
                    ->where('fonds_annee_anterieur', '>', 0)
                    ->select('id', 'ligne_budgetaire_id', 'fonds_annee_anterieur')
                    ->get();

                if ($lignesBudgetaires->isEmpty()) {
                    throw new Exception('Aucune ligne budgétaire avec des fonds antérieurs trouvée pour ce budget');
                }

                // Étape 3: Récupérer les comptes bancaires associés aux lignes budgétaires
                $ligneBudgetaireIds = $lignesBudgetaires->pluck('ligne_budgetaire_id')->unique()->toArray();

                $comptesBancaires = LigneBudgetaireCompteBancaire::whereIn('ligne_budgetaire_id', $ligneBudgetaireIds)
                    ->select('compte_bancaire_id', 'ligne_budgetaire_id')
                    ->get();

                if ($comptesBancaires->isEmpty()) {
                    throw new Exception('Aucun compte bancaire trouvé pour les lignes budgétaires de ce budget');
                }

                // Étape 4: Calculer les montants par compte bancaire
                $compteBancaireMontants = [];
                foreach ($lignesBudgetaires as $ligne) {
                    // Trouver tous les comptes bancaires liés à cette ligne budgétaire
                    $comptesLigne = $comptesBancaires->where('ligne_budgetaire_id', $ligne->ligne_budgetaire_id);

                    foreach ($comptesLigne as $compte) {
                        $compteId = $compte->compte_bancaire_id;
                        $montant = $ligne->fonds_annee_anterieur;

                        if (!isset($compteBancaireMontants[$compteId])) {
                            $compteBancaireMontants[$compteId] = [
                                'total' => 0,
                                'lignes' => []
                            ];
                        }
                        $compteBancaireMontants[$compteId]['total'] += $montant;
                        $compteBancaireMontants[$compteId]['lignes'][] = [
                            'ligne_id' => $ligne->id,
                            'montant' => $montant
                        ];
                    }
                }

                // Étape 5: Mettre à jour les soldes des comptes bancaires
                $updatedComptes = [];
                foreach ($compteBancaireMontants as $compteId => $data) {
                    $compteBancaire = CompteBancaire::find($compteId);
                    if ($compteBancaire) {
                        $ancienSolde = $compteBancaire->solde_actuel;
                        $compteBancaire->solde_actuel += $data['total'];
                        $compteBancaire->save();

                        $updatedComptes[] = [
                            'id' => $compteBancaire->id,
                            'nom_banque' => $compteBancaire->nom_banque,
                            'numero_compte' => $compteBancaire->numero_compte,
                            'ancien_solde' => $ancienSolde,
                            'montant_ajoute' => $data['total'],
                            'nouveau_solde' => $compteBancaire->solde_actuel,
                            'details_lignes' => $data['lignes']
                        ];
                    }
                }

                return [
                    'budget' => [
                        'id' => $budget->id,
                        'code' => $budget->code,
                        'titre' => $budget->titre
                    ],
                    'comptes_mis_a_jour' => $updatedComptes,
                    'total_montant_ajoute' => array_sum(array_column($compteBancaireMontants, 'total'))
                ];
            });
        } catch (ModelNotFoundException $e) {
            throw new ModelNotFoundException('Budget non trouvé avec l\'ID: ' . $id);
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la mise à jour des soldes bancaires: ' . $e->getMessage());
        }
    }

    public function closeBudget($id)
    {
        try {
            $budget = InitialisationBudget::findOrFail($id);

            if ($budget->etat !== 'valide') {
                throw new Exception('Seul un budget validé peut être clôturé');
            }

            $budget->update(['etat' => 'cloture']);
            return $budget;
        } catch (ModelNotFoundException $e) {
            throw new ModelNotFoundException('Budget non trouvé avec l\'ID: ' . $id);
        } catch (Exception $e) {
            throw new Exception('Erreur lors de la clôture du budget: ' . $e->getMessage());
        }
    }
}
