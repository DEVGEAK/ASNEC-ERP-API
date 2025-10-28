<?php

namespace Asnec\Crm\App\Interfaces;

interface ICompetitorService
{
    /**
     * Récupérer tous les concurrents avec filtres optionnels
     */
    public function getAllCompetitors(array $filters = []);

    /**
     * Récupérer un concurrent par son ID
     */
    public function getCompetitorById(int $id);

    /**
     * Créer un nouveau concurrent
     */
    public function createCompetitor(array $data);

    /**
     * Mettre à jour un concurrent
     */
    public function updateCompetitor(int $id, array $data);

    /**
     * Supprimer un concurrent
     */
    public function deleteCompetitor(int $id);

    /**
     * Récupérer les concurrents actifs
     */
    public function getCompetitorsActifs();

    /**
     * Mettre à jour les statistiques d'un concurrent
     */
    public function updateStatistiques(int $id): void;

    /**
     * Obtenir le benchmark des concurrents
     */
    public function getBenchmark(): array;

    /**
     * Obtenir les opportunités liées à un concurrent
     */
    public function getOpportunites(int $id);

    /**
     * Obtenir les statistiques d'un concurrent
     */
    public function getStatistiques(int $id): array;
}

