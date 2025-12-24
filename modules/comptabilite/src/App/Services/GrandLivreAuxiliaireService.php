<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

/**
 * Service pour générer le Grand Livre Auxiliaire OHADA
 * 
 * Document listant les mouvements détaillés, ligne par ligne, pour un compte spécifique
 * ou un groupe de comptes (ex: compte 411 Clients, compte 401 Fournisseurs, classe 4 Tiers)
 * sur une période donnée.
 */
class GrandLivreAuxiliaireService
{
    /**
     * Générer le Grand Livre Auxiliaire
     * 
     * @param int $entreprise_id ID de l'entreprise
     * @param string $date_debut Date de début (format: Y-m-d)
     * @param string $date_fin Date de fin (format: Y-m-d)
     * @param int|null $compte_id ID du compte spécifique (optionnel)
     * @param array|null $comptes_ids IDs de plusieurs comptes (optionnel)
     * @param string|null $classe_compte Classe de compte (1-8, optionnel)
     * @param string|null $numero_compte Numéro de compte (ex: "411", "401", optionnel)
     * @param bool $avec_soldes_nuls Inclure comptes sans mouvement (défaut: false)
     * @param string $tri Tri : 'date' (défaut) ou 'numero_piece'
     * @return array
     * @throws Exception
     */
    public function genererGrandLivreAuxiliaire(
        int $entreprise_id,
        string $date_debut,
        string $date_fin,
        ?int $compte_id = null,
        ?array $comptes_ids = null,
        ?string $classe_compte = null,
        ?string $numero_compte = null,
        bool $avec_soldes_nuls = false,
        string $tri = 'date'
    ): array {
        try {
            // Valider les dates
            $dateDebut = Carbon::parse($date_debut)->startOfDay();
            $dateFin = Carbon::parse($date_fin)->endOfDay();

            Log::info("Génération Grand Livre Auxiliaire", [
                'entreprise_id' => $entreprise_id,
                'date_debut' => $dateDebut->format('Y-m-d'),
                'date_fin' => $dateFin->format('Y-m-d'),
                'compte_id' => $compte_id,
                'comptes_ids' => $comptes_ids,
                'classe_compte' => $classe_compte,
                'numero_compte' => $numero_compte,
                'avec_soldes_nuls' => $avec_soldes_nuls,
                'tri' => $tri
            ]);

            // Charger l'entreprise
            $entreprise = Entreprise::findOrFail($entreprise_id);

            // ÉTAPE 1 : Déterminer les comptes à inclure
            $comptes = $this->determinerComptes(
                $entreprise_id,
                $compte_id,
                $comptes_ids,
                $classe_compte,
                $numero_compte
            );

            if (empty($comptes)) {
                throw new Exception("Aucun compte trouvé avec les critères spécifiés.");
            }

            // ÉTAPE 2 : Calculer soldes initiaux pour chaque compte
            $soldesInitiaux = $this->calculerSoldesInitiaux($entreprise_id, $comptes, $dateDebut);

            // ÉTAPE 3 : Récupérer toutes les lignes de la période
            $lignesPeriode = $this->recupererLignesPeriode(
                $entreprise_id,
                $comptes,
                $dateDebut,
                $dateFin,
                $tri
            );

            // ÉTAPE 4 : Calculer soldes cumulés et grouper par compte
            $grandLivreParCompte = $this->calculerSoldesCumulesEtGrouper(
                $comptes,
                $soldesInitiaux,
                $lignesPeriode,
                $avec_soldes_nuls
            );

            // ÉTAPE 5 : Calculer totaux généraux
            $totauxGeneraux = $this->calculerTotauxGeneraux($grandLivreParCompte);

            Log::info("Grand Livre Auxiliaire généré avec succès", [
                'entreprise_id' => $entreprise_id,
                'nombre_comptes' => count($grandLivreParCompte),
                'total_lignes' => array_sum(array_map(function($c) {
                    return count($c['lignes'] ?? []);
                }, $grandLivreParCompte))
            ]);

            return [
                'entreprise' => [
                    'id' => $entreprise->id,
                    'raison_sociale' => $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? 'Entreprise'
                ],
                'periode' => [
                    'date_debut' => $dateDebut->format('Y-m-d'),
                    'date_fin' => $dateFin->format('Y-m-d'),
                    'libelle' => $this->genererLibellePeriode($dateDebut, $dateFin)
                ],
                'filtres' => [
                    'compte_id' => $compte_id,
                    'comptes_ids' => $comptes_ids,
                    'classe_compte' => $classe_compte,
                    'numero_compte' => $numero_compte
                ],
                'comptes' => $grandLivreParCompte,
                'totaux_generaux' => $totauxGeneraux
            ];

        } catch (Exception $e) {
            Log::error("Erreur génération Grand Livre Auxiliaire", [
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
     * Déterminer les comptes à inclure selon les filtres
     */
    private function determinerComptes(
        int $entreprise_id,
        ?int $compte_id,
        ?array $comptes_ids,
        ?string $classe_compte,
        ?string $numero_compte
    ): array {
        $query = PlanComptableInstance::where('entreprise_id', $entreprise_id);

        // Filtre par compte spécifique
        if ($compte_id) {
            $query->where('id', $compte_id);
        }

        // Filtre par plusieurs comptes
        if ($comptes_ids && !empty($comptes_ids)) {
            $query->whereIn('id', $comptes_ids);
        }

        // Filtre par classe de compte
        if ($classe_compte) {
            $query->where(function ($q) use ($classe_compte) {
                $q->where('code', 'LIKE', $classe_compte . '%')
                  ->orWhere('code_plan_comptable', 'LIKE', $classe_compte . '%');
            });
        }

        // Filtre par numéro de compte
        if ($numero_compte) {
            $query->where(function ($q) use ($numero_compte) {
                $q->where('code', 'LIKE', $numero_compte . '%')
                  ->orWhere('code_plan_comptable', 'LIKE', $numero_compte . '%');
            });
        }

        return $query->orderBy('code')->get()->toArray();
    }

    /**
     * Calculer soldes initiaux (avant date_debut)
     */
    private function calculerSoldesInitiaux(
        int $entreprise_id,
        array $comptes,
        Carbon $dateDebut
    ): array {
        $compteIds = array_column($comptes, 'id');

        if (empty($compteIds)) {
            return [];
        }

        $resultats = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->where('ec.date_comptable', '<', $dateDebut->format('Y-m-d'))
            ->whereIn('lec.compte_id', $compteIds)
            ->select(
                'lec.compte_id',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit')
            )
            ->groupBy('lec.compte_id')
            ->get();

        $soldes = [];
        foreach ($resultats as $row) {
            $soldeBrut = (float)$row->total_debit - (float)$row->total_credit;
            $soldes[$row->compte_id] = [
                'solde_initial' => round($soldeBrut, 2),
                'solde_initial_debit' => $soldeBrut > 0 ? round(abs($soldeBrut), 2) : 0,
                'solde_initial_credit' => $soldeBrut < 0 ? round(abs($soldeBrut), 2) : 0
            ];
        }

        // Initialiser à 0 pour les comptes sans mouvement
        foreach ($comptes as $compte) {
            if (!isset($soldes[$compte['id']])) {
                $soldes[$compte['id']] = [
                    'solde_initial' => 0,
                    'solde_initial_debit' => 0,
                    'solde_initial_credit' => 0
                ];
            }
        }

        return $soldes;
    }

    /**
     * Récupérer toutes les lignes de la période
     */
    private function recupererLignesPeriode(
        int $entreprise_id,
        array $comptes,
        Carbon $dateDebut,
        Carbon $dateFin,
        string $tri
    ): array {
        $compteIds = array_column($comptes, 'id');

        if (empty($compteIds)) {
            return [];
        }

        $query = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->leftJoin('journaux_comptables as j', 'ec.journal_id', '=', 'j.id')
            ->leftJoin('tiers as t', 'ec.tiers_id', '=', 't.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [
                $dateDebut->format('Y-m-d'),
                $dateFin->format('Y-m-d')
            ])
            ->whereIn('lec.compte_id', $compteIds)
            ->select(
                'lec.id',
                'lec.compte_id',
                'lec.debit',
                'lec.credit',
                'lec.libelle as libelle_ligne',
                'lec.reference',
                'lec.date_ecriture',
                'lec.ordre',
                'ec.id as ecriture_id',
                'ec.numero as numero_ecriture',
                'ec.numero_piece',
                'ec.date_comptable',
                'ec.libelle as libelle_ecriture',
                'ec.type_ecriture',
                'j.code as code_journal',
                'j.libelle as libelle_journal',
                't.raison_sociale as tiers_nom'
            );

        // Tri
        if ($tri === 'numero_piece') {
            $query->orderBy('lec.compte_id')
                  ->orderBy('ec.numero_piece')
                  ->orderBy('ec.date_comptable')
                  ->orderBy('lec.ordre');
        } else {
            // Tri par date (défaut)
            $query->orderBy('lec.compte_id')
                  ->orderBy('ec.date_comptable')
                  ->orderBy('ec.numero')
                  ->orderBy('lec.ordre');
        }

        return $query->get()->toArray();
    }

    /**
     * Calculer soldes cumulés et grouper par compte
     */
    private function calculerSoldesCumulesEtGrouper(
        array $comptes,
        array $soldesInitiaux,
        array $lignesPeriode,
        bool $avec_soldes_nuls
    ): array {
        $grandLivreParCompte = [];

        foreach ($comptes as $compte) {
            $compteId = $compte['id'];
            $numeroCompte = $compte['code'] ?? $compte['code_plan_comptable'] ?? '';
            $libelleCompte = $compte['libelle'] ?? '-';

            // Solde initial
            $soldeInitial = $soldesInitiaux[$compteId]['solde_initial'] ?? 0;
            $soldeInitialDebit = $soldesInitiaux[$compteId]['solde_initial_debit'] ?? 0;
            $soldeInitialCredit = $soldesInitiaux[$compteId]['solde_initial_credit'] ?? 0;

            // Filtrer lignes pour ce compte
            $lignesCompte = array_filter($lignesPeriode, function($ligne) use ($compteId) {
                return $ligne->compte_id == $compteId;
            });

            // Si pas de mouvement et pas de solde initial, exclure si avec_soldes_nuls = false
            if (empty($lignesCompte) && abs($soldeInitial) < 0.01 && !$avec_soldes_nuls) {
                continue;
            }

            // Calculer soldes cumulés ligne par ligne
            $soldeCumule = $soldeInitial;
            $lignesAvecSolde = [];
            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($lignesCompte as $ligne) {
                $debit = (float)$ligne->debit;
                $credit = (float)$ligne->credit;
                
                $totalDebit += $debit;
                $totalCredit += $credit;
                
                $soldeCumule = $soldeCumule + $debit - $credit;

                $lignesAvecSolde[] = [
                    'id' => $ligne->id,
                    'date' => $ligne->date_comptable,
                    'date_ecriture' => $ligne->date_ecriture ?? $ligne->date_comptable,
                    'journal_code' => $ligne->code_journal ?? '-',
                    'journal_libelle' => $ligne->libelle_journal ?? '-',
                    'numero_piece' => $ligne->numero_piece ?? $ligne->numero_ecriture ?? '-',
                    'numero_ecriture' => $ligne->numero_ecriture ?? '-',
                    'libelle' => $ligne->libelle_ligne ?? $ligne->libelle_ecriture ?? '-',
                    'reference' => $ligne->reference ?? null,
                    'tiers_nom' => $ligne->tiers_nom ?? null,
                    'debit' => round($debit, 2),
                    'credit' => round($credit, 2),
                    'solde_cumule' => round($soldeCumule, 2),
                    'solde_debiteur' => $soldeCumule > 0 ? round(abs($soldeCumule), 2) : 0,
                    'solde_crediteur' => $soldeCumule < 0 ? round(abs($soldeCumule), 2) : 0,
                    'type_ecriture' => $ligne->type_ecriture ?? null
                ];
            }

            // Solde final
            $soldeFinal = $soldeCumule;
            $soldeFinalDebit = $soldeFinal > 0 ? round(abs($soldeFinal), 2) : 0;
            $soldeFinalCredit = $soldeFinal < 0 ? round(abs($soldeFinal), 2) : 0;

            $grandLivreParCompte[] = [
                'compte' => [
                    'id' => $compteId,
                    'numero_compte' => $numeroCompte,
                    'libelle' => $libelleCompte
                ],
                'solde_initial' => [
                    'solde' => round($soldeInitial, 2),
                    'solde_debiteur' => $soldeInitialDebit,
                    'solde_crediteur' => $soldeInitialCredit
                ],
                'lignes' => $lignesAvecSolde,
                'totaux' => [
                    'total_debit' => round($totalDebit, 2),
                    'total_credit' => round($totalCredit, 2),
                    'solde_final' => round($soldeFinal, 2),
                    'solde_final_debit' => $soldeFinalDebit,
                    'solde_final_credit' => $soldeFinalCredit
                ]
            ];
        }

        return $grandLivreParCompte;
    }

    /**
     * Calculer totaux généraux
     */
    private function calculerTotauxGeneraux(array $grandLivreParCompte): array
    {
        $totalDebitGeneral = 0;
        $totalCreditGeneral = 0;

        foreach ($grandLivreParCompte as $compte) {
            $totalDebitGeneral += $compte['totaux']['total_debit'] ?? 0;
            $totalCreditGeneral += $compte['totaux']['total_credit'] ?? 0;
        }

        return [
            'total_debit' => round($totalDebitGeneral, 2),
            'total_credit' => round($totalCreditGeneral, 2)
        ];
    }

    /**
     * Générer libellé période
     */
    private function genererLibellePeriode(Carbon $dateDebut, Carbon $dateFin): string
    {
        if ($dateDebut->format('Y-m-d') === $dateFin->format('Y-m-d')) {
            return "Au " . $dateDebut->format('d/m/Y');
        }

        return "Du " . $dateDebut->format('d/m/Y') . " au " . $dateFin->format('d/m/Y');
    }
}