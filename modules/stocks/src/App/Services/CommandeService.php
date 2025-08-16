<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Stocks\App\Interfaces\CommandeInterface;
use Asnec\Stocks\App\Models\Commande;
use Asnec\Stocks\App\Models\CommandeArticle;
use Asnec\Stocks\App\Models\ExpressionBesoin;
use Asnec\Stocks\App\Models\ExpressionBesoinArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommandeService implements CommandeInterface
{
    use AuthUserTrait;

    public $relations = ['expressionBesoin', 'fournisseur', 'articles.article', 'created_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllCommandes(int $id = null): mixed
    {
        $commande = Commande::with($this->relations);
        if ($id) {
            return $commande->findOrFail($id);
        }
        return $commande->orderBy('date_commande', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createCommande(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                // 1. Extraire et valider les données
                $articlesData = $data['articles'] ?? [];
                unset($data['articles']);

                if (empty($articlesData)) {
                    throw new \Exception('Au moins un article est requis pour créer une commande');
                }

                // 2. Récupérer et valider l'expression de besoin
                $expressionBesoin = ExpressionBesoin::findOrFail($data['expression_besoin_id']);
                $expressionBesoinArticles = $expressionBesoin->articles()->get()->keyBy('article_id');

                // 3. Créer la commande avec tous les champs explicites
                $commande = Commande::create([
                    'expression_besoin_id' => $data['expression_besoin_id'],
                    'fournisseur_id' => $data['fournisseur_id'] ?? null,
                    'date_commande' => $data['date_commande'],
                    'statut' => $data['statut'] ?? 'EN_ATTENTE',
                    'montant_total' => 0, // Sera calculé après ajout des articles
                    'description' => $data['description'] ?? null,
                    'created_by' => $this->getAuthenticatedUserId(),
                ]);

                // 4. Traiter chaque article de la commande
                $montantTotalCalcule = 0;

                foreach ($articlesData as $articleData) {
                    $articleId = $articleData['article_id'];
                    $quantiteCommandee = $articleData['quantite_commandee'];
                    $prixUnitaire = $articleData['prix_unitaire'] ?? 0;
                    $uniteMesure = $articleData['unite_mesure'];

                    // Vérifier que l'article existe dans l'expression de besoin
                    if (!$expressionBesoinArticles->has($articleId)) {
                        throw new \Exception("L'article ID {$articleId} n'existe pas dans l'expression de besoin associée");
                    }

                    $expressionBesoinArticle = $expressionBesoinArticles->get($articleId);

                    // Créer l'article de commande avec champs explicites
                    CommandeArticle::create([
                        'commande_id' => $commande->id,
                        'article_id' => $articleId,
                        'quantite_commandee' => $quantiteCommandee,
                        'quantite_recu' => 0, // Initialement 0
                        'prix_unitaire' => $prixUnitaire,
                        'unite_mesure' => $uniteMesure,
                        'livraison_partielle' => false, // Initialement false
                    ]);

                    // Mettre à jour l'expression de besoin avec la quantité approuvée
                    $expressionBesoinArticle->update([
                        'quantite_approuvee' => $quantiteCommandee,
                        'statut' => 'APPROUVEE',
                    ]);

                    // Calculer le montant pour cet article
                    $montantTotalCalcule += ($quantiteCommandee * $prixUnitaire);
                }

                // 5. Mettre à jour le montant total de la commande
                $commande->update([
                    'montant_total' => $montantTotalCalcule
                ]);

                // 6. Mettre à jour le statut de l'expression de besoin
                $expressionBesoin->update([
                    'statut' => 'APPROUVEE',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                // 7. Recharger la commande avec toutes les relations
                return $commande->load($this->relations);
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
    public function updateCommande(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $commande = Commande::findOrFail($id);

                if (!$commande->isModifiable()) {
                    throw new \Exception('Impossible de modifier cette commande dans son état actuel');
                }

                $articles = $data['articles'] ?? null;
                unset($data['articles']);

                $commande->update(array_merge($data, [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]));

                if ($articles !== null) {
                    $commande->articles()->delete();
                    $this->validateAndCreateCommandeArticles($commande, $articles, $commande->expressionBesoin);
                    $commande->calculateMontantTotal();
                }

                return $commande->load($this->relations);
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
    public function getCommandesByStatut(string $statut): Collection
    {
        try {
            return Commande::with($this->relations)
                ->byStatut($statut)
                ->orderBy('date_commande', 'desc')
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
    public function getCommandesByFournisseur(int $fournisseurId): Collection
    {
        try {
            return Commande::with($this->relations)
                ->byFournisseur($fournisseurId)
                ->orderBy('date_commande', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $expressionBesoinId
     * @return Collection
     */
    public function getCommandesByExpressionBesoin(int $expressionBesoinId): Collection
    {
        try {
            return Commande::with($this->relations)
                ->byExpressionBesoin($expressionBesoinId)
                ->orderBy('date_commande', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getCommandesEnAttente(): Collection
    {
        try {
            return Commande::with($this->relations)
                ->enAttente()
                ->orderBy('date_commande', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getCommandesConfirmees(): Collection
    {
        try {
            return Commande::with($this->relations)
                ->confirmees()
                ->orderBy('date_commande', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getCommandesLivrees(): Collection
    {
        try {
            return Commande::with($this->relations)
                ->livrees()
                ->orderBy('date_commande', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les commandes selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterCommandes(array $filters = []): Collection
    {
        try {
            $query = Commande::with($this->relations);

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            if (isset($filters['fournisseur_id']) && !empty($filters['fournisseur_id'])) {
                $query->byFournisseur($filters['fournisseur_id']);
            }

            if (isset($filters['expression_besoin_id']) && !empty($filters['expression_besoin_id'])) {
                $query->byExpressionBesoin($filters['expression_besoin_id']);
            }

            if (isset($filters['date_commande_debut']) && !empty($filters['date_commande_debut'])) {
                $query->where('date_commande', '>=', $filters['date_commande_debut']);
            }

            if (isset($filters['date_commande_fin']) && !empty($filters['date_commande_fin'])) {
                $query->where('date_commande', '<=', $filters['date_commande_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('ref_commande', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            return $query->orderBy('date_commande', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function confirmCommande(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeConfirmed()) {
                    throw new \Exception('Cette commande ne peut pas être confirmée');
                }

                $commande->update([
                    'statut' => 'CONFIRMEE',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $commande->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param array $livraisons
     * @return mixed
     */
    public function livrerCommande(int $id, array $livraisons = []): mixed
    {
        try {
            return DB::transaction(function () use ($id, $livraisons) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeDelivered()) {
                    throw new \Exception('Cette commande ne peut pas être livrée');
                }

                // Traiter les livraisons d'articles
                foreach ($livraisons as $livraison) {
                    $commandeArticle = $commande->articles()->where('article_id', $livraison['article_id'])->firstOrFail();

                    $nouvelleQuantiteRecu = $commandeArticle->quantite_recu + $livraison['quantite_livree'];

                    if ($nouvelleQuantiteRecu > $commandeArticle->quantite_commandee) {
                        throw new \Exception('La quantité livrée ne peut pas dépasser la quantité commandée');
                    }

                    $commandeArticle->update([
                        'quantite_recu' => $nouvelleQuantiteRecu,
                    ]);

                    $commandeArticle->updateLivraisonStatus();
                }

                // Mettre à jour le statut global de la commande
                if ($commande->isCompletelyDelivered()) {
                    $statutCommande = 'LIVREE';
                } elseif ($commande->isPartiallyDelivered()) {
                    $statutCommande = 'LIVREE_PARTIELLE';
                } else {
                    $statutCommande = $commande->statut; // Garder le statut actuel
                }

                $commande->update([
                    'statut' => $statutCommande,
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $commande->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @param string $motifAnnulation
     * @return mixed
     */
    public function annulerCommande(int $id, string $motifAnnulation): mixed
    {
        try {
            return DB::transaction(function () use ($id, $motifAnnulation) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeCancelled()) {
                    throw new \Exception('Cette commande ne peut pas être annulée');
                }

                $commande->update([
                    'statut' => 'ANNULEE',
                    'description' => ($commande->description ? $commande->description . "\n\n" : '') .
                                   "Motif d'annulation: " . $motifAnnulation,
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $commande->load($this->relations);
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
    public function deleteCommande(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $commande = Commande::findOrFail($id);

                if (!$commande->isModifiable()) {
                    throw new \Exception('Impossible de supprimer cette commande dans son état actuel');
                }

                $commande->articles()->delete();
                return $commande->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Créer les articles de commande et mettre à jour l'expression de besoin
     */
    private function validateAndCreateCommandeArticles(Commande $commande, array $articles, ExpressionBesoin $expressionBesoin): void
    {
        $expressionBesoinArticles = $expressionBesoin->articles()->get()->keyBy('article_id');

        foreach ($articles as $articleData) {
            $articleId = $articleData['article_id'];

            // Vérifier que l'article existe dans l'expression de besoin
            if (!$expressionBesoinArticles->has($articleId)) {
                throw new \Exception("L'article ID {$articleId} n'existe pas dans l'expression de besoin associée");
            }

            $expressionBesoinArticle = $expressionBesoinArticles->get($articleId);

            // Mettre à jour la quantité approuvée avec la quantité commandée
            $expressionBesoinArticle->update([
                'quantite_approuvee' => $articleData['quantite_commandee'],
                'statut' => 'APPROUVEE'
            ]);

            CommandeArticle::create([
                'commande_id' => $commande->id,
                'article_id' => $articleId,
                'quantite_commandee' => $articleData['quantite_commandee'],
                'prix_unitaire' => $articleData['prix_unitaire'] ?? null,
                'unite_mesure' => $articleData['unite_mesure'],
            ]);
        }
    }

    /**
     * Mettre à jour le statut de l'expression de besoin et synchroniser les quantités
     */
    private function updateExpressionBesoinStatus(ExpressionBesoin $expressionBesoin, Commande $commande): void
    {
        // Mettre à jour les quantités livrées dans l'expression de besoin
        foreach ($commande->articles as $commandeArticle) {
            $expressionBesoinArticle = $expressionBesoin->articles()
                ->where('article_id', $commandeArticle->article_id)
                ->first();

            if ($expressionBesoinArticle) {
                $expressionBesoinArticle->update([
                    'quantite_livree' => $expressionBesoinArticle->quantite_livree + $commandeArticle->quantite_commandee
                ]);

                $expressionBesoinArticle->updateDeliveryStatus();
            }
        }

        // Mettre à jour le statut global de l'expression de besoin
        $expressionBesoin->update([
            'statut' => 'APPROUVEE',
            'updated_by' => $this->getAuthenticatedUserId(),
        ]);
    }
}
