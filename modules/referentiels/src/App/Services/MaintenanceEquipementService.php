<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\MaintenanceEquipementInterface;
use Asnec\Referentiels\App\Models\MaintenanceEquipement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MaintenanceEquipementService implements MaintenanceEquipementInterface
{
    use AuthUserTrait;

    public $relations = [
        'equipement', 'maintenanceParent', 'sousMaintenances',
        'technicienResponsable', 'validateur', 'createdBy', 'updatedBy'
    ];

    /**
     * Récupérer toutes les maintenances
     */
    public function getAllMaintenances(): Collection
    {
        return MaintenanceEquipement::with($this->relations)
            ->orderBy('date_planifiee', 'desc')
            ->get();
    }

    /**
     * Récupérer une maintenance par ID
     */
    public function getMaintenanceById(int $id): MaintenanceEquipement
    {
        return MaintenanceEquipement::with($this->relations)->findOrFail($id);
    }

    /**
     * Créer une nouvelle maintenance
     */
    public function createMaintenance(array $data): MaintenanceEquipement
    {
        try {
            \Log::info('🔧 [MaintenanceService] Début création maintenance');
            \Log::info('📥 [MaintenanceService] Données reçues:', $data);

            return DB::transaction(function () use ($data) {
                $authUserId = $this->getAuthenticatedUserId();
                \Log::info('👤 [MaintenanceService] User authentifié:', ['user_id' => $authUserId]);

                $data['created_by'] = $authUserId;

                // Valeurs par défaut
                $data['statut'] = $data['statut'] ?? 'planifiee';
                $data['criticite'] = $data['criticite'] ?? 'moyenne';

                \Log::info('📋 [MaintenanceService] Données finales avant création:', $data);

                $maintenance = MaintenanceEquipement::create($data);
                \Log::info('✅ [MaintenanceService] Maintenance créée:', ['id' => $maintenance->id]);

                $maintenanceWithRelations = $maintenance->load($this->relations);
                \Log::info('🔗 [MaintenanceService] Maintenance avec relations chargée');

                return $maintenanceWithRelations;
            });
        } catch (\Exception $e) {
            \Log::error('❌ [MaintenanceService] Erreur création maintenance:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'data' => $data ?? null
            ]);

            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Mettre à jour une maintenance
     */
    public function updateMaintenance(array $data, int $id): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->isModifiable()) {
                    throw new \Exception('Cette maintenance ne peut pas être modifiée dans son état actuel');
                }

                $data['updated_by'] = $this->getAuthenticatedUserId();
                $maintenance->update($data);

                return $maintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Supprimer une maintenance
     */
    public function deleteMaintenance(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->isModifiable()) {
                    throw new \Exception('Cette maintenance ne peut pas être supprimée dans son état actuel');
                }

                return $maintenance->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les maintenances selon plusieurs critères
     */
    public function filterMaintenances(array $filters = []): Collection
    {
        try {
            $query = MaintenanceEquipement::with($this->relations);

            if (isset($filters['statut']) && !empty($filters['statut'])) {
                if (is_array($filters['statut'])) {
                    $query->whereIn('statut', $filters['statut']);
                } else {
                    $query->byStatut($filters['statut']);
                }
            }

            if (isset($filters['type_maintenance']) && !empty($filters['type_maintenance'])) {
                $query->byType($filters['type_maintenance']);
            }

            if (isset($filters['criticite']) && !empty($filters['criticite'])) {
                $query->byCriticite($filters['criticite']);
            }

            if (isset($filters['equipement_id']) && !empty($filters['equipement_id'])) {
                $query->byEquipement($filters['equipement_id']);
            }

            if (isset($filters['technicien_responsable_id']) && !empty($filters['technicien_responsable_id'])) {
                $query->byTechnicien($filters['technicien_responsable_id']);
            }

            if (isset($filters['date_planifiee_debut']) && !empty($filters['date_planifiee_debut'])) {
                $query->where('date_planifiee', '>=', $filters['date_planifiee_debut']);
            }

            if (isset($filters['date_planifiee_fin']) && !empty($filters['date_planifiee_fin'])) {
                $query->where('date_planifiee', '<=', $filters['date_planifiee_fin']);
            }

            if (isset($filters['search']) && !empty($filters['search'])) {
                $query->search($filters['search']);
            }

            if (isset($filters['en_retard']) && $filters['en_retard']) {
                $query->enRetard();
            }

            if (isset($filters['maintenances_parent']) && $filters['maintenances_parent']) {
                $query->maintenancesParent();
            }

            return $query->orderBy('date_planifiee', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les maintenances par équipement
     */
    public function getMaintenancesByEquipement(int $equipementId): Collection
    {
        return MaintenanceEquipement::with($this->relations)
            ->byEquipement($equipementId)
            ->orderBy('date_planifiee', 'desc')
            ->get();
    }

    /**
     * Récupérer les maintenances par technicien
     */
    public function getMaintenancesByTechnicien(int $technicienId): Collection
    {
        return MaintenanceEquipement::with($this->relations)
            ->byTechnicien($technicienId)
            ->orderBy('date_planifiee', 'desc')
            ->get();
    }

    /**
     * Récupérer les maintenances par statut
     */
    public function getMaintenancesByStatut(string $statut): Collection
    {
        return MaintenanceEquipement::with($this->relations)
            ->byStatut($statut)
            ->orderBy('date_planifiee', 'desc')
            ->get();
    }

    /**
     * Récupérer les maintenances en retard
     */
    public function getMaintenancesEnRetard(): Collection
    {
        return MaintenanceEquipement::with($this->relations)
            ->enRetard()
            ->orderBy('date_planifiee', 'asc')
            ->get();
    }

    /**
     * Récupérer les prochaines maintenances
     */
    public function getProchainesMaintenances(int $jours = 7): Collection
    {
        return MaintenanceEquipement::with($this->relations)
            ->prochaines($jours)
            ->orderBy('date_planifiee', 'asc')
            ->get();
    }

    /**
     * Démarrer une maintenance
     */
    public function demarrerMaintenance(int $id): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($id) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->canStart()) {
                    throw new \Exception('Cette maintenance ne peut pas être démarrée');
                }

                $maintenance->update([
                    'statut' => 'en_cours',
                    'date_debut_reel' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $maintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Terminer une maintenance
     */
    public function terminerMaintenance(int $id, array $data = []): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->canComplete()) {
                    throw new \Exception('Cette maintenance ne peut pas être terminée');
                }

                $updateData = [
                    'statut' => 'terminee',
                    'date_fin_reel' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ];

                // Ajouter les données supplémentaires
                if (isset($data['resultat'])) {
                    $updateData['resultat'] = $data['resultat'];
                }
                if (isset($data['observations'])) {
                    $updateData['observations'] = $data['observations'];
                }
                if (isset($data['cout_reel'])) {
                    $updateData['cout_reel'] = $data['cout_reel'];
                }
                if (isset($data['pieces_utilisees'])) {
                    $updateData['pieces_utilisees'] = $data['pieces_utilisees'];
                }
                if (isset($data['recommandations'])) {
                    $updateData['recommandations'] = $data['recommandations'];
                }

                $maintenance->update($updateData);

                // Planifier la prochaine maintenance si c'est une maintenance préventive récurrente
                if ($maintenance->type_maintenance === 'preventive' && $maintenance->frequence_jours) {
                    $this->planifierProchaineMaintenance($id);
                }

                return $maintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Annuler une maintenance
     */
    public function annulerMaintenance(int $id, string $motif = null): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($id, $motif) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->canCancel()) {
                    throw new \Exception('Cette maintenance ne peut pas être annulée');
                }

                $maintenance->update([
                    'statut' => 'annulee',
                    'observations' => $motif ? "Annulée: {$motif}" : 'Maintenance annulée',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $maintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Reporter une maintenance
     */
    public function reporterMaintenance(int $id, string $nouvelleDatePlanifiee, string $motif = null): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($id, $nouvelleDatePlanifiee, $motif) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->canCancel()) {
                    throw new \Exception('Cette maintenance ne peut pas être reportée');
                }

                $maintenance->update([
                    'statut' => 'reportee',
                    'date_planifiee' => $nouvelleDatePlanifiee,
                    'observations' => $motif ? "Reportée: {$motif}" : 'Maintenance reportée',
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                return $maintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Valider une maintenance
     */
    public function validerMaintenance(int $id, string $commentaire = null): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($id, $commentaire) {
                $maintenance = MaintenanceEquipement::findOrFail($id);

                if (!$maintenance->canValidate()) {
                    throw new \Exception('Cette maintenance ne peut pas être validée');
                }

                $maintenance->update([
                    'validateur_id' => $this->getAuthenticatedUserId(),
                    'date_validation' => now(),
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                if ($commentaire) {
                    $observations = $maintenance->observations
                        ? $maintenance->observations . "\n\nValidation: {$commentaire}"
                        : "Validation: {$commentaire}";
                    $maintenance->update(['observations' => $observations]);
                }

                return $maintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Créer une sous-maintenance
     */
    public function creerSousMaintenance(int $maintenanceParentId, array $data): MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($maintenanceParentId, $data) {
                $maintenanceParent = MaintenanceEquipement::findOrFail($maintenanceParentId);

                $data['maintenance_parent_id'] = $maintenanceParentId;
                $data['is_sous_maintenance'] = true;
                $data['equipement_id'] = $data['equipement_id'] ?? $maintenanceParent->equipement_id;
                $data['created_by'] = $this->getAuthenticatedUserId();

                $sousMaintenance = MaintenanceEquipement::create($data);

                return $sousMaintenance->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Planifier la prochaine maintenance préventive
     */
    public function planifierProchaineMaintenance(int $maintenanceId): ?MaintenanceEquipement
    {
        try {
            return DB::transaction(function () use ($maintenanceId) {
                $maintenance = MaintenanceEquipement::findOrFail($maintenanceId);

                if ($maintenance->type_maintenance !== 'preventive' || !$maintenance->frequence_jours) {
                    return null;
                }

                $prochaineDatePlanifiee = now()->addDays($maintenance->frequence_jours);

                $prochaineMaintenanceData = [
                    'equipement_id' => $maintenance->equipement_id,
                    'type_maintenance' => 'preventive',
                    'nature_intervention' => $maintenance->nature_intervention,
                    'criticite' => $maintenance->criticite,
                    'titre' => $maintenance->titre,
                    'description_probleme' => $maintenance->description_probleme,
                    'date_planifiee' => $prochaineDatePlanifiee,
                    'duree_prevue_heures' => $maintenance->duree_prevue_heures,
                    'frequence_jours' => $maintenance->frequence_jours,
                    'cout_estime' => $maintenance->cout_estime,
                    'outils_necessaires' => $maintenance->outils_necessaires,
                    'technicien_responsable_id' => $maintenance->technicien_responsable_id,
                    'created_by' => $this->getAuthenticatedUserId(),
                ];

                return MaintenanceEquipement::create($prochaineMaintenanceData);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Récupérer les statistiques des maintenances
     */
    public function getStatistics(): array
    {
        try {
            $total = MaintenanceEquipement::count();
            $planifiees = MaintenanceEquipement::planifiees()->count();
            $enCours = MaintenanceEquipement::enCours()->count();
            $terminees = MaintenanceEquipement::terminees()->count();
            $enRetard = MaintenanceEquipement::enRetard()->count();
            $prochaines = MaintenanceEquipement::prochaines(7)->count();

            $parStatut = MaintenanceEquipement::selectRaw('statut, COUNT(*) as count')
                ->groupBy('statut')
                ->pluck('count', 'statut')
                ->toArray();

            $parType = MaintenanceEquipement::selectRaw('type_maintenance, COUNT(*) as count')
                ->groupBy('type_maintenance')
                ->pluck('count', 'type_maintenance')
                ->toArray();

            $parCriticite = MaintenanceEquipement::selectRaw('criticite, COUNT(*) as count')
                ->groupBy('criticite')
                ->pluck('count', 'criticite')
                ->toArray();

            return [
                'total' => $total,
                'planifiees' => $planifiees,
                'en_cours' => $enCours,
                'terminees' => $terminees,
                'en_retard' => $enRetard,
                'prochaines' => $prochaines,
                'par_statut' => $parStatut,
                'par_type' => $parType,
                'par_criticite' => $parCriticite,
                'taux_completion' => $total > 0 ? round(($terminees / $total) * 100, 2) : 0
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}