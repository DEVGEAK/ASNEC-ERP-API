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
use Asnec\Referentiels\App\Models\Article;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EntreeService implements EntreeInterface
{
    use AuthUserTrait;

    public $relations = ['entrepot', 'fournisseur', 'commande'=>[
        'articles.article',
        'fournisseur'
    ], 'articles.article', 'created_by'];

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
                    'statut' => 'BROUILLON', // Toujours créer en brouillon
                ]));

                // Créer les articles d'entrée et stocker les informations de lots
                $entreeArticles = [];
                if (!empty($articles)) {
                    foreach ($articles as $articleData) {
                        // Récupérer les infos de l'article pour validation
                        $article = Article::find($articleData['article_id']);
                        if (!$article) {
                            throw new \Exception("Article introuvable: {$articleData['article_id']}");
                        }

                        // 📋 VALIDATION : Articles périssables DOIVENT avoir des lots
                        if ($article->perissable && (!isset($articleData['lots']) || empty($articleData['lots']))) {
                            throw new \Exception("L'article '{$article->designation}' est périssable et nécessite la saisie obligatoire des lots.");
                        }

                        // 📊 CALCUL AUTO : quantite_recu pour articles périssables
                        if ($article->perissable && isset($articleData['lots'])) {
                            $quantiteRecu = array_sum(array_column($articleData['lots'], 'quantite'));
                        } else {
                            $quantiteRecu = floatval($articleData['quantite_recu'] ?? 0);
                        }

                        // Validation de la quantité pour éviter les valeurs aberrantes
                        if ($quantiteRecu > 999999) {
                            throw new \Exception("La quantité reçue ({$quantiteRecu}) semble aberrante. Vérifiez la saisie.");
                        }

                        if ($quantiteRecu <= 0) {
                            throw new \Exception("La quantité reçue doit être supérieure à 0.");
                        }

                        // 🔢 VALIDATION : Quantité vs commande (si commande liée)
                        if ($entree->commande_id) {
                            $commandeArticle = CommandeArticle::where('commande_id', $entree->commande_id)
                                ->where('article_id', $articleData['article_id'])
                                ->first();
                            
                            if ($commandeArticle) {
                                $quantiteRestanteALivrer = $commandeArticle->quantite_commandee - $commandeArticle->quantite_recu;
                                
                                if ($quantiteRecu > $quantiteRestanteALivrer) {
                                    throw new \Exception("Quantité reçue ({$quantiteRecu}) supérieure à la quantité restante à livrer ({$quantiteRestanteALivrer}) pour l'article {$article->designation}");
                                }
                            }
                        }

                        // Récupérer les prix pour l'EntreeArticle
                        $prixAchat = floatval($articleData['prix_achat'] ?? 0);
                        $prixVente = floatval($articleData['prix_vente'] ?? 0);
                        
                        // Si pas de prix et commande liée, récupérer depuis la commande
                        if (($prixAchat == 0 || $prixVente == 0) && $entree->commande_id) {
                            $commandeArticle = CommandeArticle::where('commande_id', $entree->commande_id)
                                ->where('article_id', $articleData['article_id'])
                                ->first();
                            
                            if ($commandeArticle) {
                                $prixAchat = $prixAchat ?: floatval($commandeArticle->prix_unitaire ?? 0);
                                // Prix vente peut être calculé avec une marge ou laissé à 0
                                $prixVente = $prixVente ?: 0;
                            }
                        }

                        // Validation des prix pour éviter les valeurs aberrantes
                        if ($prixAchat > 999999) {
                            Log::warning("Prix d'achat très élevé détecté", [
                                'article_id' => $articleData['article_id'],
                                'prix_achat' => $prixAchat,
                                'entree_id' => $entree->id
                            ]);
                            throw new \Exception("Le prix d'achat ({$prixAchat}) semble aberrant. Vérifiez la saisie (unité : euros, pas centimes).");
                        }

                        if ($prixVente > 999999) {
                            throw new \Exception("Le prix de vente ({$prixVente}) semble aberrant. Vérifiez la saisie (unité : euros, pas centimes).");
                        }

                        // Créer l'EntreeArticle avec les prix
                        $entreeArticle = EntreeArticle::create([
                            'entree_id' => $entree->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_recu' => $quantiteRecu,
                            'quantite_restant' => 0,
                            'prix_achat' => $prixAchat,
                            'prix_vente' => $prixVente,
                            'date_peremption' => $articleData['date_peremption'] ?? null,
                            'date_fabrication' => $articleData['date_fabrication'] ?? null,
                        ]);

                        $entreeArticles[] = $entreeArticle;

                        // 🔄 GESTION DES LOTS (avec récupération prix commande)
                        if ($article->perissable && isset($articleData['lots'])) {
                            // Articles périssables : Créer/MAJ chaque lot individuellement
                            $this->gererLotsPerissables($entreeArticle, $articleData['lots'], $entree->entrepot_id, $entree->commande_id);
                            
                            // Pour les articles périssables, mettre à jour les prix dans entree_articles avec les prix moyens des lots
                            $this->updateEntreeArticlePrixFromLots($entreeArticle, $articleData['lots']);
                        } else {
                            // Articles non périssables : Créer/MAJ le lot unique
                            $this->gererLotNonPerissable($entreeArticle, $articleData, $entree->entrepot_id, $entree->commande_id);
                        }
                    }
                }

                // La synchronisation avec la commande ne se fait plus à la création
                // Elle sera effectuée uniquement lors de la validation

                // Calculer le montant total basé sur les EntreeArticles avec validation
                $montantTotal = 0;
                foreach ($entreeArticles as $entreeArticle) {
                    // Convertir en float pour éviter les problèmes de type et ajouter des vérifications
                    $quantite = floatval($entreeArticle->quantite_recu);
                    $prix = floatval($entreeArticle->prix_achat);
                    $sousTotal = $quantite * $prix;
                    
                    // Log pour debug
                    Log::info("Calcul montant article", [
                        'article_id' => $entreeArticle->article_id,
                        'quantite' => $quantite,
                        'prix_achat' => $prix,
                        'sous_total' => $sousTotal
                    ]);
                    
                    $montantTotal += $sousTotal;
                }
                
                // Vérifier si le montant total est dans les limites acceptables (< 10 milliards)
                if ($montantTotal > 9999999999.99) {
                    Log::error("Montant total hors limites", [
                        'montant_calcule' => $montantTotal,
                        'limite_max' => 9999999999.99,
                        'entree_id' => $entree->id
                    ]);
                    throw new \Exception("Le montant total calculé ({$montantTotal}) dépasse la limite autorisée. Vérifiez les prix et quantités.");
                }
                
                // Utiliser save() au lieu de update() pour éviter les problèmes de timestamps
                $entree->montant_total = round($montantTotal, 2);
                $entree->save();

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
        $article = Article::find($articleId);

        // Récupérer les lots déjà créés pour cet entree_article
        $lots = $entreeArticle->lots;

        // Si l'article est périssable et a des lots définis, les lots sont déjà créés
        if ($article && $article->perissable && $lots->isNotEmpty()) {
            // Les lots périssables sont déjà créés, il faut juste créer les mouvements
            $this->creerMouvementsDepuisLots($entree, $entreeArticle, $lots);
        } else {
            // Traitement standard pour articles non périssables
            $this->traiterLotStandard($entree, $entreeArticle, $articleData);
        }
    }

    /**
     * Gérer les lots pour articles périssables
     */
    private function gererLotsPerissables(EntreeArticle $entreeArticle, array $lotsData, int $entrepotId, ?int $commandeId = null): void
    {
        foreach ($lotsData as $lotData) {
            $numeroLot = $lotData['numero_lot'];
            
            // 💰 Récupérer prix depuis commande si pas fournis
            $prixAchat = $lotData['prix_achat'] ?? 0;
            $prixVente = $lotData['prix_vente'] ?? 0;
            
            if (($prixAchat == 0 || $prixVente == 0) && $commandeId) {
                $commandeArticle = CommandeArticle::where('commande_id', $commandeId)
                    ->where('article_id', $entreeArticle->article_id)
                    ->first();
                
                if ($commandeArticle) {
                    $prixAchat = $prixAchat ?: ($commandeArticle->prix_unitaire ?? 0);
                    // Prix vente peut être calculé avec une marge ou laissé à 0
                    $prixVente = $prixVente ?: 0;
                }
            }
            
            // Chercher un lot existant avec le même numéro
            $lotExistant = LotArticle::where('numero_lot', $numeroLot)
                ->where('article_id', $entreeArticle->article_id)
                ->where('entrepot_id', $entrepotId)
                ->first();

            if ($lotExistant) {
                // 🔄 MAJ lot existant : Additionner quantité temporaire
                $lotExistant->update([
                    'quantite_temp' => $lotExistant->quantite_temp + ($lotData['quantite'] ?? 0),
                    'prix_achat' => $prixAchat ?: $lotExistant->prix_achat,
                    'prix_vente' => $prixVente ?: $lotExistant->prix_vente,
                    'date_peremption' => $lotData['date_peremption'] ?? $lotExistant->date_peremption,
                    'date_fabrication' => $lotData['date_fabrication'] ?? $lotExistant->date_fabrication,
                ]);
            } else {
                // ✨ Créer nouveau lot avec quantité temporaire
                LotArticle::create([
                    'article_id' => $entreeArticle->article_id,
                    'entrepot_id' => $entrepotId,
                    'entree_article_id' => $entreeArticle->id,
                    'numero_lot' => $numeroLot,
                    'quantite_physique' => 0,
                    'quantite_virtuelle' => 0,
                    'quantite_disponible' => 0,
                    'quantite_reservee' => 0,
                    'quantite_temp' => $lotData['quantite'] ?? 0,
                    'prix_achat' => $prixAchat,
                    'prix_vente' => $prixVente,
                    'date_peremption' => $lotData['date_peremption'] ?? null,
                    'date_fabrication' => $lotData['date_fabrication'] ?? null,
                    'disponible' => true,
                ]);
            }
        }
    }

    /**
     * Gérer le lot unique pour articles non périssables
     */
    private function gererLotNonPerissable(EntreeArticle $entreeArticle, array $articleData, int $entrepotId, ?int $commandeId = null): void
    {
        // 🔄 Trouver ou créer LE lot unique pour cet article/entrepôt
        $lot = LotArticle::where('article_id', $entreeArticle->article_id)
            ->where('entrepot_id', $entrepotId)
            ->whereNull('entree_article_id') // Lot générique (pas lié à une entrée spécifique)
            ->first();

        $quantite = $entreeArticle->quantite_recu;
        $prixAchat = $articleData['prix_achat'] ?? 0;
        $prixVente = $articleData['prix_vente'] ?? 0;

        // 💰 Récupérer prix depuis commande si pas fournis
        if (($prixAchat == 0 || $prixVente == 0) && $commandeId) {
            $commandeArticle = CommandeArticle::where('commande_id', $commandeId)
                ->where('article_id', $entreeArticle->article_id)
                ->first();
            
            if ($commandeArticle) {
                $prixAchat = $prixAchat ?: ($commandeArticle->prix_unitaire ?? 0);
                $prixVente = $prixVente ?: 0; // Prix vente peut être calculé avec une marge
            }
        }

        if ($lot) {
            // 📊 MAJ lot existant avec quantité temporaire
            $nouvelleQuantiteTemp = $lot->quantite_temp + $quantite;
            
            // Calcul prix d'achat moyen pondéré basé sur stock existant + temp
            $stockTotal = $lot->quantite_physique + $lot->quantite_temp;
            $nouveauPrixAchat = $lot->prix_achat;
            if ($prixAchat > 0 && $stockTotal > 0) {
                $nouveauPrixAchat = ((($lot->quantite_physique * $lot->prix_achat) + ($lot->quantite_temp * $lot->prix_achat)) + ($quantite * $prixAchat)) / ($stockTotal + $quantite);
            } elseif ($prixAchat > 0) {
                $nouveauPrixAchat = $prixAchat;
            }

            // Calcul prix de vente (dernière valeur ou moyenne pondérée)
            $nouveauPrixVente = $prixVente > 0 ? $prixVente : $lot->prix_vente;

            $lot->update([
                'quantite_temp' => $nouvelleQuantiteTemp,
                'prix_achat' => $nouveauPrixAchat,
                'prix_vente' => $nouveauPrixVente,
            ]);
        } else {
            // ✨ Créer le premier lot pour cet article/entrepôt avec quantité temporaire
            $article = Article::find($entreeArticle->article_id);
            $numeroLot = 'LOT-' . ($article->code_article ?? 'ART') . '-' . $entrepotId . '-' . date('Y-m');
            
            LotArticle::create([
                'article_id' => $entreeArticle->article_id,
                'entrepot_id' => $entrepotId,
                'entree_article_id' => null, // Lot générique
                'numero_lot' => $numeroLot,
                'quantite_physique' => 0,
                'quantite_virtuelle' => 0,
                'quantite_disponible' => 0,
                'quantite_reservee' => 0,
                'quantite_temp' => $quantite,
                'prix_achat' => $prixAchat,
                'prix_vente' => $prixVente,
                'disponible' => true,
            ]);
        }
    }

    /**
     * Traitement standard pour articles non périssables
     */
    private function traiterLotStandard(Entree $entree, EntreeArticle $entreeArticle, array $articleData): void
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

        // 4. Ajouter du stock temporaire au lot avec calcul du prix moyen pondéré
        $nouvelleQuantiteTemp = $lot->quantite_temp + $quantiteRecu;

        // Calcul du prix d'achat moyen pondéré si un nouveau prix est fourni
        $stockTotal = $lot->quantite_physique + $lot->quantite_temp;
        $nouveauPrixAchat = $lot->prix_achat;

        if ($prixAchat > 0 && $stockTotal > 0) {
            $nouveauPrixAchat = ((($lot->quantite_physique * $lot->prix_achat) + ($lot->quantite_temp * $lot->prix_achat)) + ($quantiteRecu * $prixAchat)) / ($stockTotal + $quantiteRecu);
        } elseif ($prixAchat > 0) {
            $nouveauPrixAchat = $prixAchat;
        }

        // Calcul du prix de vente (dernière valeur ou moyenne pondérée)
        $nouveauPrixVente = $lot->prix_vente;
        
        if ($prixVente > 0 && $stockTotal > 0) {
            // Option 1: Prix de vente moyen pondéré (comme prix d'achat)
            $nouveauPrixVente = ((($lot->quantite_physique * $lot->prix_vente) + ($lot->quantite_temp * $lot->prix_vente)) + ($quantiteRecu * $prixVente)) / ($stockTotal + $quantiteRecu);
        } elseif ($prixVente > 0) {
            // Option 2: Utiliser le nouveau prix de vente (écrase l'ancien)
            $nouveauPrixVente = $prixVente;
        }

        $lot->update([
            'quantite_temp' => $nouvelleQuantiteTemp,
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
                    // Supprimer les anciens articles ET leurs lots temporaires
                    foreach ($entree->articles as $oldEntreeArticle) {
                        // Supprimer les lots temporaires associés (quantite_temp > 0, quantite_physique = 0)
                        LotArticle::where('entree_article_id', $oldEntreeArticle->id)
                            ->where('quantite_physique', 0)
                            ->where('quantite_temp', '>', 0)
                            ->delete();
                    }
                    $entree->articles()->delete();

                    // Créer les nouveaux articles
                    foreach ($articles as $articleData) {
                        // Récupérer les prix
                        $prixAchat = $articleData['prix_achat'] ?? 0;
                        $prixVente = $articleData['prix_vente'] ?? 0;
                        
                        // Si pas de prix et commande liée, récupérer depuis la commande
                        if (($prixAchat == 0 || $prixVente == 0) && $entree->commande_id) {
                            $commandeArticle = CommandeArticle::where('commande_id', $entree->commande_id)
                                ->where('article_id', $articleData['article_id'])
                                ->first();
                            
                            if ($commandeArticle) {
                                $prixAchat = $prixAchat ?: ($commandeArticle->prix_unitaire ?? 0);
                                $prixVente = $prixVente ?: 0;
                            }
                        }

                        $entreeArticle = EntreeArticle::create([
                            'entree_id' => $entree->id,
                            'article_id' => $articleData['article_id'],
                            'quantite_recu' => $articleData['quantite_recu'],
                            'quantite_restant' => 0,
                            'prix_achat' => $prixAchat,
                            'prix_vente' => $prixVente,
                            'date_peremption' => $articleData['date_peremption'] ?? null,
                            'date_fabrication' => $articleData['date_fabrication'] ?? null,
                        ]);

                        $entreeArticles[] = $entreeArticle;

                        // Gestion des lots selon le statut
                        if (($data['statut'] ?? $entree->statut) === 'VALIDEE') {
                            // Si validée : créer lots avec quantités réelles + mouvements
                            $this->gererLotEtMouvement($entree, $entreeArticle, $articleData);
                        } else {
                            // Si brouillon : créer lots avec quantités temporaires seulement
                            $article = Article::find($articleData['article_id']);
                            if ($article && $article->perissable && !empty($articleData['lots'])) {
                                $this->gererLotsPerissables($entreeArticle, $articleData['lots'], $entree->entrepot_id, $entree->commande_id);
                            } else {
                                $this->gererLotNonPerissable($entreeArticle, $articleData, $entree->entrepot_id, $entree->commande_id);
                            }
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

                        // Recharger la relation articles pour avoir les quantités à jour
                        $commande->load('articles');
                        
                        // Déterminer le nouveau statut de la commande
                        $nouveauStatut = $this->determinerStatutCommande($commande);
                        
                        if ($nouveauStatut !== $commande->statut) {
                            $commande->update(['statut' => $nouveauStatut]);
                        }
                    }
                }

                // Calculer le montant total basé sur les EntreeArticles avec validation
                $montantTotal = 0;
                if (!empty($entreeArticles)) {
                    foreach ($entreeArticles as $entreeArticle) {
                        $quantite = floatval($entreeArticle->quantite_recu);
                        $prix = floatval($entreeArticle->prix_achat);
                        $sousTotal = $quantite * $prix;
                        $montantTotal += $sousTotal;
                    }
                }
                
                // Vérifier si le montant total est dans les limites acceptables
                if ($montantTotal > 9999999999.99) {
                    throw new \Exception("Le montant total calculé ({$montantTotal}) dépasse la limite autorisée. Vérifiez les prix et quantités.");
                }
                
                // Utiliser save() au lieu de update() pour éviter les problèmes de timestamps  
                $entree->montant_total = round($montantTotal, 2);
                $entree->save();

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

                // Transférer les quantités temporaires vers les quantités réelles puis créer les mouvements
                $montantTotal = 0;
                foreach ($entree->articles as $entreeArticle) {
                    // 1. Transférer quantite_temp vers quantités réelles
                    $this->transfererQuantitesTempVersReelles($entree, $entreeArticle);
                    
                    // 2. Créer le mouvement de stock
                    $this->creerMouvementStock($entree, $entreeArticle);
                    
                    // Accumuler le montant total avec validation
                    $quantite = floatval($entreeArticle->quantite_recu);
                    $prix = floatval($entreeArticle->prix_achat);
                    $montantTotal += ($quantite * $prix);
                }
                
                // Vérifier si le montant total est dans les limites acceptables
                if ($montantTotal > 9999999999.99) {
                    throw new \Exception("Le montant total calculé ({$montantTotal}) dépasse la limite autorisée. Vérifiez les prix et quantités.");
                }
                
                // Mettre à jour le montant total final
                $entree->update(['montant_total' => round($montantTotal, 2)]);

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

                    // 🆕 Mettre à jour le statut de livraison et l'état
                    $nouveauStatutLivraison = $commande->calculateStatutLivraison();
                    
                    // Déterminer le nouvel état selon le statut de livraison
                    $nouvelEtat = $this->determinerEtatCommande($nouveauStatutLivraison);
                    
                    $commande->update([
                        'statut_livraison' => $nouveauStatutLivraison,
                        'etat' => $nouvelEtat,
                        'traite_by' => $this->getAuthenticatedUserId(),
                        'date_traite' => now()
                    ]);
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

    /**
     * Récupérer les commandes disponibles pour création d'entrées
     * (Statut VALIDEE + Statut livraison EN_ATTENTE ou LIVREE_PARTIELLE)
     * @return Collection
     */
    public function getCommandesForEntree(): Collection
    {
        try {
            return Commande::with(['fournisseur', 'articles.article'])
                ->where('statut', 'VALIDEE')
                ->whereIn('statut_livraison', ['EN_ATTENTE', 'LIVREE_PARTIELLE'])
                ->orderBy('date_commande', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Détermine le statut approprié d'une commande en fonction des quantités reçues
     */
    private function determinerStatutCommande(Commande $commande): string
    {
        $articlesCommande = $commande->articles;
        
        if ($articlesCommande->isEmpty()) {
            return $commande->statut; // Garder le statut actuel si pas d'articles
        }
        
        $totalArticles = $articlesCommande->count();
        $articlesCompletsRecus = 0;
        $articlesPartiellementsRecus = 0;
        
        foreach ($articlesCommande as $article) {
            if ($article->quantite_recu >= $article->quantite_commandee) {
                $articlesCompletsRecus++;
            } elseif ($article->quantite_recu > 0) {
                $articlesPartiellementsRecus++;
            }
        }
        
        // Si tous les articles sont complètement reçus
        if ($articlesCompletsRecus === $totalArticles) {
            return 'LIVREE';
        }
        
        // Si au moins un article est partiellement ou complètement reçu
        if ($articlesCompletsRecus > 0 || $articlesPartiellementsRecus > 0) {
            return 'LIVREE_PARTIELLE';
        }
        
        // Sinon, garder le statut actuel (probablement CONFIRMEE)
        return $commande->statut;
    }

    /**
     * Créer uniquement le mouvement de stock (les lots sont déjà créés)
     */
    private function creerMouvementStock(Entree $entree, EntreeArticle $entreeArticle): void
    {
        $articleId = $entreeArticle->article_id;
        $entrepotId = $entree->entrepot_id;
        $quantiteRecu = $entreeArticle->quantite_recu;

        // Calculer le stock avant pour le mouvement
        $lots = LotArticle::where('article_id', $articleId)
            ->where('entrepot_id', $entrepotId)
            ->get();
            
        $stockAvant = $lots->sum('quantite_physique') - $quantiteRecu; // Stock avant cette entrée

        // Créer le mouvement de stock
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
     * Transférer les quantités temporaires vers les quantités réelles lors de la validation
     */
    private function transfererQuantitesTempVersReelles(Entree $entree, EntreeArticle $entreeArticle): void
    {
        $articleId = $entreeArticle->article_id;
        $entrepotId = $entree->entrepot_id;

        // Récupérer tous les lots ayant des quantités temporaires pour cet article/entrepôt
        $lots = LotArticle::where('article_id', $articleId)
            ->where('entrepot_id', $entrepotId)
            ->where('quantite_temp', '>', 0)
            ->get();

        foreach ($lots as $lot) {
            if ($lot->quantite_temp > 0) {
                // Transférer quantite_temp vers quantités réelles
                $lot->quantite_physique += $lot->quantite_temp;
                $lot->quantite_virtuelle += $lot->quantite_temp;
                $lot->quantite_disponible += $lot->quantite_temp;
                
                // Remettre à zéro la quantité temporaire
                $lot->quantite_temp = 0;
                
                $lot->save();
            }
        }
    }

    /**
     * Mettre à jour les prix dans entree_articles basé sur les prix moyens pondérés des lots
     */
    private function updateEntreeArticlePrixFromLots(EntreeArticle $entreeArticle, array $lotsData): void
    {
        if (empty($lotsData)) {
            return;
        }

        $totalQuantite = 0;
        $totalPrixAchat = 0;
        $totalPrixVente = 0;
        $hasPrixAchat = false;
        $hasPrixVente = false;

        // Calculer les prix moyens pondérés
        foreach ($lotsData as $lotData) {
            $quantite = $lotData['quantite'] ?? 0;
            $prixAchat = $lotData['prix_achat'] ?? 0;
            $prixVente = $lotData['prix_vente'] ?? 0;

            if ($quantite > 0) {
                $totalQuantite += $quantite;

                if ($prixAchat > 0) {
                    $totalPrixAchat += ($quantite * $prixAchat);
                    $hasPrixAchat = true;
                }

                if ($prixVente > 0) {
                    $totalPrixVente += ($quantite * $prixVente);
                    $hasPrixVente = true;
                }
            }
        }

        // Calculer les prix moyens et mettre à jour entree_articles
        $updateData = [];
        
        if ($hasPrixAchat && $totalQuantite > 0) {
            $updateData['prix_achat'] = $totalPrixAchat / $totalQuantite;
        }
        
        if ($hasPrixVente && $totalQuantite > 0) {
            $updateData['prix_vente'] = $totalPrixVente / $totalQuantite;
        }

        if (!empty($updateData)) {
            $entreeArticle->update($updateData);
        }
    }

    /**
     * Déterminer l'état de la commande selon le statut de livraison
     */
    private function determinerEtatCommande(string $statutLivraison): string
    {
        return match($statutLivraison) {
            'LIVREE' => 'TRAITE',                    // Commande complètement livrée = traitée
            'LIVREE_PARTIELLE' => 'TRAITE',          // Livraison partielle = commande en cours de traitement
            'CONFIRMEE' => 'TRAITE',                 // Commande confirmée et en cours de livraison = traitée
            'ANNULEE' => 'ANNULEE',                  // Commande annulée = annulée
            'EN_ATTENTE' => 'EN_ATTENTE',            // Pas encore de livraison = en attente
            default => 'EN_ATTENTE'
        };
    }
}
