<?php

namespace Asnec\Referentiels\App\Interfaces;

use Asnec\Referentiels\App\Models\MaintenanceEquipement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface MaintenanceEquipementInterface
{
    /**
     * Récupérer toutes les maintenances
     */
    public function getAllMaintenances(): Collection;

    /**
     * Récupérer une maintenance par ID
     */
    public function getMaintenanceById(int $id): MaintenanceEquipement;

    /**
     * Créer une nouvelle maintenance
     */
    public function createMaintenance(array $data): MaintenanceEquipement;

    /**
     * Mettre à jour une maintenance
     */
    public function updateMaintenance(array $data, int $id): MaintenanceEquipement;

    /**
     * Supprimer une maintenance
     */
    public function deleteMaintenance(int $id): bool;

    /**
     * Filtrer les maintenances selon plusieurs critères
     */
    public function filterMaintenances(array $filters = []): Collection;

    /**
     * Récupérer les maintenances par équipement
     */
    public function getMaintenancesByEquipement(int $equipementId): Collection;

    /**
     * Récupérer les maintenances par technicien
     */
    public function getMaintenancesByTechnicien(int $technicienId): Collection;

    /**
     * Récupérer les maintenances par statut
     */
    public function getMaintenancesByStatut(string $statut): Collection;

    /**
     * Récupérer les maintenances en retard
     */
    public function getMaintenancesEnRetard(): Collection;

    /**
     * Récupérer les prochaines maintenances
     */
    public function getProchainesMaintenances(int $jours = 7): Collection;

    /**
     * Démarrer une maintenance
     */
    public function demarrerMaintenance(int $id): MaintenanceEquipement;

    /**
     * Terminer une maintenance
     */
    public function terminerMaintenance(int $id, array $data = []): MaintenanceEquipement;

    /**
     * Annuler une maintenance
     */
    public function annulerMaintenance(int $id, string $motif = null): MaintenanceEquipement;

    /**
     * Reporter une maintenance
     */
    public function reporterMaintenance(int $id, string $nouvelleDatePlanifiee, string $motif = null): MaintenanceEquipement;

    /**
     * Valider une maintenance
     */
    public function validerMaintenance(int $id, string $commentaire = null): MaintenanceEquipement;

    /**
     * Créer une sous-maintenance
     */
    public function creerSousMaintenance(int $maintenanceParentId, array $data): MaintenanceEquipement;

    /**
     * Planifier la prochaine maintenance préventive
     */
    public function planifierProchaineMaintenance(int $maintenanceId): ?MaintenanceEquipement;
}