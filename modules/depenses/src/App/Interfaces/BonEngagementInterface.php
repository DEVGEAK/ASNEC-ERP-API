<?php

namespace Asnec\Depenses\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface BonEngagementInterface
{
    /**
     * Récupérer tous les bons d'engagement
     */
    public function getAllBonEngagements(): Collection;

    /**
     * Récupérer tous les bons d'engagement par département
     */
    public function getAllBonEngagementsByDepartmentId(): Collection;

    /**
     * Récupérer tous les bons d'engagement validés finalement
     */
    public function getAllBonEngagementsFinalValidation(): Collection;

    /**
     * Récupérer un bon d'engagement par son ID
     */
    public function getBonEngagementById(int $id): mixed;

    /**
     * Créer un nouveau bon d'engagement
     */
    public function createBonEngagement(array $data): mixed;

    /**
     * Mettre à jour un bon d'engagement
     */
    public function updateBonEngagement(array $data, int $id): mixed;

    /**
     * Supprimer un bon d'engagement
     */
    public function deleteBonEngagement(int $id): bool;

    /**
     * Valider un bon d'engagement
     */
    public function validerBonEngagement(int $id): mixed;

    /**
     * Rejeter un bon d'engagement
     */
    public function rejeterBonEngagement(int $id): mixed;

    /**
     * Finaliser la validation d'un bon d'engagement
     */
    public function finalValidation(int $id): mixed;

    /**
     * Archiver un bon d'engagement
     */
    public function archiverBonEngagement(int $id): mixed;

    /**
     * Désarchiver un bon d'engagement
     */
    public function desarchiverBonEngagement(int $id): mixed;
} 