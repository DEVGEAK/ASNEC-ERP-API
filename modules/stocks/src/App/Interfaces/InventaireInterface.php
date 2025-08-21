<?php

namespace Asnec\Stocks\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface InventaireInterface
{
    /**
     * Récupérer tous les inventaires ou un inventaire spécifique
     */
    public function getAllInventaires(int $id = null): mixed;

    /**
     * Créer un nouvel inventaire
     */
    public function createInventaire(array $data): mixed;

    /**
     * Mettre à jour un inventaire
     */
    public function updateInventaire(array $data, int $id): mixed;

    /**
     * Supprimer un inventaire
     */
    public function deleteInventaire(int $id): bool;

    /**
     * Démarrer un inventaire (passer de PLANIFIE à EN_COURS)
     */
    public function startInventaire(int $id): mixed;

    /**
     * Finaliser un inventaire (passer de EN_COURS à TERMINE)
     */
    public function finishInventaire(int $id): mixed;

    /**
     * Valider un inventaire (impact sur les stocks)
     */
    public function validateInventaire(int $id): mixed;

    /**
     * Annuler un inventaire
     */
    public function cancelInventaire(int $id): mixed;

    /**
     * Saisir le comptage d'un article
     */
    public function countArticle(int $inventaireId, int $articleId, float $quantiteComptee, string $observations = null): mixed;

    /**
     * Marquer un article comme non compté
     */
    public function markArticleAsNotCounted(int $inventaireId, int $articleId, string $observations = null): mixed;

    /**
     * Générer automatiquement les articles à compter selon le type d'inventaire
     */
    public function generateArticlesToCount(int $inventaireId, array $options = []): bool;

    /**
     * Récupérer les inventaires par entrepôt
     */
    public function getInventairesByEntrepot(int $entrepotId): Collection;

    /**
     * Récupérer les inventaires par statut
     */
    public function getInventairesByStatut(string $statut): Collection;

    /**
     * Récupérer les inventaires par type
     */
    public function getInventairesByType(string $type): Collection;

    /**
     * Récupérer les articles d'un inventaire avec leurs détails
     */
    public function getInventaireArticles(int $inventaireId): Collection;

    /**
     * Récupérer le rapport d'écarts d'un inventaire
     */
    public function getEcartsReport(int $inventaireId): array;

    /**
     * Récupérer les mouvements générés par un inventaire validé
     */
    public function getInventaireMouvements(int $inventaireId): Collection;

    /**
     * Filtrer les inventaires selon plusieurs critères
     */
    public function filterInventaires(array $filters = []): Collection;

    /**
     * Vérifier la disponibilité pour créer un inventaire dans un entrepôt
     */
    public function checkInventaireAvailability(int $entrepotId): bool;
}