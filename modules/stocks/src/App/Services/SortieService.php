<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Stocks\App\Interfaces\SortieInterface;
use Asnec\Stocks\App\Models\Sortie;
use Asnec\Stocks\App\Models\SortieArticle;
use Asnec\Stocks\App\Models\LotArticle;
use Asnec\Stocks\App\Models\Mouvement;
use Asnec\Stocks\App\Models\Commande;
use Asnec\Stocks\App\Models\CommandeArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SortieService implements SortieInterface
{
    use AuthUserTrait;

    public $relations = [
        'entrepotOrigine', 
        'tiersDestination', 
        'chantierDestination', 
        'entrepotDestination', 
        'expressionBesoin',
        'commande', 
        'articles.article', 
        'created_by',
        'validated_by'
    ];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllSorties(int $id = null): mixed
    {
        $sortie = Sortie::with($this->relations);
        if ($id) {
            return $sortie->findOrFail($id);
        }
        return $sortie->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createSortie(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $articles = $data['articles'] ?? [];
                unset($data['articles']);

                $sortie = Sortie::create(array_merge($data, [
                    'created_by' => $this->getAuthenticatedUserId(),
                    'etat' => $data['etat'] ?? 'BROUILLON',
                ]));

                // Créer les articles de sortie
                $sortieArticles = [];
                if (!empty($articles)) {
                    foreach ($articles as $articleData) {
                        $sortieArticle = SortieArticle::create([
                            'sortie_id' => $sortie->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_sortie' => $articleData['quantite_sortie'],
                            'prix_unitaire' => $articleData['prix_unitaire'] ?? 0,
                            'observations' => $articleData['observations'] ?? null,
                        ]);

                        $sortieArticles[] = $sortieArticle;

                        // Gestion des lots et mouvements seulement si la sortie est validée
                        if (($data['etat'] ?? 'BROUILLON') === 'VALIDEE') {
                            $this->gererLotEtMouvementSortie($sortie, $sortieArticle);
                        }
                    }
                }

                // Synchroniser avec la commande liée si présente
                if (isset($data['commande_id']) && $data['commande_id'] && !empty($sortieArticles)) {
                    $this->synchroniserAvecCommande($sortie, $sortieArticles);
                }

                // Calculer le montant total
                $montantTotal = 0;
                foreach ($sortieArticles as $sortieArticle) {
                    $montantTotal += $sortieArticle->prix_total;
                }
                $sortie->update(['montant_total' => $montantTotal]);

                return $sortie->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Gérer les lots et mouvements pour une sortie d'article
     */
    private function gererLotEtMouvementSortie(Sortie $sortie, SortieArticle $sortieArticle): void
    {
        $articleId = $sortieArticle->article_id;
        $entrepotId = $sortie->id_entrepot_origine;
        $quantiteSortie = $sortieArticle->quantite_sortie;

        // 1. Vérifier le stock disponible
        $lot = LotArticle::where('article_id', $articleId)
            ->where('entrepot_id', $entrepotId)
            ->first();

        if (!$lot) {
            throw new \Exception("Aucun stock disponible pour l'article dans cet entrepôt");
        }

        if ($lot->quantite_disponible < $quantiteSortie) {
            throw new \Exception("Stock insuffisant. Disponible: {$lot->quantite_disponible}, Demandé: {$quantiteSortie}");
        }

        // 2. Calculer le stock avant pour le mouvement
        $stockAvant = $lot->quantite_disponible;

        // 3. Mettre à jour les quantités du lot
        $nouvelleQuantitePhysique = $lot->quantite_physique - $quantiteSortie;
        $nouvelleQuantiteVirtuelle = $lot->quantite_virtuelle - $quantiteSortie;
        $nouvelleQuantiteDisponible = $lot->quantite_disponible - $quantiteSortie;

        $lot->update([
            'quantite_physique' => max(0, $nouvelleQuantitePhysique),
            'quantite_virtuelle' => max(0, $nouvelleQuantiteVirtuelle),
            'quantite_disponible' => max(0, $nouvelleQuantiteDisponible),
        ]);

        // 4. Créer le mouvement de stock (sortie)
        Mouvement::enregistrerSortie(
            $articleId,
            $entrepotId,
            $quantiteSortie,
            $stockAvant,
            $this->getAuthenticatedUserId(),
            $sortie->id,
            $sortie->type_sortie
        );

        // 5. Gestion spécifique selon le type de sortie
        $this->gererTransfertSiNecessaire($sortie, $sortieArticle, $quantiteSortie);
    }

    /**
     * Gérer les transferts vers un autre entrepôt si nécessaire
     */
    private function gererTransfertSiNecessaire(Sortie $sortie, SortieArticle $sortieArticle, float $quantiteSortie): void
    {
        // Si c'est un transfert vers un autre entrepôt, ajouter le stock à la destination
        if (in_array($sortie->type_sortie, ['TRANSFERT_DEPOT', 'TRANSFERT_SORTANT']) && $sortie->id_entrepot_destination) {
            $articleId = $sortieArticle->article_id;
            $entrepotDestinationId = $sortie->id_entrepot_destination;

            // Recherche ou création du lot dans l'entrepôt de destination
            $lotDestination = LotArticle::findOrCreateLot($articleId, $entrepotDestinationId);

            // Calculer le stock avant pour le mouvement d'entrée
            $stockAvantDestination = $lotDestination->quantite_physique;

            // Ajouter le stock au lot de destination
            $lotDestination->update([
                'quantite_physique' => $lotDestination->quantite_physique + $quantiteSortie,
                'quantite_virtuelle' => $lotDestination->quantite_virtuelle + $quantiteSortie,
                'quantite_disponible' => $lotDestination->quantite_disponible + $quantiteSortie,
            ]);

            // Créer le mouvement d'entrée dans l'entrepôt de destination
            Mouvement::enregistrerEntreeTransfert(
                $articleId,
                $entrepotDestinationId,
                $quantiteSortie,
                $stockAvantDestination,
                $this->getAuthenticatedUserId(),
                $sortie->id
            );
        }
    }

    /**
     * Synchroniser la sortie avec une commande liée
     */
    private function synchroniserAvecCommande(Sortie $sortie, array $sortieArticles): void
    {
        $commande = Commande::findOrFail($sortie->commande_id);

        foreach ($sortieArticles as $sortieArticle) {
            $commandeArticle = $commande->articles()
                ->where('article_id', $sortieArticle->article_id)
                ->first();

            if ($commandeArticle) {
                // Vérifier que la quantité sortie ne dépasse pas la quantité commandée
                $quantiteDejaRecu = $commandeArticle->quantite_recu ?? 0;
                $nouvelleQuantiteRecu = $quantiteDejaRecu + $sortieArticle->quantite_sortie;

                if ($nouvelleQuantiteRecu > $commandeArticle->quantite_commandee) {
                    throw new \Exception("La quantité de sortie pour l'article {$sortieArticle->article->nom} dépasse la quantité commandée");
                }

                // Mettre à jour la quantité reçue dans commande_articles
                $commandeArticle->update([
                    'quantite_recu' => $nouvelleQuantiteRecu,
                ]);

                // Mettre à jour le statut de livraison de l'article
                if (method_exists($commandeArticle, 'updateLivraisonStatus')) {
                    $commandeArticle->updateLivraisonStatus();
                }
            } else {
                throw new \Exception("L'article {$sortieArticle->article->nom} ne fait pas partie de cette commande");
            }
        }

        // Mettre à jour le statut de la commande
        if (method_exists($commande, 'isCompletelyDelivered') && method_exists($commande, 'isPartiallyDelivered')) {
            if ($commande->isCompletelyDelivered()) {
                $statutCommande = 'LIVREE';
            } elseif ($commande->isPartiallyDelivered()) {
                $statutCommande = 'LIVREE_PARTIELLE';
            } else {
                $statutCommande = $commande->statut;
            }

            $commande->update(['statut' => $statutCommande]);
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateSortie(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $sortie = Sortie::findOrFail($id);

                if ($sortie->etat === 'VALIDEE') {
                    throw new \Exception('Impossible de modifier une sortie validée');
                }

                $articles = $data['articles'] ?? null;
                unset($data['articles']);

                $sortie->update($data);

                $sortieArticles = [];
                if ($articles !== null) {
                    // Supprimer les anciens articles
                    $sortie->articles()->delete();

                    // Créer les nouveaux articles
                    foreach ($articles as $articleData) {
                        $sortieArticle = SortieArticle::create([
                            'sortie_id' => $sortie->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_sortie' => $articleData['quantite_sortie'],
                            'prix_unitaire' => $articleData['prix_unitaire'] ?? 0,
                            'observations' => $articleData['observations'] ?? null,
                        ]);

                        $sortieArticles[] = $sortieArticle;

                        // Gestion des lots et mouvements seulement si la sortie est validée
                        if (($data['etat'] ?? $sortie->etat) === 'VALIDEE') {
                            $this->gererLotEtMouvementSortie($sortie, $sortieArticle);
                        }
                    }

                    // Synchroniser avec la commande liée si présente
                    if ($sortie->commande_id && !empty($sortieArticles)) {
                        $this->synchroniserAvecCommande($sortie, $sortieArticles);
                    }

                    // Recalculer le montant total
                    $montantTotal = 0;
                    foreach ($sortieArticles as $sortieArticle) {
                        $montantTotal += $sortieArticle->prix_total;
                    }
                    $sortie->update(['montant_total' => $montantTotal]);
                }

                return $sortie->load($this->relations);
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
    public function getSortiesByType(string $type): Collection
    {
        try {
            return Sortie::with($this->relations)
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
    public function getSortiesByStatut(string $statut): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->byStatut($statut)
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
    public function getSortiesByEtat(string $etat): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->byEtat($etat)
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
    public function getSortiesByEntrepotOrigine(int $entrepotId): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->byEntrepotOrigine($entrepotId)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $tiersId
     * @return Collection
     */
    public function getSortiesByTiersDestination(int $tiersId): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->byTiersDestination($tiersId)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getValidatedSorties(): Collection
    {
        try {
            return Sortie::with($this->relations)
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
    public function getBrouillonSorties(): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->brouillons()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getImmediatSorties(): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->immediat()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getProgrammeSorties(): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->programme()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les sorties selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterSorties(array $filters = []): Collection
    {
        try {
            $query = Sortie::with($this->relations);

            if (isset($filters['type_sortie']) && !empty($filters['type_sortie'])) {
                $query->byType($filters['type_sortie']);
            }

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            if (isset($filters['etat']) && !empty($filters['etat'])) {
                $query->byEtat($filters['etat']);
            }

            if (isset($filters['id_entrepot_origine']) && !empty($filters['id_entrepot_origine'])) {
                $query->byEntrepotOrigine($filters['id_entrepot_origine']);
            }

            if (isset($filters['id_tiers_destination']) && !empty($filters['id_tiers_destination'])) {
                $query->byTiersDestination($filters['id_tiers_destination']);
            }

            if (isset($filters['date_debut']) && !empty($filters['date_debut'])) {
                $query->where('date_sortie', '>=', $filters['date_debut']);
            }

            if (isset($filters['date_fin']) && !empty($filters['date_fin'])) {
                $query->where('date_sortie', '<=', $filters['date_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('code_sortie', 'LIKE', "%{$search}%")
                      ->orWhere('observations', 'LIKE', "%{$search}%");
                });
            }

            return $query->orderBy('date_sortie', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Valider une sortie et traiter les lots/mouvements
     * @param int $id
     * @return mixed
     */
    public function validateSortie(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $sortie = Sortie::findOrFail($id);

                // Vérifications préliminaires
                if ($sortie->etat === 'VALIDEE') {
                    throw new \Exception('Cette sortie est déjà validée');
                }

                if ($sortie->etat !== 'BROUILLON') {
                    throw new \Exception('Seules les sorties en brouillon peuvent être validées');
                }

                if ($sortie->articles()->count() === 0) {
                    throw new \Exception('Impossible de valider une sortie sans articles');
                }

                // Vérifier le stock disponible pour tous les articles
                foreach ($sortie->articles as $sortieArticle) {
                    if (!$sortieArticle->checkStockDisponible()) {
                        $stockDispo = $sortieArticle->getStockDisponible();
                        throw new \Exception("Stock insuffisant pour l'article. Disponible: {$stockDispo}, Demandé: {$sortieArticle->quantite_sortie}");
                    }
                }

                // Mettre à jour le statut de la sortie
                $sortie->update([
                    'etat' => 'VALIDEE',
                    'validated_by' => $this->getAuthenticatedUserId(),
                    'validated_at' => now(),
                ]);

                // Traiter chaque article pour les lots et mouvements
                foreach ($sortie->articles as $sortieArticle) {
                    $this->gererLotEtMouvementSortie($sortie, $sortieArticle);
                }

                // Synchroniser avec la commande liée si présente
                if ($sortie->commande_id) {
                    $this->synchroniserAvecCommande($sortie, $sortie->articles->toArray());
                }

                return $sortie->load($this->relations);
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
    public function cancelSortie(int $id): mixed
    {
        try {
            $sortie = Sortie::findOrFail($id);

            if ($sortie->etat === 'VALIDEE') {
                throw new \Exception('Impossible d\'annuler une sortie validée');
            }

            $sortie->delete();

            return ['message' => 'Sortie annulée avec succès'];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Vérifier si le stock est disponible pour une sortie
     * @param int $sortieId
     * @return bool
     */
    public function checkStockDisponible(int $sortieId): bool
    {
        try {
            $sortie = Sortie::findOrFail($sortieId);
            
            foreach ($sortie->articles as $sortieArticle) {
                if (!$sortieArticle->checkStockDisponible()) {
                    return false;
                }
            }
            
            return true;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            return false;
        }
    }

    /**
     * @param int $expressionBesoinId
     * @return Collection
     */
    public function getSortiesByExpressionBesoin(int $expressionBesoinId): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->where('id_expression_besoin', $expressionBesoinId)
                ->orderBy('date_sortie', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $chantierId
     * @return Collection
     */
    public function getSortiesByChantier(int $chantierId): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->where('id_chantier_destination', $chantierId)
                ->orderBy('date_sortie', 'desc')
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
    public function getSortiesByEntrepotDestination(int $entrepotId): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->where('id_entrepot_destination', $entrepotId)
                ->orderBy('date_sortie', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $commandeId
     * @return Collection
     */
    public function getSortiesByCommande(int $commandeId): Collection
    {
        try {
            return Sortie::with($this->relations)
                ->where('commande_id', $commandeId)
                ->orderBy('date_sortie', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}