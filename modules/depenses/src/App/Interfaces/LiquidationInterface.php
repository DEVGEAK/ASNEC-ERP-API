<?php

namespace Asnec\Depenses\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface LiquidationInterface
{
    /**
     * Récupérer toutes les liquidations
     */
    public function getAllLiquidations(): Collection;

    /**
     * Récupérer toutes les liquidations par département
     */
    public function getAllLiquidationsByDepartmentId(): Collection;

    /**
     * Récupérer une liquidation par son ID
     */
    public function getLiquidationById(int $id): mixed;

    /**
     * Créer une nouvelle liquidation
     */
    public function createLiquidation(array $data): mixed;

    /**
     * Mettre à jour une liquidation
     */
    public function updateLiquidation(array $data, int $id): mixed;

    /**
     * Supprimer une liquidation
     */
    public function deleteLiquidation(int $id): bool;

    /**
     * Valider une liquidation
     */
    public function validerLiquidation(int $id): mixed;

    /**
     * Rejeter une liquidation
     */
    public function rejeterLiquidation(int $id): mixed;
} 