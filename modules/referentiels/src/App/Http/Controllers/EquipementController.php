<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreEquipementRequest;
use Asnec\Referentiels\App\Http\Request\UpdateEquipementRequest;
use Asnec\Referentiels\App\Models\Equipement;
use Asnec\Referentiels\App\Services\EquipementService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EquipementController extends ApiResponse
{
    protected EquipementService $equipementService;

    public function __construct(EquipementService $equipementService)
    {
        $this->equipementService = $equipementService;
    }

    /**
     * Affiche la liste des équipements
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['actif', 'statut', 'type_equipement_id', 'localisation', 'search']);
            $equipements = $this->equipementService->filterEquipements($filters);
            return $this->sendSuccessResponse("Liste des équipements", $equipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Affiche un équipement spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $equipement = $this->equipementService->getEquipementById($id);
            return $this->sendSuccessResponse("Équipement trouvé", $equipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Crée un nouvel équipement
     */
    public function store(StoreEquipementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $equipement = $this->equipementService->createEquipement($request->validated());
            return $this->sendSuccessResponse("Équipement créé avec succès", $equipement, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Met à jour un équipement existant
     */
    public function update(UpdateEquipementRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $equipement = $this->equipementService->updateEquipement($request->validated(), $id);
            return $this->sendSuccessResponse("Équipement modifié avec succès", $equipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprime un équipement
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $equipement = Equipement::findOrFail($id);

                // Marquer comme supprimé par l'utilisateur connecté
                $equipement->deleted_by = auth()->id();
                $equipement->save();

                // Supprimer l'équipement (détachement des relations géré dans le service)
                $this->equipementService->deleteEquipement($id);

                return $this->sendSuccessResponse("Équipement supprimé avec succès", $equipement);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère uniquement les équipements actifs
     */
    public function active(): \Illuminate\Http\JsonResponse
    {
        try {
            $equipements = $this->equipementService->getActiveEquipements();
            return $this->sendSuccessResponse("Équipements actifs", $equipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Recherche des équipements selon des critères
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $criteria = $request->only(['libelle', 'code_equipement', 'marque', 'statut', 'type_equipement_id', 'actif']);
            $equipements = $this->equipementService->searchEquipements($criteria);
            return $this->sendSuccessResponse("Résultats de la recherche", $equipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les statistiques des équipements
     */
    public function statistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->equipementService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des équipements", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Active ou désactive un équipement
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $equipement = $this->equipementService->toggleStatus($id);
            $status = $equipement->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Équipement {$status} avec succès", $equipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Change le statut d'un équipement
     */
    public function changeStatut(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'statut' => 'required|in:actif,maintenance,hors_service'
            ]);

            $equipement = $this->equipementService->changeStatut($id, $request->input('statut'));
            return $this->sendSuccessResponse("Statut de l'équipement modifié avec succès", $equipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Planifie une maintenance
     */
    public function planifierMaintenance(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'date_prochaine_maintenance' => 'required|date|after:today'
            ]);

            $equipement = $this->equipementService->planifierMaintenance(
                $id, 
                $request->input('date_prochaine_maintenance')
            );
            return $this->sendSuccessResponse("Maintenance planifiée avec succès", $equipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les équipements par type d'équipement
     */
    public function getByType($typeEquipementId): \Illuminate\Http\JsonResponse
    {
        try {
            $equipements = $this->equipementService->getEquipementsByType($typeEquipementId);
            return $this->sendSuccessResponse("Équipements pour le type d'équipement", $equipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les équipements par méthode d'analyse
     */
    public function getByMethodeAnalyse($methodeAnalyseId): \Illuminate\Http\JsonResponse
    {
        try {
            $equipements = $this->equipementService->getEquipementsByMethodeAnalyse($methodeAnalyseId);
            return $this->sendSuccessResponse("Équipements pour la méthode d'analyse", $equipements);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un code équipement existe déjà
     */
    public function checkCodeEquipement(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $codeEquipement = $request->input('code_equipement');
            $excludeId = $request->input('exclude_id');

            $exists = $this->equipementService->codeEquipementExists($codeEquipement, $excludeId);

            return $this->sendSuccessResponse("Vérification du code équipement", [
                'exists' => $exists,
                'code_equipement' => $codeEquipement
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Vérifie si un numéro de série existe déjà
     */
    public function checkNumeroSerie(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $numeroSerie = $request->input('numero_serie');
            $excludeId = $request->input('exclude_id');

            $exists = $this->equipementService->numeroSerieExists($numeroSerie, $excludeId);

            return $this->sendSuccessResponse("Vérification du numéro de série", [
                'exists' => $exists,
                'numero_serie' => $numeroSerie
            ]);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Associe un équipement à des méthodes d'analyse
     */
    public function associateToMethodes(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'methode_analyse_ids' => 'required|array',
                'methode_analyse_ids.*' => 'integer|exists:methode_analyses,id_methode'
            ]);

            $equipement = $this->equipementService->associateToMethodesAnalyses(
                $id,
                $request->input('methode_analyse_ids')
            );

            return $this->sendSuccessResponse("Associations mises à jour", $equipement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère les options pour les dropdowns
     */
    public function getOptions(): \Illuminate\Http\JsonResponse
    {
        try {
            $options = [
                'statut' => Equipement::STATUT_OPTIONS,
            ];

            return $this->sendSuccessResponse("Options pour les formulaires", $options);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
