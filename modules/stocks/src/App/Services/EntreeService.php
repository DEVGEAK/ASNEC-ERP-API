<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Stocks\App\Interfaces\EntreeInterface;
use Asnec\Stocks\App\Models\Entree;
use Asnec\Stocks\App\Models\EntreeArticle;
use Asnec\Stocks\App\Models\LotArticle;
use Asnec\Stocks\App\Models\Mouvement;
use Asnec\Stocks\App\Models\Commande;
use Asnec\Stocks\App\Models\CommandeArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EntreeService implements EntreeInterface
{
    use AuthUserTrait;

    public $relations = ['entrepot', 'fournisseur', 'commande', 'articles.article', 'created_by'];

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
                    $this->createEntreeArticles($entree, $articles);
                }

                // Si une commande est liée, synchroniser les quantités reçues
                if (isset($data['commande_id']) && $data['commande_id']) {
                    $this->synchronizeWithCommande($entree, $data['commande_id']);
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
                    'validated_by' => $this->getAuthenticatedUserId(),
                    'validated_at' => now(),
                ]);

                // Traiter la validation des articles et mise à jour des lots
                $this->processValidationArticle($entree);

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
        // Pour l'instant, on met le montant total à 0 car la nouvelle structure
        // n'a pas de prix dans entree_articles
        $entree->update(['montant_total' => 0]);
    }

    /**
     * Créer les articles d'entrée
     */
    private function createEntreeArticles(Entree $entree, array $articles): void
    {
        foreach ($articles as $articleData) {
            EntreeArticle::create([
                'entree_id' => $entree->id,
                'article_id' => $articleData['article_id'],
                'quantite_recu' => $articleData['quantite_recu'],
                'quantite_restant' => 0, // Sera calculé lors de la synchronisation avec la commande
            ]);
        }
    }

    /**
     * Synchroniser avec la commande liée
     */
    private function synchronizeWithCommande(Entree $entree, int $commandeId): void
    {
        $commande = Commande::findOrFail($commandeId);
        
        foreach ($entree->articles as $entreeArticle) {
            // Trouver l'article correspondant dans la commande
            $commandeArticle = $commande->articles()
                ->where('article_id', $entreeArticle->article_id)
                ->first();
                
            if ($commandeArticle) {
                // 1. Mettre à jour la quantité reçue dans la commande
                $nouvelleQuantiteRecu = $commandeArticle->quantite_recu + $entreeArticle->quantite_recu;
                
                $commandeArticle->update([
                    'quantite_recu' => $nouvelleQuantiteRecu,
                ]);
                
                // 2. Calculer et mettre à jour la quantité restante dans l'entrée
                $quantiteRestant = $commandeArticle->quantite_commandee - $entreeArticle->quantite_recu;
                
                $entreeArticle->update([
                    'quantite_restant' => max(0, $quantiteRestant) // Ne peut pas être négatif
                ]);
                
                $commandeArticle->updateLivraisonStatus();
            }
        }
        
        // Mettre à jour le statut global de la commande
        $this->updateCommandeStatus($commande);
    }
    
    /**
     * Mettre à jour le statut de la commande selon les livraisons
     */
    private function updateCommandeStatus(Commande $commande): void
    {
        if ($commande->isCompletelyDelivered()) {
            $statutCommande = 'LIVREE';
        } elseif ($commande->isPartiallyDelivered()) {
            $statutCommande = 'LIVREE_PARTIELLE';
        } else {
            $statutCommande = $commande->statut;
        }
        
        $commande->update(['statut' => $statutCommande]);
    }

    /**
     * Traiter la validation d'un article d'entrée et gestion des lots
     */
    private function processValidationArticle(Entree $entree): void 
    {
        Log::info("Début processValidationArticle pour entrée ID: " . $entree->id);
        Log::info("Nombre d'articles dans l'entrée: " . $entree->articles()->count());
        
        foreach ($entree->articles as $entreeArticle) {
            Log::info("Traitement article ID: " . $entreeArticle->article_id . " - Quantité: " . $entreeArticle->quantite_recu);
            $articleId = $entreeArticle->article_id;
            $entrepotId = $entree->entrepot_id;

            // 1. Recherche ou création du lot (UN SEUL LOT PAR ARTICLE ET ENTREPÔT)
            Log::info("Recherche/création lot pour article $articleId dans entrepôt $entrepotId");
            $lot = $this->findOrCreateLot($articleId, $entrepotId);
            Log::info("Lot trouvé/créé ID: " . $lot->id);

            // 2. Calcul du stock avant (pour le mouvement)
            $stockAvant = $lot->quantite_physique;

            // 3. Récupérer le prix d'achat de la commande liée (si disponible)
            $prixAchat = 0;
            if ($entree->commande_id) {
                $commandeArticle = CommandeArticle::where('commande_id', $entree->commande_id)
                    ->where('article_id', $articleId)
                    ->first();
                if ($commandeArticle && $commandeArticle->prix_unitaire) {
                    $prixAchat = $commandeArticle->prix_unitaire;
                }
            }

            // 4. Ajout du stock au lot avec mise à jour des prix
            Log::info("Ajout stock au lot - Stock avant: $stockAvant, Prix achat: $prixAchat");
            $this->ajouterStockAuLot($lot, $entreeArticle, $prixAchat);

            // 5. Calcul du stock après (pour le mouvement)
            $lot->refresh(); // Recharger le lot depuis la base
            $stockApres = $lot->quantite_physique;
            Log::info("Stock après ajout: $stockApres");

            // 6. Création du mouvement de stock
            Log::info("Création mouvement de stock");
            $this->creerMouvementStock(
                $articleId,
                $entrepotId,
                $entreeArticle->quantite_recu,
                $stockAvant,
                $stockApres,
                $entree->id
            );
            Log::info("Mouvement créé avec succès");
        }
    }
    
    /**
     * Trouver ou créer un lot d'article (UN SEUL LOT PAR ARTICLE ET ENTREPÔT)
     */
    private function findOrCreateLot(int $articleId, int $entrepotId): LotArticle
    {
        // Chercher le lot existant pour cet article dans cet entrepôt
        $lot = LotArticle::where('article_id', $articleId)
            ->where('entrepot_id', $entrepotId)
            ->first();
            
        // Si aucun lot n'existe, en créer un nouveau
        if (!$lot) {
            $lot = LotArticle::create([
                'article_id' => $articleId,
                'entrepot_id' => $entrepotId,
                'numero_lot' => 'LOT-' . date('Y') . '-' . $articleId . '-' . $entrepotId,
                'quantite_physique' => 0,
                'quantite_virtuelle' => 0,
                'quantite_disponible' => 0,
                'quantite_reservee' => 0,
                'date_peremption' => null,
                'date_fabrication' => null,
                'prix_achat' => 0,
                'prix_vente' => 0,
            ]);
        }
        
        return $lot;
    }
    
    /**
     * Ajouter du stock au lot et mettre à jour les prix
     */
    private function ajouterStockAuLot(LotArticle $lot, EntreeArticle $entreeArticle, float $prixAchat = 0): void
    {
        $nouvelleQuantitePhysique = $lot->quantite_physique + $entreeArticle->quantite_recu;
        $nouvelleQuantiteVirtuelle = $lot->quantite_virtuelle + $entreeArticle->quantite_recu;
        $nouvelleQuantiteDisponible = $lot->quantite_disponible + $entreeArticle->quantite_recu;
        
        // Calcul du prix d'achat moyen pondéré si un nouveau prix est fourni
        $nouveauPrixAchat = $lot->prix_achat; // Garder l'ancien prix par défaut
        
        if ($prixAchat > 0 && $lot->quantite_physique > 0) {
            // Prix moyen pondéré = (ancien_stock × ancien_prix + nouveau_stock × nouveau_prix) / stock_total
            $nouveauPrixAchat = (($lot->quantite_physique * $lot->prix_achat) + ($entreeArticle->quantite_recu * $prixAchat)) / $nouvelleQuantitePhysique;
        } elseif ($prixAchat > 0) {
            // Si c'est le premier stock, utiliser directement le nouveau prix
            $nouveauPrixAchat = $prixAchat;
        }
        
        $lot->update([
            'quantite_physique' => $nouvelleQuantitePhysique,
            'quantite_virtuelle' => $nouvelleQuantiteVirtuelle,
            'quantite_disponible' => $nouvelleQuantiteDisponible,
            'prix_achat' => $nouveauPrixAchat,
            // Mettre à jour les dates seulement si elles sont fournies
            'date_peremption' => $entreeArticle->date_peremption ?? $lot->date_peremption,
            'date_fabrication' => $entreeArticle->date_fabrication ?? $lot->date_fabrication,
        ]);
    }
    
    /**
     * Créer un mouvement de stock
     */
    private function creerMouvementStock(
        int $articleId,
        int $entrepotId,
        float $quantite,
        float $stockAvant,
        float $stockApres,
        int $entreeId
    ): void {
        Mouvement::enregistrerEntree(
            $articleId,
            $entrepotId,
            $quantite,
            $stockAvant,
            $this->getAuthenticatedUserId(),
            $entreeId
        );
    }

    /**
     * @param int $commandeId
     * @return Collection
     */
    public function getEntreesByCommande(int $commandeId): Collection
    {
        try {
            return Entree::with($this->relations)
                ->where('commande_id', $commandeId)
                ->orderBy('date_entree', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
