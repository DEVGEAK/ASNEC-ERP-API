<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Models\Facture as VenteFacture;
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

    public $relations = [
        'expressionBesoin',
        'created_by',
        'updated_by',
        'validation_by',
        'visa_by',
        'rejet_by',
        'annulation_by',
        'traite_by',
        'archive_by',
        'fournisseur',
        'tiers',
        'facture',
        'articles',
        'articles.article'
    ];

    public $relations2 = [
        'expressionBesoin',
        'expressionBesoin.articles',
        'expressionBesoin.articles.prestation',
        'fournisseur',
        'tiers',
        'facture',
        'articles',
        'articles.article',
        'created_by',
        'updated_by',
        'validation_by',
        'visa_by',
        'rejet_by',
        'annulation_by',
        'traite_by',
        'archive_by'
    ];

    /**
     * Récupérer toutes les commandes
     * @return mixed
     */
    public function getAllCommandes(): mixed
    {
        return Commande::with($this->relations)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Récupérer une commande par ID
     * @param int $id
     * @return mixed
     */
    public function getCommandeById(int $id): mixed
    {
        return Commande::with($this->relations2)->findOrFail($id);
    }

    public function getOne($id){
        $commande = Commande::with($this->relations2)->findOrFail($id);
        return $commande;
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

                // 2. Récupérer et valider l'expression de besoin si elle existe
                $expressionBesoin = null;
                $expressionBesoinArticles = collect();
                
                if (isset($data['expression_besoin_id']) && $data['expression_besoin_id']) {
                    $expressionBesoin = ExpressionBesoin::findOrFail($data['expression_besoin_id']);
                    $expressionBesoinArticles = $expressionBesoin->articles()->get()->keyBy('article_id');
                }

                // 3. Créer la commande avec tous les champs explicites
                $commande = Commande::create([
                    'expression_besoin_id' => $data['expression_besoin_id'] ?? null,
                    'fournisseur_id' => $data['fournisseur_id'] ?? null,
                    'tiers_id' => $data['tiers_id'] ?? null,
                    'facture_id' => $data['facture_id'] ?? null,
                    'date_commande' => $data['date_commande'],
                    'priorite' => $data['priorite'] ?? 'NORMALE',
                    // 'module' est défini par défaut à 'stock' dans la migration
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

                    // Vérifier que l'article existe dans l'expression de besoin (seulement si expression de besoin liée)
                    if ($expressionBesoin && !$expressionBesoinArticles->has($articleId)) {
                        throw new \Exception("L'article ID {$articleId} n'existe pas dans l'expression de besoin associée");
                    }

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

                    // L'impact sur l'expression de besoin se fera uniquement lors de la confirmation

                    // Calculer le montant pour cet article
                    $montantTotalCalcule += ($quantiteCommandee * $prixUnitaire);
                }

                // 5. Mettre à jour le montant total de la commande
                $commande->update([
                    'montant_total' => $montantTotalCalcule
                ]);

                // Si la commande est liée à une expression de besoin, mettre à jour les quantités approuvées
                if ($commande->expression_besoin_id) {
                    $this->updateExpressionBesoinFromCommande($commande);
                }

                return $commande;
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
                    
                    if ($commande->expressionBesoin) {
                        $this->validateAndCreateCommandeArticles($commande, $articles, $commande->expressionBesoin);
                    } else {
                        $this->createCommandeArticlesWithoutExpressionBesoin($commande, $articles);
                    }
                    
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
     * Récupérer les commandes avec pagination et filtres avancés
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getCommandesWithFilters(array $filters = [], int $perPage = 20): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        try {
            $query = Commande::with($this->relations);

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                if (is_array($filters['statut'])) {
                    $query->whereIn('statut', $filters['statut']);
                } else {
                    $query->where('statut', $filters['statut']);
                }
            }

            if (isset($filters['etat']) && !empty($filters['etat'])) {
                if (is_array($filters['etat'])) {
                    $query->whereIn('etat', $filters['etat']);
                } else {
                    $query->where('etat', $filters['etat']);
                }
            }

            if (isset($filters['statut_livraison']) && !empty($filters['statut_livraison'])) {
                if (is_array($filters['statut_livraison'])) {
                    $query->whereIn('statut_livraison', $filters['statut_livraison']);
                } else {
                    $query->where('statut_livraison', $filters['statut_livraison']);
                }
            }

            if (isset($filters['statut_archive']) && !empty($filters['statut_archive'])) {
                if (is_array($filters['statut_archive'])) {
                    $query->whereIn('statut_archive', $filters['statut_archive']);
                } else {
                    $query->where('statut_archive', $filters['statut_archive']);
                }
            }

            if (isset($filters['priorite']) && !empty($filters['priorite'])) {
                if (is_array($filters['priorite'])) {
                    $query->whereIn('priorite', $filters['priorite']);
                } else {
                    $query->where('priorite', $filters['priorite']);
                }
            }

            if (isset($filters['module']) && !empty($filters['module'])) {
                if (is_array($filters['module'])) {
                    $query->whereIn('module', $filters['module']);
                } else {
                    $query->where('module', $filters['module']);
                }
            }

            if (isset($filters['fournisseur_id']) && !empty($filters['fournisseur_id'])) {
                $query->byFournisseur($filters['fournisseur_id']);
            }

            if (isset($filters['expression_besoin_id']) && !empty($filters['expression_besoin_id'])) {
                $query->byExpressionBesoin($filters['expression_besoin_id']);
            }

            if (isset($filters['date_commande_debut']) && !empty($filters['date_commande_debut'])) {
                $query->whereDate('date_commande', '>=', $filters['date_commande_debut']);
            }

            if (isset($filters['date_commande_fin']) && !empty($filters['date_commande_fin'])) {
                $query->whereDate('date_commande', '<=', $filters['date_commande_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('ref_commande', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            $sortBy = $filters['sort_by'] ?? 'date_commande';
            $sortOrder = $filters['sort_order'] ?? 'desc';

            return $query->orderBy($sortBy, $sortOrder)->paginate($perPage);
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

                // Impacter l'expression de besoin si elle existe
                if ($commande->expression_besoin_id) {
                    $this->updateExpressionBesoinFromCommande($commande);
                }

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
     * Créer les articles de commande sans expression de besoin
     */
    private function createCommandeArticlesWithoutExpressionBesoin(Commande $commande, array $articles): void
    {
        foreach ($articles as $articleData) {
            CommandeArticle::create([
                'commande_id' => $commande->id,
                'article_id' => $articleData['article_id'],
                'quantite_commandee' => $articleData['quantite_commandee'],
                'quantite_recu' => 0,
                'prix_unitaire' => $articleData['prix_unitaire'] ?? 0,
                'unite_mesure' => $articleData['unite_mesure'],
                'livraison_partielle' => false,
            ]);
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
            'etat' => 'TRAITE',
            'updated_by' => $this->getAuthenticatedUserId(),
        ]);
    }

    /**
     * Met à jour l'expression de besoin lors de la confirmation d'une commande
     */
    private function updateExpressionBesoinFromCommande(Commande $commande): void
    {
        $expressionBesoin = ExpressionBesoin::findOrFail($commande->expression_besoin_id);
        $expressionBesoinArticles = $expressionBesoin->articles()->get()->keyBy('article_id');

        foreach ($commande->articles as $commandeArticle) {
            $articleId = $commandeArticle->article_id;
            $quantiteCommandee = $commandeArticle->quantite_commandee;

            // Vérifier que l'article existe dans l'expression de besoin
            if ($expressionBesoinArticles->has($articleId)) {
                $expressionBesoinArticle = $expressionBesoinArticles->get($articleId);

                // Mettre à jour l'expression de besoin avec la quantité approuvée
                $expressionBesoinArticle->update([
                    'quantite_approuvee' => $quantiteCommandee,
                    'etatt' => 'TRAITE',
                ]);
            }
        }

        // Mettre à jour le statut global de l'expression de besoin
        $expressionBesoin->update([
            'etat' => 'TRAITE',
            'updated_by' => $this->getAuthenticatedUserId(),
        ]);
    }

    // ================= NOUVELLES MÉTHODES D'ACTIONS =================

    /**
     * Valider une commande
     * @param int $id
     * @param string|null $textValidation
     * @return mixed
     */
    public function validerCommande(int $id, string $textValidation = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $textValidation) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeValidated()) {
                    throw new \Exception('Cette commande ne peut pas être validée');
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

                $commande->update($updateData);

                if ($commande->facture_id) {
                    $facture = VenteFacture::find($commande->facture_id);
                    if ($facture) {
                        $facture->update([
                            'status' => 'devis_valide',
                            'updated_by' => $this->getAuthenticatedUserId(),
                        ]);
                    }
                }

                return $commande->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Viser une commande
     * @param int $id
     * @param string|null $textVisa
     * @return mixed
     */
    public function viserCommande(int $id, string $textVisa = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $textVisa) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeVised()) {
                    throw new \Exception('Cette commande ne peut pas être visée');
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

                $commande->update($updateData);

                return $commande->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Rejeter une commande
     * @param int $id
     * @param array $data
     * @return mixed
     */
    public function rejeterCommande(int $id, array $data): mixed
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeRejected()) {
                    throw new \Exception('Cette commande ne peut pas être rejetée');
                }

                $commande->update([
                    'statut' => 'REJETEE',
                    'motif_rejet' => $data['motif_rejet'] ?? '',
                    'rejet_by' => $this->getAuthenticatedUserId(),
                    'date_rejet' => now(),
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
     * Traiter une commande
     * @param int $id
     * @return mixed
     */
    public function traiterCommande(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $commande = Commande::findOrFail($id);

                if ($commande->statut !== 'VALIDEE') {
                    throw new \Exception('Seules les commandes validées peuvent être traitées');
                }

                $commande->update([
                    'etat' => 'TRAITE',
                    'traite_by' => $this->getAuthenticatedUserId(),
                    'date_traite' => now(),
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
     * Annuler une commande (nouvelle méthode adaptée)
     * @param int $id
     * @param string|null $textAnnulation
     * @return mixed
     */
    public function annulerCommande(int $id, string $textAnnulation = null): mixed
    {
        try {
            return DB::transaction(function () use ($id, $textAnnulation) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeCancelled()) {
                    throw new \Exception('Cette commande ne peut pas être annulée');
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

                $commande->update($updateData);

                return $commande->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Archiver une commande
     * @param int $id
     * @return mixed
     */
    public function archiverCommande(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $commande = Commande::findOrFail($id);

                if (!$commande->canBeArchived()) {
                    throw new \Exception('Cette commande ne peut pas être archivée');
                }

                $commande->update([
                    'statut_archive' => 'ARCHIVEE',
                    'archive_by' => $this->getAuthenticatedUserId(),
                    'date_archive' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $commande->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    // ================= FILTRES SPÉCIFIQUES =================

    /**
     * Filtrer par statut
     * @param string $statut
     * @return mixed
     */
    public function filterByStatut(string $statut): mixed
    {
        try {
            return Commande::with($this->relations)
                ->byStatut($statut)
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer par état
     * @param string $etat
     * @return mixed
     */
    public function filterByEtat(string $etat): mixed
    {
        try {
            return Commande::with($this->relations)
                ->byEtat($etat)
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer par statut d'archivage
     * @param string $statutArchivage
     * @return mixed
     */
    public function filterByStatutArchivage(string $statutArchivage): mixed
    {
        try {
            $scope = $statutArchivage === 'ARCHIVEE' ? 'archiveesStatut' : 'nonArchivees';
            return Commande::with($this->relations)
                ->{$scope}()
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer par priorité
     * @param string $priorite
     * @return mixed
     */
    public function filterByPriorite(string $priorite): mixed
    {
        try {
            return Commande::with($this->relations)
                ->byPriorite($priorite)
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer par module
     * @param string $module
     * @return mixed
     */
    public function filterByModule(string $module): mixed
    {
        try {
            return Commande::with($this->relations)
                ->byModule($module)
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
