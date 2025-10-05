<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardController extends ApiResponse
{
    /**
     * Récupère les statistiques du dashboard consultation
     */
    public function getStats(): JsonResponse
    {
        try {
            $stats = [
                // 1. EFFICACITÉ CONSULTATION
                'efficacite' => [
                    'temps_moyen_consultation' => $this->getTempsMoyenConsultation(),
                    'consultations_par_medecin_jour' => $this->getConsultationsParMedecinJour(),
                    'temps_moyen_par_etape' => $this->getTempsMoyenParEtape(),
                    'taux_consultations_completes' => $this->getTauxConsultationsCompletes(),
                    'taux_abandon_consultation' => $this->getTauxAbandonConsultation(),
                ],

                // 2. QUALITÉ DIAGNOSTIC
                'qualite_diagnostic' => [
                    'taux_consultations_avec_diagnostic' => $this->getTauxConsultationsAvecDiagnostic(),
                    'taux_utilisation_aide_diagnostic_ia' => $this->getTauxUtilisationAideDiagnosticIA(),
                    'nombre_moyen_signes_documentes' => $this->getNombreMoyenSignesDocumentes(),
                    'taux_precision_diagnostic' => $this->getTauxPrecisionDiagnostic(),
                    'taux_retour_patient_48h' => $this->getTauxRetourPatient48h(),
                    'taux_retour_patient_7j' => $this->getTauxRetourPatient7j(),
                ],

                // 3. PRESCRIPTION PROTOCOLES
                'prescription_protocoles' => [
                    'taux_utilisation_protocoles' => $this->getTauxUtilisationProtocoles(),
                    'taux_respect_integral_protocoles' => $this->getTauxRespectIntegralProtocoles(),
                    'taux_modification_protocoles_justifiee' => $this->getTauxModificationProtocolesJustifiee(),
                    'taux_prescription_libre_vs_protocole' => $this->getTauxPrescriptionLibreVsProtocole(),
                    'nombre_moyen_medicaments_ordonnance' => $this->getNombreMoyenMedicamentsOrdonnance(),
                ],

                // 4. ÉVOLUTIONS (pour les graphiques)
                'evolutions' => [
                    'temps_consultation' => $this->getEvolutionTempsConsultation(),
                    'taux_diagnostic' => $this->getEvolutionTauxDiagnostic(),
                    'utilisation_protocoles' => $this->getEvolutionUtilisationProtocoles(),
                ],
            ];

            return $this->sendSuccessResponse('Statistiques récupérées avec succès', $stats);
        } catch (\Exception $e) {
            Log::error('Erreur dashboard consultation: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    // ==================== MÉTHODES EFFICACITÉ ====================

    private function getTempsMoyenConsultation()
    {
        $result = DB::table('consultations')
            ->whereNotNull('heure_debut')
            ->whereNotNull('heure_fin')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, heure_debut, heure_fin)) as moyenne')
            ->first();

        return round($result->moyenne ?? 0, 1);
    }

    private function getConsultationsParMedecinJour()
    {
        $result = DB::table('consultations')
            ->where('date_consultation', Carbon::today())
            ->selectRaw('COUNT(*) / COUNT(DISTINCT medecin_id) as moyenne')
            ->first();

        return round($result->moyenne ?? 0, 1);
    }

    private function getTempsMoyenParEtape()
    {
        return [
            'anamnese' => DB::table('consultations')
                ->whereNotNull('duree_anamnese')
                ->avg('duree_anamnese') ?? 0,
            'examen' => DB::table('consultations')
                ->whereNotNull('duree_examen')
                ->avg('duree_examen') ?? 0,
            'prescription' => DB::table('consultations')
                ->whereNotNull('duree_prescription')
                ->avg('duree_prescription') ?? 0,
        ];
    }

    private function getTauxConsultationsCompletes()
    {
        $total = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $completes = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('anamnese')
            ->whereNotNull('examen_clinique')
            ->whereNotNull('diagnostic')
            ->count();

        return $total > 0 ? round(($completes / $total) * 100, 1) : 0;
    }

    private function getTauxAbandonConsultation()
    {
        $total = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $abandons = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->where('statut', 'brouillon')
            ->count();

        return $total > 0 ? round(($abandons / $total) * 100, 1) : 0;
    }

    // ==================== MÉTHODES QUALITÉ DIAGNOSTIC ====================

    private function getTauxConsultationsAvecDiagnostic()
    {
        $total = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $avecDiagnostic = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('diagnostic')
            ->where('diagnostic', '!=', '')
            ->count();

        return $total > 0 ? round(($avecDiagnostic / $total) * 100, 1) : 0;
    }

    private function getTauxUtilisationAideDiagnosticIA()
    {
        $total = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $avecIA = DB::table('consultations')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->where('aide_diagnostic_ia', true)
            ->count();

        return $total > 0 ? round(($avecIA / $total) * 100, 1) : 0;
    }

    private function getNombreMoyenSignesDocumentes()
    {
        $result = DB::table('consultations')
            ->join('consultation_symptomes', 'consultations.id', '=', 'consultation_symptomes.consultation_id')
            ->where('consultations.created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('COUNT(consultation_symptomes.id) / COUNT(DISTINCT consultations.id) as moyenne')
            ->first();

        return round($result->moyenne ?? 0, 1);
    }

    private function getTauxPrecisionDiagnostic()
    {
        // Basé sur les examens confirmatoires
        // Cette logique peut être ajustée selon votre modèle de données
        return 85.5; // Exemple statique à remplacer par logique réelle
    }

    private function getTauxRetourPatient48h()
    {
        $consultations = DB::table('consultations as c1')
            ->where('c1.created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $retours48h = DB::table('consultations as c1')
            ->join('consultations as c2', 'c1.patient_id', '=', 'c2.patient_id')
            ->whereRaw('c2.created_at BETWEEN c1.created_at AND DATE_ADD(c1.created_at, INTERVAL 48 HOUR)')
            ->where('c1.id', '!=', DB::raw('c2.id'))
            ->where('c1.created_at', '>=', Carbon::now()->subDays(30))
            ->distinct('c1.id')
            ->count();

        return $consultations > 0 ? round(($retours48h / $consultations) * 100, 1) : 0;
    }

    private function getTauxRetourPatient7j()
    {
        $consultations = DB::table('consultations as c1')
            ->where('c1.created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $retours7j = DB::table('consultations as c1')
            ->join('consultations as c2', 'c1.patient_id', '=', 'c2.patient_id')
            ->whereRaw('c2.created_at BETWEEN c1.created_at AND DATE_ADD(c1.created_at, INTERVAL 7 DAY)')
            ->where('c1.id', '!=', DB::raw('c2.id'))
            ->where('c1.created_at', '>=', Carbon::now()->subDays(30))
            ->distinct('c1.id')
            ->count();

        return $consultations > 0 ? round(($retours7j / $consultations) * 100, 1) : 0;
    }

    // ==================== MÉTHODES PRESCRIPTION PROTOCOLES ====================

    private function getTauxUtilisationProtocoles()
    {
        $total = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $avecProtocole = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('protocole_id')
            ->count();

        return $total > 0 ? round(($avecProtocole / $total) * 100, 1) : 0;
    }

    private function getTauxRespectIntegralProtocoles()
    {
        $avecProtocole = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('protocole_id')
            ->count();

        $respectes = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('protocole_id')
            ->where('protocole_modifie', false)
            ->count();

        return $avecProtocole > 0 ? round(($respectes / $avecProtocole) * 100, 1) : 0;
    }

    private function getTauxModificationProtocolesJustifiee()
    {
        $modifies = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->where('protocole_modifie', true)
            ->count();

        $justifies = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->where('protocole_modifie', true)
            ->whereNotNull('justification_modification')
            ->count();

        return $modifies > 0 ? round(($justifies / $modifies) * 100, 1) : 0;
    }

    private function getTauxPrescriptionLibreVsProtocole()
    {
        $total = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        $libre = DB::table('prescriptions')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNull('protocole_id')
            ->count();

        $protocole = $total - $libre;

        return [
            'libre' => $total > 0 ? round(($libre / $total) * 100, 1) : 0,
            'protocole' => $total > 0 ? round(($protocole / $total) * 100, 1) : 0,
        ];
    }

    private function getNombreMoyenMedicamentsOrdonnance()
    {
        $result = DB::table('prescriptions')
            ->join('prescription_details', 'prescriptions.id', '=', 'prescription_details.prescription_id')
            ->where('prescriptions.created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('COUNT(prescription_details.id) / COUNT(DISTINCT prescriptions.id) as moyenne')
            ->first();

        return round($result->moyenne ?? 0, 1);
    }

    // ==================== MÉTHODES ÉVOLUTIONS ====================

    private function getEvolutionTempsConsultation()
    {
        return DB::table('consultations')
            ->selectRaw('DATE(created_at) as date, AVG(TIMESTAMPDIFF(MINUTE, heure_debut, heure_fin)) as moyenne')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('heure_debut')
            ->whereNotNull('heure_fin')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn($item) => [
                'date' => $item->date,
                'valeur' => round($item->moyenne, 1)
            ]);
    }

    private function getEvolutionTauxDiagnostic()
    {
        return DB::table('consultations')
            ->selectRaw('DATE(created_at) as date,
                        (COUNT(CASE WHEN diagnostic IS NOT NULL AND diagnostic != "" THEN 1 END) / COUNT(*)) * 100 as taux')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn($item) => [
                'date' => $item->date,
                'valeur' => round($item->taux, 1)
            ]);
    }

    private function getEvolutionUtilisationProtocoles()
    {
        return DB::table('prescriptions')
            ->selectRaw('DATE(created_at) as date,
                        (COUNT(CASE WHEN protocole_id IS NOT NULL THEN 1 END) / COUNT(*)) * 100 as taux')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn($item) => [
                'date' => $item->date,
                'valeur' => round($item->taux, 1)
            ]);
    }
}
