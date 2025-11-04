<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Services\LeadStatistiqueService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LeadStatistiqueController extends ApiResponse
{
    protected $statistiqueService;

    public function __construct(LeadStatistiqueService $statistiqueService)
    {
        $this->statistiqueService = $statistiqueService;
    }

    /**
     * Obtenir toutes les statistiques (vue d'ensemble)
     */
    public function getStatistiques(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'periode' => 'required|in:today,week,month,year,last_year,custom',
                'date_debut' => 'nullable|date',
                'date_fin' => 'nullable|date|after_or_equal:date_debut',
            ]);

            $periode = $request->input('periode', 'month');
            $dateDebut = $request->input('date_debut');
            $dateFin = $request->input('date_fin');

            // Récupérer toutes les statistiques
            $statistiquesGenerales = $this->statistiqueService->getStatistiquesByPeriode($periode, $dateDebut, $dateFin);
            $statistiquesParEtat = $this->statistiqueService->getStatistiquesByEtat($periode, $dateDebut, $dateFin);
            $statistiquesParSource = $this->statistiqueService->getStatistiquesBySource($periode, $dateDebut, $dateFin);
            $statistiquesParSecteur = $this->statistiqueService->getStatistiquesBySecteur($periode, $dateDebut, $dateFin);
            $statistiquesParType = $this->statistiqueService->getStatistiquesByType($periode, $dateDebut, $dateFin);
            $tauxConversion = $this->statistiqueService->getTauxConversion($periode, $dateDebut, $dateFin);
            $perteParRaison = $this->statistiqueService->getTauxPerteParRaison($periode, $dateDebut, $dateFin);

            $data = [
                'generales' => $statistiquesGenerales,
                'par_etat' => $statistiquesParEtat,
                'par_source' => $statistiquesParSource,
                'par_secteur' => $statistiquesParSecteur,
                'par_type' => $statistiquesParType,
                'conversion' => $tauxConversion,
                'perte_par_raison' => $perteParRaison,
            ];

            return $this->sendSuccessResponse("Statistiques récupérées avec succès", $data);
        } catch (Exception $e) {
            Log::error("LeadStatistiqueController::getStatistiques - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les statistiques par état uniquement
     */
    public function getStatistiquesParEtat(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'periode' => 'required|in:today,week,month,year,last_year,custom',
                'date_debut' => 'nullable|date',
                'date_fin' => 'nullable|date|after_or_equal:date_debut',
            ]);

            $periode = $request->input('periode', 'month');
            $dateDebut = $request->input('date_debut');
            $dateFin = $request->input('date_fin');

            $stats = $this->statistiqueService->getStatistiquesByEtat($periode, $dateDebut, $dateFin);

            return $this->sendSuccessResponse("Statistiques par état", $stats);
        } catch (Exception $e) {
            Log::error("LeadStatistiqueController::getStatistiquesParEtat - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les statistiques par source uniquement
     */
    public function getStatistiquesParSource(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'periode' => 'required|in:today,week,month,year,last_year,custom',
                'date_debut' => 'nullable|date',
                'date_fin' => 'nullable|date|after_or_equal:date_debut',
            ]);

            $periode = $request->input('periode', 'month');
            $dateDebut = $request->input('date_debut');
            $dateFin = $request->input('date_fin');

            $stats = $this->statistiqueService->getStatistiquesBySource($periode, $dateDebut, $dateFin);

            return $this->sendSuccessResponse("Statistiques par source", $stats);
        } catch (Exception $e) {
            Log::error("LeadStatistiqueController::getStatistiquesParSource - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir le taux de conversion
     */
    public function getTauxConversion(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'periode' => 'required|in:today,week,month,year,last_year,custom',
                'date_debut' => 'nullable|date',
                'date_fin' => 'nullable|date|after_or_equal:date_debut',
            ]);

            $periode = $request->input('periode', 'month');
            $dateDebut = $request->input('date_debut');
            $dateFin = $request->input('date_fin');

            $stats = $this->statistiqueService->getTauxConversion($periode, $dateDebut, $dateFin);

            return $this->sendSuccessResponse("Taux de conversion", $stats);
        } catch (Exception $e) {
            Log::error("LeadStatistiqueController::getTauxConversion - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir tous les indicateurs avancés (qualification, conversion, suivi, pipeline)
     */
    public function getIndicateursAvances(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'periode' => 'required|in:today,week,month,year,last_year,custom',
                'date_debut' => 'nullable|date',
                'date_fin' => 'nullable|date|after_or_equal:date_debut',
            ]);

            $periode = $request->input('periode', 'month');
            $dateDebut = $request->input('date_debut');
            $dateFin = $request->input('date_fin');

            $indicateurs = $this->statistiqueService->getIndicateursAvances($periode, $dateDebut, $dateFin);

            return $this->sendSuccessResponse("Indicateurs avancés récupérés avec succès", $indicateurs);
        } catch (Exception $e) {
            Log::error("LeadStatistiqueController::getIndicateursAvances - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }
}
