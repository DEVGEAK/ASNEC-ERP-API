<?php

namespace Asnec\Depenses\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface BonCaisseInterface
{
    /**
     * Récupérer tous les bons de caisse
     */
    public function getAllBonCaisses(): Collection;

    /**
     * Récupérer tous les bons de caisse par département
     */
    public function getAllBonCaissesByDepartmentId(): Collection;

    /**
     * Récupérer un bon de caisse par son ID
     */
    public function getBonCaisseById(int $id): mixed;

    /**
     * Créer un nouveau bon de caisse
     */
    public function createBonCaisse(array $data): mixed;

    /**
     * Mettre à jour un bon de caisse
     */
    public function updateBonCaisse(array $data, int $id): mixed;

    /**
     * Supprimer un bon de caisse
     */
    public function deleteBonCaisse(int $id): bool;

    /**
     * Valider un bon de caisse
     */
    public function validerBonCaisse(int $id): mixed;

    /**
     * Rejeter un bon de caisse
     */
    public function rejeterBonCaisse(int $id): mixed;

    /**
     * Traitement du bon de caisse et mise à jour du mandat
     */
    public function traitementBonCaisse(int $id, string $action, ?string $observations = null): mixed;
} 