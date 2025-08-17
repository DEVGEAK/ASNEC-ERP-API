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

                // Créer les articles d'entrée et gérer les lots
                $entreeArticles = [];
                if (!empty($articles)) {
                    foreach ($articles as $articleData) {
                        $entreeArticle = EntreeArticle::create([
                            'entree_id' => $entree->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_recu' => $articleData['quantite_recu'],
                            'quantite_restant' => 0,
                            'prix_achat' => $articleData['prix_achat'] ?? 0,
                            'prix_vente' => $articleData['prix_vente'] ?? 0,
                            'date_peremption' => $articleData['date_peremption'] ?? null,
                            'date_fabrication' => $articleData['date_fabrication'] ?? null,
                        ]);

                        $entreeArticles[] = $entreeArticle;

                        // Gestion des lots et mouvements seulement si l'entrée est validée
                        if (($data['statut'] ?? 'BROUILLON') === 'VALIDEE') {
                            $this->gererLotEtMouvement($entree, $entreeArticle, $articleData);
                        }
                    }
                }

                // Synchroniser avec la commande liée si présente
                if (isset($data['commande_id']) && $data['commande_id'] && !empty($entreeArticles)) {
                    $commande = Commande::findOrFail($data['commande_id']);

                    foreach ($entreeArticles as $entreeArticle) {
                        $commandeArticle = $commande->articles()
                            ->where('article_id', $entreeArticle->article_id)
                            ->first();

                        if ($commandeArticle) {
                            $nouvelleQuantiteRecu = $commandeArticle->quantite_recu + $entreeArticle->quantite_recu;

                            $commandeArticle->update([
                                'quantite_recu' => $nouvelleQuantiteRecu,
                            ]);

                            $quantiteRestant = $commandeArticle->quantite_commandee - $entreeArticle->quantite_recu;

                            $entreeArticle->update([
                                'quantite_restant' => max(0, $quantiteRestant)
                            ]);

                            $commandeArticle->updateLivraisonStatus();
                        }
                    }

                    // Mettre à jour le statut de la commande
                    if ($commande->isCompletelyDelivered()) {
                        $statutCommande = 'LIVREE';
                    } elseif ($commande->isPartiallyDelivered()) {
                        $statutCommande = 'LIVREE_PARTIELLE';
                    } else {
                        $statutCommande = $commande->statut;
                    }

                    $commande->update(['statut' => $statutCommande]);
                }

                // Calculer les totaux
                $entree->update(['montant_total' => 0]);

                return $entree->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Gérer les lots et mouvements pour un article d'entrée
     */
    private function gererLotEtMouvement(Entree $entree, EntreeArticle $entreeArticle, array $articleData): void
    {
        $articleId = $entreeArticle->article_id;
        $entrepotId = $entree->entrepot_id;
        $quantiteRecu = $entreeArticle->quantite_recu;

        // 1. Recherche ou création du lot (UN SEUL LOT PAR ARTICLE ET ENTREPÔT)
        $lot = LotArticle::findOrCreateLot($articleId, $entrepotId);

        // 2. Calculer le stock avant pour le mouvement
        $stockAvant = $lot->quantite_physique;

        // 3. Récupérer les prix d'achat et de vente
        $prixAchat = $entreeArticle->prix_achat ?? 0;
        $prixVente = $entreeArticle->prix_vente ?? 0;
        
        // Si pas de prix dans entree_article, essayer de récupérer depuis la commande
        if ($prixAchat == 0 && $entree->commande_id) {
            $commandeArticle = CommandeArticle::where('commande_id', $entree->commande_id)
                ->where('article_id', $articleId)
                ->first();
            if ($commandeArticle && $commandeArticle->prix_unitaire) {
                $prixAchat = $commandeArticle->prix_unitaire;
            }
        }

        // 4. Ajouter du stock au lot avec calcul du prix moyen pondéré
        $nouvelleQuantitePhysique = $lot->quantite_physique + $quantiteRecu;
        $nouvelleQuantiteVirtuelle = $lot->quantite_virtuelle + $quantiteRecu;
        $nouvelleQuantiteDisponible = $lot->quantite_disponible + $quantiteRecu;

        // Calcul du prix d'achat moyen pondéré si un nouveau prix est fourni
        $nouveauPrixAchat = $lot->prix_achat;

        if ($prixAchat > 0 && $lot->quantite_physique > 0) {
            $nouveauPrixAchat = (($lot->quantite_physique * $lot->prix_achat) + ($quantiteRecu * $prixAchat)) / $nouvelleQuantitePhysique;
        } elseif ($prixAchat > 0) {
            $nouveauPrixAchat = $prixAchat;
        }

        // Calcul du prix de vente (dernière valeur ou moyenne pondérée)
        $nouveauPrixVente = $lot->prix_vente;
        
        if ($prixVente > 0 && $lot->quantite_physique > 0) {
            // Option 1: Prix de vente moyen pondéré (comme prix d'achat)
            $nouveauPrixVente = (($lot->quantite_physique * $lot->prix_vente) + ($quantiteRecu * $prixVente)) / $nouvelleQuantitePhysique;
        } elseif ($prixVente > 0) {
            // Option 2: Utiliser le nouveau prix de vente (écrase l'ancien)
            $nouveauPrixVente = $prixVente;
        }

        $lot->update([
            'quantite_physique' => $nouvelleQuantitePhysique,
            'quantite_virtuelle' => $nouvelleQuantiteVirtuelle,
            'quantite_disponible' => $nouvelleQuantiteDisponible,
            'prix_achat' => $nouveauPrixAchat,
            'prix_vente' => $nouveauPrixVente,
            'date_peremption' => $entreeArticle->date_peremption ?? $lot->date_peremption,
            'date_fabrication' => $entreeArticle->date_fabrication ?? $lot->date_fabrication,
        ]);

        // 5. Créer le mouvement de stock
        Mouvement::enregistrerEntree(
            $articleId,
            $entrepotId,
            $quantiteRecu,
            $stockAvant,
            $this->getAuthenticatedUserId(),
            $entree->id
        );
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

                /*$entree->update(array_merge($data, [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]));*/

                $entreeArticles = [];
                if ($articles !== null) {
                    // Supprimer les anciens articles
                    $entree->articles()->delete();

                    // Créer les nouveaux articles
                    foreach ($articles as $articleData) {
                        $entreeArticle = EntreeArticle::create([
                            'entree_id' => $entree->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_recu' => $articleData['quantite_recu'],
                            'quantite_restant' => 0,
                            'prix_achat' => $articleData['prix_achat'] ?? 0,
                            'prix_vente' => $articleData['prix_vente'] ?? 0,
                            'date_peremption' => $articleData['date_peremption'] ?? null,
                            'date_fabrication' => $articleData['date_fabrication'] ?? null,
                        ]);

                        $entreeArticles[] = $entreeArticle;

                        // Gestion des lots et mouvements seulement si l'entrée est validée
                        if (($data['statut'] ?? $entree->statut) === 'VALIDEE') {
                            $this->gererLotEtMouvement($entree, $entreeArticle, $articleData);
                        }
                    }

                    // Synchroniser avec la commande liée si présente
                    if ($entree->commande_id && !empty($entreeArticles)) {
                        $commande = Commande::findOrFail($entree->commande_id);

                        foreach ($entreeArticles as $entreeArticle) {
                            $commandeArticle = $commande->articles()
                                ->where('article_id', $entreeArticle->article_id)
                                ->first();

                            if ($commandeArticle) {
                                $nouvelleQuantiteRecu = $commandeArticle->quantite_recu + $entreeArticle->quantite_recu;

                                $commandeArticle->update([
                                    'quantite_recu' => $nouvelleQuantiteRecu,
                                ]);

                                $quantiteRestant = $commandeArticle->quantite_commandee - $entreeArticle->quantite_recu;

                                $entreeArticle->update([
                                    'quantite_restant' => max(0, $quantiteRestant)
                                ]);

                                $commandeArticle->updateLivraisonStatus();
                            }
                        }

                        // Mettre à jour le statut de la commande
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

                // Calculer les totaux
                $entree->update(['montant_total' => 0]);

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
     * Valider une entrée et traiter les lots/mouvements
     * @param int $id
     * @return mixed
     */
    public function validateEntree(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $entree = Entree::findOrFail($id);

                // Vérifications préliminaires
                if ($entree->statut === 'VALIDEE') {
                    throw new \Exception('Cette entrée est déjà validée');
                }

                if ($entree->statut !== 'BROUILLON') {
                    throw new \Exception('Seules les entrées en brouillon peuvent être validées');
                }

                if ($entree->articles()->count() === 0) {
                    throw new \Exception('Impossible de valider une entrée sans articles');
                }

                // Mettre à jour le statut de l'entrée
                $entree->update([
                    'statut' => 'VALIDEE',
                    'validated_by' => $this->getAuthenticatedUserId(),
                    'validated_at' => now(),
                ]);

                // Traiter chaque article pour les lots et mouvements
                foreach ($entree->articles as $entreeArticle) {
                    // Récupérer les données de l'article depuis entree_articles
                    $articleData = [
                        'article_id' => $entreeArticle->article_id,
                        'quantite_recu' => $entreeArticle->quantite_recu,
                        'prix_achat' => $entreeArticle->prix_achat,
                        'prix_vente' => $entreeArticle->prix_vente,
                        'date_peremption' => $entreeArticle->date_peremption,
                        'date_fabrication' => $entreeArticle->date_fabrication,
                    ];

                    $this->gererLotEtMouvement($entree, $entreeArticle, $articleData);
                }

                // Synchroniser avec la commande si liée
                if ($entree->commande_id) {
                    $commande = Commande::findOrFail($entree->commande_id);

                    foreach ($entree->articles as $entreeArticle) {
                        $commandeArticle = $commande->articles()
                            ->where('article_id', $entreeArticle->article_id)
                            ->first();

                        if ($commandeArticle) {
                            $nouvelleQuantiteRecu = $commandeArticle->quantite_recu + $entreeArticle->quantite_recu;

                            $commandeArticle->update([
                                'quantite_recu' => $nouvelleQuantiteRecu,
                            ]);

                            $quantiteRestant = $commandeArticle->quantite_commandee - $entreeArticle->quantite_recu;

                            $entreeArticle->update([
                                'quantite_restant' => max(0, $quantiteRestant)
                            ]);

                            $commandeArticle->updateLivraisonStatus();
                        }
                    }

                    // Mettre à jour le statut de la commande
                    if ($commande->isCompletelyDelivered()) {
                        $statutCommande = 'LIVREE';
                    } elseif ($commande->isPartiallyDelivered()) {
                        $statutCommande = 'LIVREE_PARTIELLE';
                    } else {
                        $statutCommande = $commande->statut;
                    }

                    $commande->update(['statut' => $statutCommande]);
                }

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
