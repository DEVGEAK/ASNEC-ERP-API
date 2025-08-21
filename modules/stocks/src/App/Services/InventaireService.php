<?php

namespace Asnec\Stocks\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Stocks\App\Interfaces\InventaireInterface;
use Asnec\Stocks\App\Models\Inventaire;
use Asnec\Stocks\App\Models\InventaireArticle;
use Asnec\Stocks\App\Models\LotArticle;
use Asnec\Stocks\App\Models\Mouvement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventaireService implements InventaireInterface
{
    use AuthUserTrait;

    public $relations = [
        'entrepot',
        'created_by',
        'validated_by',
        'articles.article',
        'articles.lotArticle',
        'articles.counted_by'
    ];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllInventaires(int $id = null): mixed
    {
        $inventaire = Inventaire::with($this->relations);
        if ($id) {
            return $inventaire->findOrFail($id);
        }
        return $inventaire->orderBy('date_inventaire', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createInventaire(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                // Vérifier qu'il n'y a pas déjà un inventaire en cours dans cet entrepôt
                if (!$this->checkInventaireAvailability($data['entrepot_id'])) {
                    throw new \Exception('Un inventaire est déjà en cours dans cet entrepôt');
                }

                $inventaire = Inventaire::create(array_merge($data, [
                    'created_by' => $this->getAuthenticatedUserId(),
                    'statut' => 'PLANIFIE',
                ]));

                // Générer automatiquement les articles selon le type
                if ($data['type_inventaire'] === 'COMPLET') {
                    $this->generateArticlesToCount($inventaire->id);
                }

                return $inventaire->load($this->relations);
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
    public function updateInventaire(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $inventaire = Inventaire::findOrFail($id);

                if (!$inventaire->canBeModified()) {
                    throw new \Exception('Cet inventaire ne peut plus être modifié');
                }

                $inventaire->update(array_merge($data, [
                    'updated_at' => now(),
                ]));

                return $inventaire->load($this->relations);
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
    public function deleteInventaire(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $inventaire = Inventaire::findOrFail($id);

                if (!$inventaire->canBeDeleted()) {
                    throw new \Exception('Cet inventaire ne peut pas être supprimé');
                }

                // Supprimer les articles associés
                $inventaire->articles()->delete();
                
                return $inventaire->delete();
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
    public function startInventaire(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $inventaire = Inventaire::findOrFail($id);

                if (!$inventaire->canBeStarted()) {
                    throw new \Exception('Cet inventaire ne peut pas être démarré');
                }

                $inventaire->update([
                    'statut' => 'EN_COURS',
                    'date_debut_comptage' => now()->toDateString(),
                ]);

                return $inventaire->load($this->relations);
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
    public function finishInventaire(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $inventaire = Inventaire::findOrFail($id);

                if (!$inventaire->canBeFinished()) {
                    throw new \Exception('Cet inventaire ne peut pas être finalisé');
                }

                // Recalculer les statistiques
                $inventaire->calculateStats();

                $inventaire->update([
                    'statut' => 'TERMINE',
                    'date_fin_comptage' => now()->toDateString(),
                ]);

                return $inventaire->load($this->relations);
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
    public function validateInventaire(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $inventaire = Inventaire::findOrFail($id);

                if (!$inventaire->canBeValidated()) {
                    throw new \Exception('Cet inventaire ne peut pas être validé');
                }

                // Traiter chaque article avec écart
                foreach ($inventaire->articles()->avecEcart()->get() as $inventaireArticle) {
                    $this->ajusterStockArticle($inventaireArticle);
                }

                // Recalculer les statistiques finales
                $inventaire->calculateStats();

                $inventaire->update([
                    'statut' => 'VALIDE',
                    'validated_by' => $this->getAuthenticatedUserId(),
                    'validated_at' => now(),
                ]);

                return $inventaire->load($this->relations);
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
    public function cancelInventaire(int $id): mixed
    {
        try {
            return DB::transaction(function () use ($id) {
                $inventaire = Inventaire::findOrFail($id);

                if ($inventaire->isValide()) {
                    throw new \Exception('Un inventaire validé ne peut pas être annulé');
                }

                $inventaire->update([
                    'statut' => 'ANNULE',
                ]);

                return $inventaire->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $inventaireId
     * @param int $articleId
     * @param float $quantiteComptee
     * @param string|null $observations
     * @return mixed
     */
    public function countArticle(int $inventaireId, int $articleId, float $quantiteComptee, string $observations = null): mixed
    {
        try {
            return DB::transaction(function () use ($inventaireId, $articleId, $quantiteComptee, $observations) {
                $inventaire = Inventaire::findOrFail($inventaireId);

                if (!$inventaire->isEnCours()) {
                    throw new \Exception('Cet inventaire n\'est pas en cours');
                }

                $inventaireArticle = $inventaire->articles()
                    ->where('article_id', $articleId)
                    ->firstOrFail();

                $inventaireArticle->update([
                    'quantite_physique_comptee' => $quantiteComptee,
                    'observations' => $observations,
                    'counted_by' => $this->getAuthenticatedUserId(),
                ]);

                // Calculer automatiquement l'écart
                $inventaireArticle->calculerEcart();

                // Mettre à jour les statistiques de l'inventaire
                $inventaire->calculateStats();

                return $inventaireArticle->load(['article', 'lotArticle', 'counted_by']);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $inventaireId
     * @param int $articleId
     * @param string|null $observations
     * @return mixed
     */
    public function markArticleAsNotCounted(int $inventaireId, int $articleId, string $observations = null): mixed
    {
        try {
            return DB::transaction(function () use ($inventaireId, $articleId, $observations) {
                $inventaire = Inventaire::findOrFail($inventaireId);

                if (!$inventaire->isEnCours()) {
                    throw new \Exception('Cet inventaire n\'est pas en cours');
                }

                $inventaireArticle = $inventaire->articles()
                    ->where('article_id', $articleId)
                    ->firstOrFail();

                $inventaireArticle->update([
                    'observations' => $observations,
                    'counted_by' => $this->getAuthenticatedUserId(),
                ]);

                $inventaireArticle->marquerNonCompte();

                // Mettre à jour les statistiques de l'inventaire
                $inventaire->calculateStats();

                return $inventaireArticle->load(['article', 'lotArticle', 'counted_by']);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $inventaireId
     * @param array $options
     * @return bool
     */
    public function generateArticlesToCount(int $inventaireId, array $options = []): bool
    {
        try {
            return DB::transaction(function () use ($inventaireId, $options) {
                $inventaire = Inventaire::findOrFail($inventaireId);

                if (!$inventaire->isPlanifie()) {
                    throw new \Exception('Les articles ne peuvent être générés que pour un inventaire planifié');
                }

                // Supprimer les articles existants
                $inventaire->articles()->delete();

                // Récupérer tous les lots d'articles de l'entrepôt
                $lots = LotArticle::where('entrepot_id', $inventaire->entrepot_id)
                    ->where('quantite_physique', '>', 0)
                    ->with('article')
                    ->get();

                foreach ($lots as $lot) {
                    InventaireArticle::create([
                        'inventaire_id' => $inventaire->id,
                        'article_id' => $lot->article_id,
                        'lot_article_id' => $lot->id,
                        'quantite_theorique' => $lot->quantite_physique,
                        'prix_unitaire' => $lot->prix_achat ?? 0,
                        'statut_article' => 'EN_ATTENTE',
                    ]);
                }

                return true;
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Ajuste le stock d'un article selon l'écart d'inventaire
     */
    private function ajusterStockArticle(InventaireArticle $inventaireArticle): void
    {
        $lot = $inventaireArticle->lotArticle;
        $ecart = $inventaireArticle->ecart;
        
        if ($ecart == 0) {
            return; // Pas d'ajustement nécessaire
        }

        // Calculer les nouvelles quantités
        $nouvelleQuantitePhysique = $lot->quantite_physique + $ecart;
        $nouvelleQuantiteVirtuelle = $lot->quantite_virtuelle + $ecart;
        $nouvelleQuantiteDisponible = $lot->quantite_disponible + $ecart;

        // Mettre à jour le lot
        $lot->update([
            'quantite_physique' => max(0, $nouvelleQuantitePhysique),
            'quantite_virtuelle' => max(0, $nouvelleQuantiteVirtuelle),
            'quantite_disponible' => max(0, $nouvelleQuantiteDisponible),
        ]);

        // Créer le mouvement d'ajustement
        if ($ecart > 0) {
            // Excédent - mouvement d'entrée
            Mouvement::enregistrerAjustementInventaire(
                $inventaireArticle->article_id,
                $lot->entrepot_id,
                abs($ecart),
                $lot->quantite_physique - $ecart,
                $this->getAuthenticatedUserId(),
                $inventaireArticle->inventaire_id,
                'ENTREE',
                "Ajustement inventaire - Excédent"
            );
        } else {
            // Déficit - mouvement de sortie
            Mouvement::enregistrerAjustementInventaire(
                $inventaireArticle->article_id,
                $lot->entrepot_id,
                abs($ecart),
                $lot->quantite_physique - $ecart,
                $this->getAuthenticatedUserId(),
                $inventaireArticle->inventaire_id,
                'SORTIE',
                "Ajustement inventaire - Déficit"
            );
        }
    }

    // Méthodes de récupération et filtrage...
    public function getInventairesByEntrepot(int $entrepotId): Collection
    {
        return Inventaire::with($this->relations)
            ->byEntrepot($entrepotId)
            ->orderBy('date_inventaire', 'desc')
            ->get();
    }

    public function getInventairesByStatut(string $statut): Collection
    {
        return Inventaire::with($this->relations)
            ->byStatut($statut)
            ->orderBy('date_inventaire', 'desc')
            ->get();
    }

    public function getInventairesByType(string $type): Collection
    {
        return Inventaire::with($this->relations)
            ->byType($type)
            ->orderBy('date_inventaire', 'desc')
            ->get();
    }

    public function getInventaireArticles(int $inventaireId): Collection
    {
        return InventaireArticle::with(['article', 'lotArticle', 'counted_by'])
            ->where('inventaire_id', $inventaireId)
            ->orderBy('article_id')
            ->get();
    }

    public function getEcartsReport(int $inventaireId): array
    {
        $inventaire = Inventaire::findOrFail($inventaireId);
        
        $articles = $inventaire->articles()
            ->with(['article', 'lotArticle'])
            ->get();

        return [
            'inventaire' => $inventaire,
            'resume' => [
                'total_articles' => $articles->count(),
                'articles_comptes' => $articles->where('statut_article', '!=', 'EN_ATTENTE')->count(),
                'articles_conformes' => $articles->where('statut_article', 'CONFORME')->count(),
                'articles_excedent' => $articles->where('statut_article', 'EXCEDENT')->count(),
                'articles_deficit' => $articles->where('statut_article', 'DEFICIT')->count(),
                'articles_non_comptes' => $articles->where('statut_article', 'NON_COMPTE')->count(),
                'valeur_ecart_total' => $articles->sum('valeur_ecart'),
                'valeur_excedents' => $articles->where('ecart', '>', 0)->sum('valeur_ecart'),
                'valeur_deficits' => $articles->where('ecart', '<', 0)->sum('valeur_ecart'),
            ],
            'details' => $articles
        ];
    }

    public function getInventaireMouvements(int $inventaireId): Collection
    {
        return Mouvement::where('reference_id', $inventaireId)
            ->where('type_mouvement', 'LIKE', '%INVENTAIRE%')
            ->with(['article', 'entrepot', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function filterInventaires(array $filters = []): Collection
    {
        $query = Inventaire::with($this->relations);

        if (isset($filters['entrepot_id']) && !empty($filters['entrepot_id'])) {
            $query->byEntrepot($filters['entrepot_id']);
        }

        if (isset($filters['statut']) && !empty($filters['statut'])) {
            $query->byStatut($filters['statut']);
        }

        if (isset($filters['type_inventaire']) && !empty($filters['type_inventaire'])) {
            $query->byType($filters['type_inventaire']);
        }

        if (isset($filters['date_debut']) && !empty($filters['date_debut'])) {
            $query->where('date_inventaire', '>=', $filters['date_debut']);
        }

        if (isset($filters['date_fin']) && !empty($filters['date_fin'])) {
            $query->where('date_inventaire', '<=', $filters['date_fin']);
        }

        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('code_inventaire', 'LIKE', "%{$search}%")
                  ->orWhere('observations', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('date_inventaire', 'desc')->get();
    }

    public function checkInventaireAvailability(int $entrepotId): bool
    {
        return !Inventaire::where('entrepot_id', $entrepotId)
            ->where('statut', 'EN_COURS')
            ->exists();
    }
}