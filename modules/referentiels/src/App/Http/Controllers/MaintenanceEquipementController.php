<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreMaintenanceEquipementRequest;
use Asnec\Referentiels\App\Http\Request\UpdateMaintenanceEquipementRequest;
use Asnec\Referentiels\App\Services\MaintenanceEquipementService;
use Exception;
use Illuminate\Http\Request;

class MaintenanceEquipementController extends ApiResponse
{
    protected MaintenanceEquipementService $maintenanceService;

    public function __construct(MaintenanceEquipementService $maintenanceService)
    {
        $this->maintenanceService = $maintenanceService;
    }

    public function getAllMaintenances(): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenances = $this->maintenanceService->getAllMaintenances();
            return $this->sendSuccessResponse("Liste des maintenances", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getMaintenanceById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenance = $this->maintenanceService->getMaintenanceById($id);
            return $this->sendSuccessResponse("Maintenance trouvée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createMaintenance(StoreMaintenanceEquipementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            \Log::info('🔧 [MaintenanceController] Début création maintenance');
            \Log::info('📥 [MaintenanceController] Données reçues:', $request->all());
            \Log::info('✅ [MaintenanceController] Données validées:', $request->validated());

            $maintenance = $this->maintenanceService->createMaintenance($request->validated());

            \Log::info('✅ [MaintenanceController] Maintenance créée avec succès:', [
                'id' => $maintenance->id,
                'numero' => $maintenance->numero_maintenance
            ]);

            return $this->sendSuccessResponse("Maintenance créée avec succès", $maintenance);
        } catch (Exception $e) {
            \Log::error('❌ [MaintenanceController] Erreur création maintenance:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->sendErrorResponse($e);
        }
    }

    public function updateMaintenance(UpdateMaintenanceEquipementRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenance = $this->maintenanceService->updateMaintenance($request->validated(), $id);
            return $this->sendSuccessResponse("Maintenance modifiée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteMaintenance($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->maintenanceService->deleteMaintenance($id);
            return $this->sendSuccessResponse("Maintenance supprimée", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Filtrer les maintenances selon plusieurs critères
     */
    public function filterMaintenances(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'statut', 'type_maintenance', 'criticite', 'equipement_id',
                'technicien_responsable_id', 'date_planifiee_debut', 'date_planifiee_fin',
                'search', 'en_retard', 'maintenances_parent'
            ]);

            $maintenances = $this->maintenanceService->filterMaintenances($filters);
            return $this->sendSuccessResponse("Liste des maintenances filtrées", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les maintenances par équipement
     */
    public function getMaintenancesByEquipement(int $equipementId): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenances = $this->maintenanceService->getMaintenancesByEquipement($equipementId);
            return $this->sendSuccessResponse("Maintenances de l'équipement", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les maintenances par technicien
     */
    public function getMaintenancesByTechnicien(int $technicienId): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenances = $this->maintenanceService->getMaintenancesByTechnicien($technicienId);
            return $this->sendSuccessResponse("Maintenances du technicien", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les maintenances par statut
     */
    public function getMaintenancesByStatut(string $statut): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenances = $this->maintenanceService->getMaintenancesByStatut($statut);
            return $this->sendSuccessResponse("Maintenances avec statut: {$statut}", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les maintenances en retard
     */
    public function getMaintenancesEnRetard(): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenances = $this->maintenanceService->getMaintenancesEnRetard();
            return $this->sendSuccessResponse("Maintenances en retard", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les prochaines maintenances
     */
    public function getProchainesMaintenances(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $jours = $request->input('jours', 7);
            $maintenances = $this->maintenanceService->getProchainesMaintenances($jours);
            return $this->sendSuccessResponse("Prochaines maintenances", $maintenances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // ================= ACTIONS DE WORKFLOW =================

    /**
     * Démarrer une maintenance
     */
    public function demarrerMaintenance(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenance = $this->maintenanceService->demarrerMaintenance($id);
            return $this->sendSuccessResponse("Maintenance démarrée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Terminer une maintenance
     */
    public function terminerMaintenance(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->only([
                'resultat', 'observations', 'cout_reel', 'pieces_utilisees', 'recommandations'
            ]);

            $maintenance = $this->maintenanceService->terminerMaintenance($id, $data);
            return $this->sendSuccessResponse("Maintenance terminée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Annuler une maintenance
     */
    public function annulerMaintenance(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $motif = $request->input('motif');
            $maintenance = $this->maintenanceService->annulerMaintenance($id, $motif);
            return $this->sendSuccessResponse("Maintenance annulée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Reporter une maintenance
     */
    public function reporterMaintenance(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'nouvelle_date_planifiee' => 'required|date|after:today',
                'motif' => 'nullable|string'
            ]);

            $maintenance = $this->maintenanceService->reporterMaintenance(
                $id,
                $request->input('nouvelle_date_planifiee'),
                $request->input('motif')
            );

            return $this->sendSuccessResponse("Maintenance reportée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Valider une maintenance
     */
    public function validerMaintenance(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $commentaire = $request->input('commentaire');
            $maintenance = $this->maintenanceService->validerMaintenance($id, $commentaire);
            return $this->sendSuccessResponse("Maintenance validée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une sous-maintenance
     */
    public function creerSousMaintenance(StoreMaintenanceEquipementRequest $request, int $maintenanceParentId): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenance = $this->maintenanceService->creerSousMaintenance($maintenanceParentId, $request->validated());
            return $this->sendSuccessResponse("Sous-maintenance créée", $maintenance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Planifier la prochaine maintenance
     */
    public function planifierProchaineMaintenance(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $maintenance = $this->maintenanceService->planifierProchaineMaintenance($id);

            if ($maintenance) {
                return $this->sendSuccessResponse("Prochaine maintenance planifiée", $maintenance);
            } else {
                return $this->sendSuccessResponse("Aucune maintenance récurrente à planifier", null);
            }
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // ================= MÉTHODES UTILITAIRES =================

    /**
     * Récupérer les statistiques des maintenances
     */
    public function getStatistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->maintenanceService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des maintenances", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les options pour les formulaires
     */
    public function getOptions(): \Illuminate\Http\JsonResponse
    {
        try {
            $options = [
                'types_maintenance' => \Asnec\Referentiels\App\Models\MaintenanceEquipement::getTypeMaintenances(),
                'natures_intervention' => \Asnec\Referentiels\App\Models\MaintenanceEquipement::getNatureInterventions(),
                'criticites' => \Asnec\Referentiels\App\Models\MaintenanceEquipement::getCriticites(),
                'statuts' => \Asnec\Referentiels\App\Models\MaintenanceEquipement::getStatuts(),
                'resultats' => \Asnec\Referentiels\App\Models\MaintenanceEquipement::getResultats(),
            ];

            return $this->sendSuccessResponse("Options pour les maintenances", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer le dashboard des maintenances
     */
    public function getDashboard(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->maintenanceService->getStatistics();
            $enRetard = $this->maintenanceService->getMaintenancesEnRetard();
            $prochaines = $this->maintenanceService->getProchainesMaintenances(7);

            $dashboard = [
                'statistiques' => $stats,
                'maintenances_en_retard' => $enRetard,
                'prochaines_maintenances' => $prochaines,
            ];

            return $this->sendSuccessResponse("Dashboard des maintenances", $dashboard);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}