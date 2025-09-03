<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Stocks\App\Interfaces\ExpressionBesoinInterface;
use Asnec\Stocks\App\Models\ExpressionBesoin;
use Asnec\Stocks\App\Models\ExpressionBesoinArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpressionBesoinService implements ExpressionBesoinInterface
{
    use AuthUserTrait;

    public $relations = ['demandeur', 'departement', 'articles.article', 
    'articles.approbateur', 'created_by', 'updated_by', 'validation_by', 
    'visa_by', 'rejet_by', 'annulation_by', 'traite_by', 'archive_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllExpressionBesoins(int $id = null): mixed
    {
        $expressionBesoin = ExpressionBesoin::with($this->relations);
        if ($id) {
            return $expressionBesoin->findOrFail($id);
        }
        return $expressionBesoin->orderBy('created_at', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createExpressionBesoin(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $articles = $data['articles'] ?? [];
                unset($data['articles']);

                $expressionBesoin = ExpressionBesoin::create([
                    'objet' => $data['objet'],
                    'description' => $data['description'] ?? null,
                    'demandeur_id' => $data['demandeur_id'] ?? $this->getAuthenticatedUserId(),
                    'departement_id' => $data['departement_id'],
                    'date_emission' => $data['date_emission'] ?? now()->format('Y-m-d'),
                    'module' => 'stock',
                    'date_besoin' => $data['date_besoin'],
                    'priorite' => 'NORMALE',
                    'statut' => 'BROUILLON',
                    'etat' => 'EN_ATTENTE',
                    'statut_archive' => 'NON_ARCHIVEE',
                    'type_expression' => 'COMMANDE_FOURNISSEUR',
                    'created_by' => $this->getAuthenticatedUserId(),
                ]);

                if (!empty($articles)) {
                    foreach ($articles as $articleData) {
                        ExpressionBesoinArticle::create([
                            'expression_besoin_id' => $expressionBesoin->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_demandee' => $articleData['quantite_demandee'],
                            'unite_mesure' => $articleData['unite_mesure'] ?? null,
                            'justification' => $articleData['justification'] ?? null,
                            'statut' => 'EN_ATTENTE',
                        ]);
                    }
                }

                return $expressionBesoin;
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateExpressionBesoin(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                /*if ($expressionBesoin->isModifiable()) {
                    throw new \Exception('Impossible de modifier cette expression de besoin dans son état actuel');
                }*/

                $articles = $data['articles'] ?? null;
                unset($data['articles']);

                $updateData = [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ];
                
                if (isset($data['objet'])) $updateData['objet'] = $data['objet'];
                if (isset($data['description'])) $updateData['description'] = $data['description'];
                if (isset($data['date_besoin'])) $updateData['date_besoin'] = $data['date_besoin'];
                
                $expressionBesoin->update($updateData);

                if ($articles !== null) {
                    $expressionBesoin->articles()->delete();

                    foreach ($articles as $articleData) {
                        ExpressionBesoinArticle::create([
                            'expression_besoin_id' => $expressionBesoin->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_demandee' => $articleData['quantite_demandee'],
                            'quantite_approuvee' => $articleData['quantite_approuvee'] ?? null,
                            'unite_mesure' => $articleData['unite_mesure'] ?? null,
                            'justification' => $articleData['justification'] ?? null,
                            'statut' => $articleData['statut'] ?? 'EN_ATTENTE',
                            'commentaire_approbation' => $articleData['commentaire_approbation'] ?? null,
                            'approbateur_id' => isset($articleData['commentaire_approbation']) ? $this->getAuthenticatedUserId() : null,
                        ]);
                    }
                }

                return $expressionBesoin;
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $statut
     * @return Collection
     */
    public function filterByStatut(string $statut): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byStatut($statut)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $etat
     * @return Collection
     */
    public function filterByEtat(string $etat): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byEtat($etat)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $statutArchivage
     * @return Collection
     */
    public function filterByStatutArchivage(string $statutArchivage): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byStatutArchivage($statutArchivage)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $priorite
     * @return Collection
     */
    public function filterByPriorite(string $priorite): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byPriorite($priorite)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $module
     * @return Collection
     */
    public function filterByModule(string $module): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byModule($module)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les expressions de besoin selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterExpressionBesoins(array $filters = []): Collection
    {
        try {
            $query = ExpressionBesoin::with($this->relations);

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            if (isset($filters['etat']) && !empty($filters['etat'])) {
                $query->byEtat($filters['etat']);
            }

            if (isset($filters['statut_archivage']) && !empty($filters['statut_archivage'])) {
                $query->byStatutArchivage($filters['statut_archivage']);
            }

            if (isset($filters['priorite']) && !empty($filters['priorite'])) {
                $query->byPriorite($filters['priorite']);
            }

            if (isset($filters['module']) && !empty($filters['module'])) {
                $query->byModule($filters['module']);
            }

            if (isset($filters['departement_id']) && !empty($filters['departement_id'])) {
                $query->byDepartement($filters['departement_id']);
            }

            if (isset($filters['date_emission_debut']) && !empty($filters['date_emission_debut'])) {
                $query->where('date_emission', '>=', $filters['date_emission_debut']);
            }

            if (isset($filters['date_emission_fin']) && !empty($filters['date_emission_fin'])) {
                $query->where('date_emission', '<=', $filters['date_emission_fin']);
            }

            if (isset($filters['date_besoin_debut']) && !empty($filters['date_besoin_debut'])) {
                $query->where('date_besoin', '>=', $filters['date_besoin_debut']);
            }

            if (isset($filters['date_besoin_fin']) && !empty($filters['date_besoin_fin'])) {
                $query->where('date_besoin', '<=', $filters['date_besoin_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('code_eb', 'LIKE', "%{$search}%")
                      ->orWhere('objet', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            return $query->orderBy('date_emission', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param string|null $textValidation
     * @return mixed
     */
    public function validerExpressionBesoin(int $id, string $textValidation = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $textValidation) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeValidated()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être validée');
                }

                $updateData = [
                    'statut' => 'VALIDEE',
                    'validation_by' => $this->getAuthenticatedUserId(),
                    'date_validation' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ];

                if ($textValidation) {
                    $updateData['text_validation'] = $textValidation;
                }

                $expressionBesoin->update($updateData);

                return $expressionBesoin->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param string|null $textVisa
     * @return mixed
     */
    public function viserExpressionBesoin(int $id, string $textVisa = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $textVisa) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeVised()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être visée');
                }

                $updateData = [
                    'statut' => 'VISEE',
                    'visa_by' => $this->getAuthenticatedUserId(),
                    'date_visa' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ];

                if ($textVisa) {
                    $updateData['text_visa'] = $textVisa;
                }

                $expressionBesoin->update($updateData);

                return $expressionBesoin->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param string $motifRejet
     * @return mixed
     */
    public function rejeterExpressionBesoin(int $id, string $motifRejet): mixed
    {
        try {
            return DB::transaction(function () use ($id, $motifRejet) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeRejected()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être rejetée');
                }

                $expressionBesoin->update([
                    'statut' => 'REJETEE',
                    'motif_rejet' => $motifRejet,
                    'rejet_by' => $this->getAuthenticatedUserId(),
                    'date_rejet' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $expressionBesoin->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function traiterExpressionBesoin(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeTreated()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être traitée');
                }

                $expressionBesoin->update([
                    'etat' => 'TRAITE',
                    'traite_by' => $this->getAuthenticatedUserId(),
                    'date_traite' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $expressionBesoin->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param string|null $textAnnulation
     * @return mixed
     */
    public function annulerExpressionBesoin(int $id, string $textAnnulation = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $textAnnulation) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeCancelled()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être annulée');
                }

                $updateData = [
                    'etat' => 'ANNULEE',
                    'annulation_by' => $this->getAuthenticatedUserId(),
                    'date_annulation' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ];

                if ($textAnnulation) {
                    $updateData['text_annulation'] = $textAnnulation;
                }

                $expressionBesoin->update($updateData);

                return $expressionBesoin->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function archiverExpressionBesoin(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeArchived()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être archivée');
                }

                $expressionBesoin->update([
                    'statut_archive' => 'ARCHIVEE',
                    'archive_by' => $this->getAuthenticatedUserId(),
                    'date_archive' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $expressionBesoin->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteExpressionBesoin(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->isModifiable()) {
                    throw new \Exception('Impossible de supprimer cette expression de besoin dans son état actuel');
                }

                $expressionBesoin->articles()->delete();
                return $expressionBesoin->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
