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

    public $relations = ['demandeur', 'departement', 'articles.article', 'articles.approbateur', 'created_by'];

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
        return $expressionBesoin->orderBy('date_emission', 'desc')->get();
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

                $expressionBesoin = ExpressionBesoin::create(array_merge($data, [
                    'created_by' => $this->getAuthenticatedUserId(),
                    'statut' => $data['statut'] ?? 'BROUILLON',
                ]));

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

                return $expressionBesoin->load($this->relations);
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

                $expressionBesoin->update(array_merge($data, [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]));

                if ($articles !== null) {
                    $expressionBesoin->articles()->delete();

                    foreach ($articles as $articleData) {
                        ExpressionBesoinArticle::create([
                            'expression_besoin_id' => $expressionBesoin->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_demandee' => $articleData['quantite_demandee'],
                            'quantite_approuvee' => $articleData['quantite_approuvee'] ?? null,
                            'unite_mesure' => $articleData['unite_mesure'],
                            'justification' => $articleData['justification'],
                            'statut' => $articleData['statut'] ?? 'EN_ATTENTE',
                            'commentaire_approbation' => $articleData['commentaire_approbation'] ?? null,
                            'approbateur_id' => isset($articleData['commentaire_approbation']) ? $this->getAuthenticatedUserId() : null,
                        ]);
                    }
                }

                return $expressionBesoin->load($this->relations);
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
    public function getExpressionBesoinsByStatut(string $statut): Collection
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
     * @param string $priorite
     * @return Collection
     */
    public function getExpressionBesoinsByPriorite(string $priorite): Collection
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
     * @param int $demandeurId
     * @return Collection
     */
    public function getExpressionBesoinsByDemandeur(int $demandeurId): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byDemandeur($demandeurId)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $departementId
     * @return Collection
     */
    public function getExpressionBesoinsByDepartement(int $departementId): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->byDepartement($departementId)
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getBrouillonExpressionBesoins(): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->brouillons()
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getValidatedExpressionBesoins(): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->validees()
                ->orderBy('date_emission', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getApprovedExpressionBesoins(): Collection
    {
        try {
            return ExpressionBesoin::with($this->relations)
                ->approuvees()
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

            if (isset($filters['priorite']) && !empty($filters['priorite'])) {
                $query->byPriorite($filters['priorite']);
            }

            if (isset($filters['demandeur_id']) && !empty($filters['demandeur_id'])) {
                $query->byDemandeur($filters['demandeur_id']);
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
     * @return mixed
     */
    public function validateExpressionBesoin(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeValidated()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être validée');
                }

                $expressionBesoin->update([
                    'statut' => 'VALIDEE',
                    'date_validation' => now(),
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
     * @param array $approvals
     * @return mixed
     */
    public function approveExpressionBesoin(int $id, array $approvals = []): mixed
    {
        try {
            return DB::transaction(function () use ($id, $approvals) {
                $expressionBesoin = ExpressionBesoin::findOrFail($id);

                if (!$expressionBesoin->canBeApproved()) {
                    throw new \Exception('Cette expression de besoin ne peut pas être approuvée');
                }

                $approbateur = $this->getAuthenticatedUserId();

                // Traiter les approbations d'articles
                foreach ($approvals as $approval) {
                    $article = $expressionBesoin->articles()->findOrFail($approval['article_id']);
                    $article->update([
                        'quantite_approuvee' => $approval['quantite_approuvee'],
                        'statut' => $approval['quantite_approuvee'] > 0 ? 'APPROUVEE' : 'REJETEE',
                        'commentaire_approbation' => $approval['commentaire_approbation'] ?? null,
                        'approbateur_id' => $approbateur,
                    ]);
                }

                // Mettre à jour le statut global
                $hasApprovedArticles = $expressionBesoin->articles()->where('statut', 'APPROUVEE')->exists();
                $allRejected = $expressionBesoin->articles()->where('statut', '!=', 'REJETEE')->count() === 0;

                if ($allRejected) {
                    $statut = 'REJETEE';
                } elseif ($hasApprovedArticles) {
                    $statut = 'APPROUVEE';
                } else {
                    $statut = 'REJETEE';
                }

                $expressionBesoin->update([
                    'statut' => $statut,
                    'updated_by' => $approbateur,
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
     * @param string $motifRejet
     * @return mixed
     */
    public function rejectExpressionBesoin(int $id, string $motifRejet): mixed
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
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                // Rejeter tous les articles associés
                $expressionBesoin->articles()->update([
                    'statut' => 'REJETEE',
                    'commentaire_approbation' => 'Expression de besoin rejetée: ' . $motifRejet,
                    'approbateur_id' => $this->getAuthenticatedUserId(),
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
