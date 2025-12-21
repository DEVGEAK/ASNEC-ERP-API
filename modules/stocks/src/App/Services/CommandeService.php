<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Models\Facture as VenteFacture;
use Asnec\Comptabilite\App\Models\Facture as ComptabiliteFacture;
use Asnec\Comptabilite\App\Interfaces\Facture\IFacturePrestationService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureCalculService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Asnec\Comptabilite\App\NumeroFacture\Facades\NumeroFacture;
use Asnec\Stocks\App\Interfaces\CommandeInterface;
use Asnec\Stocks\App\Models\Commande;
use Asnec\Stocks\App\Models\CommandeArticle;
use Asnec\Stocks\App\Models\ExpressionBesoin;
use Asnec\Stocks\App\Models\ExpressionBesoinArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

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

                    // Log pour déboguer - vérifier que le prix_unitaire n'est pas multiplié
                    Log::info('[CommandeService] Création article commande', [
                        'article_id' => $articleId,
                        'quantite_commandee' => $quantiteCommandee,
                        'prix_unitaire_recu' => $prixUnitaire,
                        'montant_calcule' => $quantiteCommandee * $prixUnitaire,
                    ]);

                    // Vérifier que l'article existe dans l'expression de besoin (seulement si expression de besoin liée)
                    if ($expressionBesoin && !$expressionBesoinArticles->has($articleId)) {
                        throw new \Exception("L'article ID {$articleId} n'existe pas dans l'expression de besoin associée");
                    }

                    // Créer l'article de commande avec champs explicites
                    // IMPORTANT: prix_unitaire doit être le prix unitaire, PAS le montant total
                    $commandeArticle = CommandeArticle::create([
                        'commande_id' => $commande->id,
                        'article_id' => $articleId,
                        'quantite_commandee' => $quantiteCommandee,
                        'quantite_recu' => 0, // Initialement 0
                        'prix_unitaire' => $prixUnitaire, // Prix unitaire tel quel, sans multiplication
                        'unite_mesure' => $uniteMesure,
                        'livraison_partielle' => false, // Initialement false
                    ]);

                    // Log pour vérifier ce qui a été sauvegardé
                    Log::info('[CommandeService] Article commande créé', [
                        'commande_article_id' => $commandeArticle->id,
                        'prix_unitaire_sauvegarde' => $commandeArticle->prix_unitaire,
                        'quantite_commandee_sauvegarde' => $commandeArticle->quantite_commandee,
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
            // IMPORTANT: prix_unitaire doit être le prix unitaire tel quel, PAS le montant total (prix * quantité)
            // Le montant total est calculé séparément dans calculateMontantTotal()
            CommandeArticle::create([
                'commande_id' => $commande->id,
                'article_id' => $articleData['article_id'],
                'quantite_commandee' => $articleData['quantite_commandee'],
                'quantite_recu' => 0,
                'prix_unitaire' => $articleData['prix_unitaire'] ?? 0, // Prix unitaire tel quel, sans multiplication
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

            // IMPORTANT: prix_unitaire doit être le prix unitaire tel quel, PAS le montant total (prix * quantité)
            // Le montant total est calculé séparément dans calculateMontantTotal()
            CommandeArticle::create([
                'commande_id' => $commande->id,
                'article_id' => $articleId,
                'quantite_commandee' => $articleData['quantite_commandee'],
                'prix_unitaire' => $articleData['prix_unitaire'] ?? null, // Prix unitaire tel quel, sans multiplication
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
                $commande = Commande::with(['articles.article', 'fournisseur'])->findOrFail($id);

                if (!$commande->canBeValidated()) {
                    throw new \Exception('Cette commande ne peut pas être validée');
                }

                // Vérifier que la commande a un fournisseur
                if (!$commande->fournisseur_id) {
                    throw new \Exception('La commande doit avoir un fournisseur pour créer une facture');
                }

                // Initialiser updateData
                $updateData = [];

                // Toujours créer une nouvelle facture lors de la validation
                // La facture n'existe pas à la création de la commande, elle est créée uniquement lors de la validation
                Log::info('[CommandeService] Création de la facture pour la commande', [
                    'commande_id' => $commande->id,
                    'commande_ref' => $commande->ref_commande,
                ]);
                
                $facture = $this->creerFactureFournisseur($commande);
                $updateData['facture_id'] = $facture->id;
                
                Log::info('[CommandeService] Facture créée et liée à la commande', [
                    'facture_id' => $facture->id,
                    'commande_id' => $commande->id,
                    'facture_commande_id' => $facture->commande_id,
                ]);

                $updateData = array_merge($updateData, [
                    'statut' => 'VALIDEE',
                    'validation_by' => $this->getAuthenticatedUserId(),
                    'date_validation' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                if ($textValidation) {
                    $updateData['text_validation'] = $textValidation;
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
     * Créer une facture fournisseur validée à partir d'une commande
     * 
     * Suit le même pattern que FactureCreationService pour la cohérence
     * 
     * @param Commande $commande
     * @return ComptabiliteFacture
     */
    private function creerFactureFournisseur(Commande $commande): ComptabiliteFacture
    {
        // Pas de transaction ici car on est déjà dans une transaction dans validerCommande
        $type = 'facture';
        
        Log::info('[CommandeService] Début création facture depuis commande', [
            'commande_id' => $commande->id,
            'commande_ref' => $commande->ref_commande,
            'fournisseur_id' => $commande->fournisseur_id,
        ]);
        
        // Charger le fournisseur pour déterminer son type
        if (!$commande->relationLoaded('fournisseur')) {
            $commande->load('fournisseur');
        }

        $fournisseur = $commande->fournisseur;
        
        if (!$fournisseur) {
            throw new \Exception('Le fournisseur associé à la commande est introuvable');
        }

        Log::info('[CommandeService] Fournisseur chargé', [
            'fournisseur_id' => $fournisseur->id,
            'fournisseur_type' => $fournisseur->type,
        ]);

        // Générer un code unique si non fourni
        $code = $this->generateFactureCode($type);

        // Générer le numéro de facture automatiquement
        $numeroFacture = NumeroFacture::generateNumeroFacture();

        Log::info('[CommandeService] Code et numéro générés', [
            'code' => $code,
            'numero_facture' => $numeroFacture,
        ]);

        // Initialiser les statuts selon le type (comme dans FactureCreationService)
        $statuts = $this->initializeFactureStatuts($type, [
            'etat_validation_interne' => 'valide_par_hierarchie',
            'date_validation_interne' => now(),
            'validated_by' => $this->getAuthenticatedUserId(),
        ]);

        // Déterminer automatiquement le tag en fonction du type de tiers
        $tag = null;
        if ($fournisseur) {
            $tag = in_array($fournisseur->type, ['CLIENT', 'PROSPECT']) ? 'client' : 'fournisseur';
        }

        Log::info('[CommandeService] Tag déterminé', ['tag' => $tag]);

        // Créer le document (même structure que FactureCreationService)
        $facture = ComptabiliteFacture::create(array_merge([
            'tiers_id' => $commande->fournisseur_id,
            'commande_id' => $commande->id,
            'tag' => $tag,
            'type' => $type,
            'taux_applicable' => 'standard',
            'date_facture' => now()->format('Y-m-d'),
            'date_echeance' => null,
            'mode_reglement_id' => null,
            'condition_reglement_id' => null,
            'moyen_paiement_id' => null,
            'date_expedition' => null,
            'date_livraison' => null,
            'taux_assurance' => 0,
            'montant_reduction' => 0,
            'note_public' => 'Facture générée automatiquement lors de la validation de la commande ' . $commande->ref_commande,
            'note_privee' => null,
            'titre' => 'Facture - ' . $commande->ref_commande,
            'code' => $code,
            'numero_facture' => $numeroFacture,
            'numero_devis' => null,
            'montant_total' => 0,
            'montant_ht' => 0,
            'montant_tva' => 0,
            'montant_ttc' => 0,
            'montant_a_payer' => 0,
            'montant_paye' => 0,
            'montant_restant' => 0,
            'part_assureur' => 0,
            'part_client' => 0,
            'created_by' => $this->getAuthenticatedUserId()
        ], $statuts));

        Log::info('[CommandeService] Facture créée', [
            'facture_id' => $facture->id,
            'facture_code' => $facture->code,
            'numero_facture' => $facture->numero_facture,
        ]);

        // Récupérer les services nécessaires
        $prestationService = app(IFacturePrestationService::class);
        $calculService = app(IFactureCalculService::class);
        $historiqueService = app(IFactureHistoriqueService::class);

        // Vérifier que les articles sont chargés
        if (!$commande->relationLoaded('articles')) {
            $commande->load('articles');
        }

        Log::info('[CommandeService] Articles chargés', [
            'nombre_articles' => $commande->articles->count(),
        ]);

        // Vérifier qu'il y a au moins un article
        if ($commande->articles->isEmpty()) {
            throw new \Exception('La commande doit contenir au moins un article pour créer une facture');
        }

        // Ajouter les prestations si fournies (parcourir les articles de la commande)
        $prestationsAjoutees = 0;
        $articlesSansPrestation = [];
        
        foreach ($commande->articles as $commandeArticle) {
            // Charger l'article avec sa prestation si pas déjà chargé
            if (!$commandeArticle->relationLoaded('article')) {
                $commandeArticle->load('article');
            }

            $article = $commandeArticle->article;
            
            if (!$article) {
                Log::warning("[CommandeService] Article introuvable pour commande_article ID: {$commandeArticle->id}");
                continue;
            }

            // Vérifier que l'article a une prestation
            if (!$article->prestation_id) {
                $articlesSansPrestation[] = [
                    'article_id' => $article->id,
                    'article_designation' => $article->designation ?? 'N/A',
                ];
                Log::warning("[CommandeService] L'article ID {$article->id} ({$article->designation}) n'a pas de prestation associée");
                continue;
            }

            // Calculer le montant de la prestation (prix unitaire * quantité)
            $montantPrestation = ($commandeArticle->prix_unitaire ?? 0) * ($commandeArticle->quantite_commandee ?? 0);

            Log::info('[CommandeService] Ajout prestation', [
                'prestation_id' => $article->prestation_id,
                'quantity' => $commandeArticle->quantite_commandee,
                'montant_prestation' => $montantPrestation,
            ]);

            try {
                // Ajouter la prestation à la facture
                $prestationService->addPrestation($facture->id, [
                    'prestation_id' => $article->prestation_id,
                    'quantity' => (int) $commandeArticle->quantite_commandee,
                    'montant_prestation' => $montantPrestation,
                ]);
                
                $prestationsAjoutees++;
                
                Log::info('[CommandeService] Prestation ajoutée avec succès', [
                    'prestation_id' => $article->prestation_id,
                    'facture_id' => $facture->id,
                ]);
            } catch (\Exception $e) {
                Log::error('[CommandeService] Erreur lors de l\'ajout de la prestation', [
                    'prestation_id' => $article->prestation_id,
                    'article_id' => $article->id,
                    'facture_id' => $facture->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                throw $e; // Relancer l'exception pour que la transaction soit rollback
            }
        }

        Log::info('[CommandeService] Prestations ajoutées', [
            'nombre_prestations' => $prestationsAjoutees,
            'articles_sans_prestation' => $articlesSansPrestation,
        ]);

        // Vérifier qu'au moins une prestation a été ajoutée
        if ($prestationsAjoutees === 0) {
            throw new \Exception(
                'Aucune prestation n\'a pu être ajoutée à la facture. ' .
                'Vérifiez que les articles de la commande ont une prestation associée. ' .
                'Articles sans prestation: ' . implode(', ', array_column($articlesSansPrestation, 'article_designation'))
            );
        }

        // Recalculer les montants
        $calculService->recalculateMontants($facture->id);

        Log::info('[CommandeService] Montants recalculés', [
            'montant_ht' => $facture->fresh()->montant_ht,
            'montant_tva' => $facture->fresh()->montant_tva,
            'montant_ttc' => $facture->fresh()->montant_ttc,
        ]);

        // Logger dans l'historique
        $historiqueService->log($facture->id, 'created', [
            'description' => 'Facture créée automatiquement lors de la validation de la commande ' . $commande->ref_commande,
            'type' => $type,
            'commande_id' => $commande->id,
            'commande_ref' => $commande->ref_commande,
        ]);

        Log::info('[CommandeService] Facture créée avec succès', [
            'facture_id' => $facture->id,
        ]);

        return $facture->fresh($this->getFactureRelations());
    }

    /**
     * Initialiser les statuts selon le type (comme dans FactureCreationService)
     */
    private function initializeFactureStatuts(string $type, array $data): array
    {
        $statuts = [
            'etat_validation_interne' => $data['etat_validation_interne'] ?? 'brouillon',
        ];

        if ($type === 'proforma') {
            $statuts['statut_envoie_devis'] = $data['statut_envoie_devis'] ?? 'en_attente';
            $statuts['etat_validation_externe'] = $data['etat_validation_externe'] ?? 'en_attente';
            $statuts['statut_envoie_facture'] = null;
            $statuts['etat_paiement'] = null;
        } else {
            $statuts['statut_envoie_facture'] = $data['statut_envoie_facture'] ?? 'en_attente';
            $statuts['etat_paiement'] = $data['etat_paiement'] ?? 'non_paye';
            $statuts['statut_envoie_devis'] = null;
            $statuts['etat_validation_externe'] = null;
        }

        // Ajouter les dates de validation si fournies
        if (isset($data['date_validation_interne'])) {
            $statuts['date_validation_interne'] = $data['date_validation_interne'];
        }
        if (isset($data['validated_by'])) {
            $statuts['validated_by'] = $data['validated_by'];
        }

        return $statuts;
    }

    /**
     * Générer un code unique pour la facture (comme dans FactureCreationService)
     */
    private function generateFactureCode(string $type): string
    {
        $prefix = $type === 'proforma' ? 'DEV-' : 'FAC-';
        $year = date('Y');
        $lastFacture = ComptabiliteFacture::where('code', 'like', $prefix . $year . '%')
            ->orderBy('code', 'desc')
            ->first();

        if ($lastFacture && preg_match('/' . $prefix . $year . '-(\d+)/', $lastFacture->code, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Relations par défaut pour la facture (comme dans FactureCreationService)
     */
    private function getFactureRelations(): array
    {
        return [
            'tiers',
            'commande',
            'facture_prestations.prestation',
            'facture_prestations.prestation.categoriePrestation',
            'facture_prestations.compteComptable',
            'createdBy',
            'updatedBy',
        ];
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
