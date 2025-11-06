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
            // Log pour déboguer
            Log::info("LeadStatistiqueController::getStatistiques - Requête reçue", [
                'all' => $request->all(),
                'query' => $request->query(),
                'periode' => $request->input('periode'),
                'date_debut' => $request->input('date_debut'),
                'date_fin' => $request->input('date_fin'),
            ]);

            // Récupérer les paramètres avec valeurs par défaut
            $periode = $request->input('periode', 'month');
            
            // Valider que la période est valide
            $periodesValides = ['today', 'week', 'month', 'year', 'last_year', 'custom'];
            if (!in_array($periode, $periodesValides)) {
                $periode = 'month'; // Valeur par défaut si invalide
            }

            $dateDebut = $request->input('date_debut');
            $dateFin = $request->input('date_fin');

            // Validation des dates uniquement si fournies
            if ($dateDebut || $dateFin) {
                $request->validate([
                    'date_debut' => 'nullable|date',
                    'date_fin' => 'nullable|date|after_or_equal:date_debut',
                ], [
                    'date_debut.date' => 'La date de début doit être une date valide',
                    'date_fin.date' => 'La date de fin doit être une date valide',
                    'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début',
                ]);
            }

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
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error("LeadStatistiqueController::getStatistiques - Erreur de validation", [
                'error' => $e->getMessage(),
                'errors' => $e->errors()
            ]);
            return $this->sendErrorResponse('Erreur de validation', $e->errors(), 422);
        } catch (Exception $e) {
            Log::error("LeadStatistiqueController::getStatistiques - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return $this->sendErrorResponse($e->getMessage(), [], 500);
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
