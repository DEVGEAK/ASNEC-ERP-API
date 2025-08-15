<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Stocks\App\Interfaces\EntreeInterface;
use Asnec\Stocks\App\Models\Entree;
use Asnec\Stocks\App\Models\EntreeArticle;
use Asnec\Stocks\App\Models\LotArticle;
use Asnec\Stocks\App\Models\Mouvement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EntreeService implements EntreeInterface
{
    use AuthUserTrait;

    public $relations = ['entrepot', 'fournisseur', 'articles.article', 'created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllEntrees(int $id = null): mixed
    {
        $entree = Entree::with($this->relations);
        if ($id) {
            return $entree->findOrFail($id);
        }
        return $entree->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createEntree(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $articles = $data['articles'] ?? [];
                unset($data['articles']);

                $entree = Entree::create(array_merge($data, [
                    'created_by' => $this->getAuthenticatedUserId(),
                    'statut' => $data['statut'] ?? 'BROUILLON',
                ]));

                if (!empty($articles)) {
                    foreach ($articles as $articleData) {
                        EntreeArticle::create([
                            'entree_id' => $entree->id,
                            'lot_article_id' => $articleData['article_id'],
                            'quantite' => $articleData['quantite'],
                            'prix_unitaire_ht' => $articleData['prix_unitaire_ht'] ?? 0,
                            'prix_unitaire_ttc' => $articleData['prix_unitaire_ttc'] ?? 0,
                            'taux_tva' => $articleData['taux_tva'] ?? 0,
                            'date_peremption' => $articleData['date_peremption'] ?? null,
                            'date_fabrication' => $articleData['date_fabrication'] ?? null,
                        ]);
                    }
                }

                $this->calculateTotals($entree);
                return $entree->load($this->relations);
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
    public function updateEntree(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $entree = Entree::findOrFail($id);

                if ($entree->statut === 'VALIDEE') {
                    throw new \Exception('Impossible de modifier une entrée validée');
                }

                $articles = $data['articles'] ?? null;
                unset($data['articles']);

                $entree->update(array_merge($data, [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]));

                if ($articles !== null) {
                    $entree->articles()->delete();

                    foreach ($articles as $articleData) {
                        EntreeArticle::create([
                            'entree_id' => $entree->id,
                            'lot_article_id' => $articleData['article_id'],
                            'quantite' => $articleData['quantite'],
                            'prix_unitaire_ht' => $articleData['prix_unitaire_ht'] ?? 0,
                            'prix_unitaire_ttc' => $articleData['prix_unitaire_ttc'] ?? 0,
                            'taux_tva' => $articleData['taux_tva'] ?? 0,
                            'date_peremption' => $articleData['date_peremption'] ?? null,
                            'date_fabrication' => $articleData['date_fabrication'] ?? null,
                        ]);
                    }
                }

                $this->calculateTotals($entree);
                return $entree->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $type
     * @return Collection
     */
    public function getEntreesByType(string $type): Collection
    {
        try {
            return Entree::with($this->relations)
                ->byType($type)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $statut
     * @return Collection
     */
    public function getEntreesByStatut(string $statut): Collection
    {
        try {
            return Entree::with($this->relations)
                ->byStatut($statut)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $entrepotId
     * @return Collection
     */
    public function getEntreesByEntrepot(int $entrepotId): Collection
    {
        try {
            return Entree::with($this->relations)
                ->byEntrepot($entrepotId)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $fournisseurId
     * @return Collection
     */
    public function getEntreesByFournisseur(int $fournisseurId): Collection
    {
        try {
            return Entree::with($this->relations)
                ->byFournisseur($fournisseurId)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getValidatedEntrees(): Collection
    {
        try {
            return Entree::with($this->relations)
                ->validees()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getBrouillonEntrees(): Collection
    {
        try {
            return Entree::with($this->relations)
                ->brouillons()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les entrées selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterEntrees(array $filters = []): Collection
    {
        try {
            $query = Entree::with($this->relations);

            if (isset($filters['type_entree']) && !empty($filters['type_entree'])) {
                $query->byType($filters['type_entree']);
            }

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            if (isset($filters['entrepot_id']) && !empty($filters['entrepot_id'])) {
                $query->byEntrepot($filters['entrepot_id']);
            }

            if (isset($filters['fournisseur_id']) && !empty($filters['fournisseur_id'])) {
                $query->byFournisseur($filters['fournisseur_id']);
            }

            if (isset($filters['date_debut']) && !empty($filters['date_debut'])) {
                $query->where('date_entree', '>=', $filters['date_debut']);
            }

            if (isset($filters['date_fin']) && !empty($filters['date_fin'])) {
                $query->where('date_entree', '<=', $filters['date_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('code_entree', 'LIKE', "%{$search}%")
                      ->orWhere('bon_livraison', 'LIKE', "%{$search}%")
                      ->orWhere('observations', 'LIKE', "%{$search}%");
                });
            }

            return $query->orderBy('date_entree', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function validateEntree(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $entree = Entree::findOrFail($id);

                if ($entree->statut !== 'BROUILLON') {
                    throw new \Exception('Seules les entrées en brouillon peuvent être validées');
                }

                if ($entree->articles()->count() === 0) {
                    throw new \Exception('Impossible de valider une entrée sans articles');
                }

                $entree->update([
                    'statut' => 'VALIDEE',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $entree->load($this->relations);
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
    public function cancelEntree(int $id): mixed
    {
        try {
            $entree = Entree::findOrFail($id);

            if ($entree->statut === 'ANNULEE') {
                throw new \Exception('Cette entrée est déjà annulée');
            }

            $entree->update([
                'statut' => 'ANNULEE',
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            return $entree->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Calculer les totaux de l'entrée
     * @param Entree $entree
     */
    private function calculateTotals(Entree $entree): void
    {
        $montantTotal = $entree->articles()->get()->sum(function ($article) {
            return $article->montant_ttc;
        });

        $entree->update(['montant_total' => $montantTotal]);
    }

    /**
     * Traiter la validation d'un article d'entrée
     */
    private function processValidationArticle(
        EntreeArticle $entreeArticle,
        int $entrepotId,
        int $entreeId,
        int $userId
    ): void {
        $articleId = $entreeArticle->lot_article_id;

        // 1. Recherche ou création du lot
        $lot = LotArticle::findOrCreateLot($articleId, $entrepotId);

        // 2. Calcul du stock avant
        $stockAvant = $lot->quantite_physique;

        // 3. Ajout du stock au lot
        $lot->ajouterStock(
            $entreeArticle->quantite,
            $entreeArticle->prix_unitaire_ht,
            $entreeArticle->prix_unitaire_ttc,
            $entreeArticle->date_peremption,
            $entreeArticle->date_fabrication
        );

        // 4. Création du mouvement de stock
        Mouvement::enregistrerEntree(
            $articleId,
            $entrepotId,
            $entreeArticle->quantite,
            $stockAvant,
            $userId,
            $entreeId
        );
    }
}
