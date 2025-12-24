<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

/**
 * Service pour générer la Balance Générale comptable OHADA
 * 
 * Document listant tous les comptes du plan comptable avec leurs mouvements
 * (total débit, total crédit) et soldes (débiteur ou créditeur) pour une période donnée.
 */
class BalanceGeneraleService
{
    /**
     * Générer la Balance Générale
     * 
     * @param int $entreprise_id ID de l'entreprise
     * @param string $date_debut Date de début (format: Y-m-d)
     * @param string $date_fin Date de fin (format: Y-m-d)
     * @param bool $avec_solde_nul Inclure comptes sans mouvement (défaut: false)
     * @param int|null $niveau_detail Niveau plan comptable à afficher (ex: 3 = comptes à 6 chiffres)
     * @return array ['comptes' => [...], 'totaux' => [...]]
     * @throws Exception
     */
    public function genererBalanceGenerale(
        int $entreprise_id,
        string $date_debut,
        string $date_fin,
        bool $avec_solde_nul = false,
        ?int $niveau_detail = null
    ): array {
        try {
            // Valider les dates
            $dateDebut = Carbon::parse($date_debut)->startOfDay();
            $dateFin = Carbon::parse($date_fin)->endOfDay();
            
            if ($dateDebut->gt($dateFin)) {
                throw new Exception("La date de début doit être antérieure à la date de fin");
            }

            Log::info("Génération Balance Générale", [
                'entreprise_id' => $entreprise_id,
                'date_debut' => $dateDebut->format('Y-m-d'),
                'date_fin' => $dateFin->format('Y-m-d'),
                'avec_solde_nul' => $avec_solde_nul,
                'niveau_detail' => $niveau_detail
            ]);

            // ÉTAPE 1 : Calculer solde initial (avant date_debut)
            // Pour chaque compte, calculer solde au date_debut - 1 jour
            $soldesInitiaux = $this->calculerSoldesInitiaux($entreprise_id, $dateDebut);

            // ÉTAPE 2 : Calculer mouvements période
            // Pour chaque compte, sur la période [date_debut, date_fin]
            $mouvementsPeriode = $this->calculerMouvementsPeriode($entreprise_id, $dateDebut, $dateFin);

            // ÉTAPE 3 : Fusionner et calculer soldes finaux
            $comptes = $this->fusionnerEtCalculerSoldesFinaux($soldesInitiaux, $mouvementsPeriode, $avec_solde_nul, $niveau_detail);

            // ÉTAPE 4 : Calculer totaux de contrôle
            $totaux = $this->calculerTotaux($comptes);

            // ÉTAPE 5 : Valider l'équilibre
            $this->validerEquilibre($totaux);

            Log::info("Balance Générale générée avec succès", [
                'entreprise_id' => $entreprise_id,
                'nombre_comptes' => count($comptes),
                'totaux' => $totaux
            ]);

            return [
                'comptes' => $comptes,
                'totaux' => $totaux,
                'periode' => [
                    'date_debut' => $dateDebut->format('Y-m-d'),
                    'date_fin' => $dateFin->format('Y-m-d')
                ]
            ];

        } catch (Exception $e) {
            Log::error("Erreur génération Balance Générale", [
                'entreprise_id' => $entreprise_id,
                'date_debut' => $date_debut,
                'date_fin' => $date_fin,
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Calculer les soldes initiaux (avant date_debut)
     * 
     * @param int $entreprise_id
     * @param Carbon $dateDebut
     * @return array ['compte_id' => ['debit' => float, 'credit' => float], ...]
     */
    private function calculerSoldesInitiaux(int $entreprise_id, Carbon $dateDebut): array
    {
        $soldes = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->where('ec.date_comptable', '<', $dateDebut->format('Y-m-d'))
            ->select(
                'lec.compte_id',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit')
            )
            ->groupBy('lec.compte_id')
            ->get()
            ->keyBy('compte_id')
            ->map(function ($item) {
                return [
                    'debit' => (float)$item->total_debit,
                    'credit' => (float)$item->total_credit
                ];
            })
            ->toArray();

        return $soldes;
    }

    /**
     * Calculer les mouvements sur la période
     * 
     * @param int $entreprise_id
     * @param Carbon $dateDebut
     * @param Carbon $dateFin
     * @return array ['compte_id' => ['debit' => float, 'credit' => float], ...]
     */
    private function calculerMouvementsPeriode(int $entreprise_id, Carbon $dateDebut, Carbon $dateFin): array
    {
        $mouvements = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [
                $dateDebut->format('Y-m-d'),
                $dateFin->format('Y-m-d')
            ])
            ->select(
                'lec.compte_id',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit')
            )
            ->groupBy('lec.compte_id')
            ->get()
            ->keyBy('compte_id')
            ->map(function ($item) {
                return [
                    'debit' => (float)$item->total_debit,
                    'credit' => (float)$item->total_credit
                ];
            })
            ->toArray();

        return $mouvements;
    }

    /**
     * Fusionner soldes initiaux et mouvements, calculer soldes finaux
     * 
     * @param array $soldesInitiaux
     * @param array $mouvementsPeriode
     * @param bool $avec_solde_nul
     * @param int|null $niveau_detail
     * @return array
     */
    private function fusionnerEtCalculerSoldesFinaux(
        array $soldesInitiaux,
        array $mouvementsPeriode,
        bool $avec_solde_nul,
        ?int $niveau_detail
    ): array {
        // Récupérer tous les comptes concernés
        $compteIds = array_unique(array_merge(
            array_keys($soldesInitiaux),
            array_keys($mouvementsPeriode)
        ));

        if (empty($compteIds)) {
            return [];
        }

        // Charger les comptes avec leurs informations
        $query = PlanComptableInstance::whereIn('id', $compteIds);
        
        // Filtrer par niveau si spécifié
        if ($niveau_detail !== null) {
            $query->where('niveau', $niveau_detail);
        }

        $comptes = $query->get()->keyBy('id');

        $result = [];

        foreach ($compteIds as $compteId) {
            $compte = $comptes->get($compteId);
            
            // Si filtre par niveau et compte non trouvé, ignorer
            if ($niveau_detail !== null && !$compte) {
                continue;
            }

            // Si compte non trouvé, récupérer depuis DB
            if (!$compte) {
                $compte = PlanComptableInstance::find($compteId);
                if (!$compte) {
                    continue;
                }
            }

            $soldeInitial = $soldesInitiaux[$compteId] ?? ['debit' => 0, 'credit' => 0];
            $mouvement = $mouvementsPeriode[$compteId] ?? ['debit' => 0, 'credit' => 0];

            // Calculer solde initial net
            $soldeInitialNet = (float)$soldeInitial['debit'] - (float)$soldeInitial['credit'];
            
            // Calculer solde final
            $soldeFinal = $soldeInitialNet + (float)$mouvement['debit'] - (float)$mouvement['credit'];

            // Déterminer solde initial (débit ou crédit)
            $soldeInitialDebit = $soldeInitialNet > 0 ? abs($soldeInitialNet) : 0;
            $soldeInitialCredit = $soldeInitialNet < 0 ? abs($soldeInitialNet) : 0;

            // Déterminer solde final (débit ou crédit)
            $soldeFinalDebit = $soldeFinal > 0 ? abs($soldeFinal) : 0;
            $soldeFinalCredit = $soldeFinal < 0 ? abs($soldeFinal) : 0;

            // Filtrer comptes sans mouvement si demandé
            if (!$avec_solde_nul) {
                $hasMouvement = 
                    $soldeInitialDebit > 0.01 || 
                    $soldeInitialCredit > 0.01 ||
                    $mouvement['debit'] > 0.01 ||
                    $mouvement['credit'] > 0.01 ||
                    $soldeFinalDebit > 0.01 ||
                    $soldeFinalCredit > 0.01;

                if (!$hasMouvement) {
                    continue;
                }
            }

            $result[] = [
                'compte_id' => $compte->id,
                'numero_compte' => $compte->code ?? $compte->code_plan_comptable ?? '-',
                'libelle' => $compte->libelle ?? '-',
                'solde_initial_debit' => round($soldeInitialDebit, 2),
                'solde_initial_credit' => round($soldeInitialCredit, 2),
                'mouvement_debit' => round((float)$mouvement['debit'], 2),
                'mouvement_credit' => round((float)$mouvement['credit'], 2),
                'solde_final_debit' => round($soldeFinalDebit, 2),
                'solde_final_credit' => round($soldeFinalCredit, 2)
            ];
        }

        // Trier par numéro de compte (ordre croissant)
        usort($result, function ($a, $b) {
            return strcmp($a['numero_compte'], $b['numero_compte']);
        });

        return $result;
    }

    /**
     * Calculer les totaux de contrôle
     * 
     * @param array $comptes
     * @return array
     */
    private function calculerTotaux(array $comptes): array
    {
        $totaux = [
            'total_solde_initial_debit' => 0,
            'total_solde_initial_credit' => 0,
            'total_mouvement_debit' => 0,
            'total_mouvement_credit' => 0,
            'total_solde_final_debit' => 0,
            'total_solde_final_credit' => 0
        ];

        foreach ($comptes as $compte) {
            $totaux['total_solde_initial_debit'] += (float)$compte['solde_initial_debit'];
            $totaux['total_solde_initial_credit'] += (float)$compte['solde_initial_credit'];
            $totaux['total_mouvement_debit'] += (float)$compte['mouvement_debit'];
            $totaux['total_mouvement_credit'] += (float)$compte['mouvement_credit'];
            $totaux['total_solde_final_debit'] += (float)$compte['solde_final_debit'];
            $totaux['total_solde_final_credit'] += (float)$compte['solde_final_credit'];
        }

        // Arrondir à 2 décimales
        foreach ($totaux as $key => $value) {
            $totaux[$key] = round($value, 2);
        }

        // Vérifier équilibre
        $totaux['est_equilibre'] = 
            abs($totaux['total_solde_initial_debit'] - $totaux['total_solde_initial_credit']) < 0.01 &&
            abs($totaux['total_mouvement_debit'] - $totaux['total_mouvement_credit']) < 0.01 &&
            abs($totaux['total_solde_final_debit'] - $totaux['total_solde_final_credit']) < 0.01;

        return $totaux;
    }

    /**
     * Valider l'équilibre de la balance
     * 
     * @param array $totaux
     * @throws Exception Si déséquilibre détecté
     */
    private function validerEquilibre(array $totaux): void
    {
        $ecartSoldeInitial = abs($totaux['total_solde_initial_debit'] - $totaux['total_solde_initial_credit']);
        $ecartMouvement = abs($totaux['total_mouvement_debit'] - $totaux['total_mouvement_credit']);
        $ecartSoldeFinal = abs($totaux['total_solde_final_debit'] - $totaux['total_solde_final_credit']);

        $seuil = 0.01; // Tolérance de 0.01 FCFA

        if ($ecartSoldeInitial > $seuil) {
            throw new Exception(
                "Déséquilibre dans les soldes initiaux : " .
                "Débit = " . number_format($totaux['total_solde_initial_debit'], 2, ',', ' ') . " FCFA, " .
                "Crédit = " . number_format($totaux['total_solde_initial_credit'], 2, ',', ' ') . " FCFA, " .
                "Écart = " . number_format($ecartSoldeInitial, 2, ',', ' ') . " FCFA"
            );
        }

        if ($ecartMouvement > $seuil) {
            throw new Exception(
                "Déséquilibre dans les mouvements : " .
                "Débit = " . number_format($totaux['total_mouvement_debit'], 2, ',', ' ') . " FCFA, " .
                "Crédit = " . number_format($totaux['total_mouvement_credit'], 2, ',', ' ') . " FCFA, " .
                "Écart = " . number_format($ecartMouvement, 2, ',', ' ') . " FCFA"
            );
        }

        if ($ecartSoldeFinal > $seuil) {
            throw new Exception(
                "Déséquilibre dans les soldes finaux : " .
                "Débit = " . number_format($totaux['total_solde_final_debit'], 2, ',', ' ') . " FCFA, " .
                "Crédit = " . number_format($totaux['total_solde_final_credit'], 2, ',', ' ') . " FCFA, " .
                "Écart = " . number_format($ecartSoldeFinal, 2, ',', ' ') . " FCFA"
            );
        }
    }
}