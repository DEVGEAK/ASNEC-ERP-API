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
 * Service pour générer le Grand Livre Général comptable OHADA
 * 
 * Document listant TOUS les mouvements comptables détaillés, ligne par ligne,
 * pour chaque compte sur une période donnée.
 */
class GrandLivreService
{
    /**
     * Générer le Grand Livre Général
     * 
     * @param int $entreprise_id ID de l'entreprise
     * @param string $date_debut Date de début (format: Y-m-d)
     * @param string $date_fin Date de fin (format: Y-m-d)
     * @param int|null $compte_id Filtrer un seul compte (optionnel)
     * @param array|null $comptes_ids Filtrer plusieurs comptes (optionnel)
     * @param int|null $classe_compte Filtrer par classe (1-8) (optionnel)
     * @param bool $avec_soldes_nuls Inclure comptes sans mouvement (défaut: false)
     * @param int|null $journal_id Filtrer par journal (optionnel)
     * @param string $tri Type de tri : 'date' (défaut) ou 'numero_piece'
     * @return array ['comptes' => [...], 'total_general' => [...]]
     * @throws Exception
     */
    public function genererGrandLivre(
        int $entreprise_id,
        string $date_debut,
        string $date_fin,
        ?int $compte_id = null,
        ?array $comptes_ids = null,
        ?int $classe_compte = null,
        bool $avec_soldes_nuls = false,
        ?int $journal_id = null,
        string $tri = 'date'
    ): array {
        try {
            // Valider les dates
            $dateDebut = Carbon::parse($date_debut)->startOfDay();
            $dateFin = Carbon::parse($date_fin)->endOfDay();
            
            if ($dateDebut->gt($dateFin)) {
                throw new Exception("La date de début doit être antérieure à la date de fin");
            }

            Log::info("Génération Grand Livre Général", [
                'entreprise_id' => $entreprise_id,
                'date_debut' => $dateDebut->format('Y-m-d'),
                'date_fin' => $dateFin->format('Y-m-d'),
                'compte_id' => $compte_id,
                'classe_compte' => $classe_compte,
                'avec_soldes_nuls' => $avec_soldes_nuls,
                'journal_id' => $journal_id,
                'tri' => $tri
            ]);

            // ÉTAPE 1 : Déterminer la liste des comptes à traiter
            $comptesIds = $this->determinerComptes($entreprise_id, $compte_id, $comptes_ids, $classe_compte);

            if (empty($comptesIds)) {
                return [
                    'comptes' => [],
                    'total_general' => [
                        'total_debit' => 0,
                        'total_credit' => 0
                    ],
                    'periode' => [
                        'date_debut' => $dateDebut->format('Y-m-d'),
                        'date_fin' => $dateFin->format('Y-m-d')
                    ]
                ];
            }

            // ÉTAPE 2 : Calculer soldes initiaux par compte
            $soldesInitiaux = $this->calculerSoldesInitiaux($entreprise_id, $comptesIds, $dateDebut);

            // ÉTAPE 3 : Récupérer toutes les lignes de la période
            $lignesPeriode = $this->recupererLignesPeriode(
                $entreprise_id,
                $comptesIds,
                $dateDebut,
                $dateFin,
                $journal_id,
                $tri
            );

            // ÉTAPE 4 : Calculer soldes cumulés et grouper par compte
            $comptesAvecLignes = $this->calculerSoldesCumulesEtGrouper(
                $comptesIds,
                $soldesInitiaux,
                $lignesPeriode,
                $avec_soldes_nuls
            );

            // ÉTAPE 5 : Calculer totaux généraux
            $totalGeneral = $this->calculerTotauxGeneraux($comptesAvecLignes);

            // ÉTAPE 6 : Valider l'équilibre (uniquement si aucun filtre par compte n'est appliqué)
            $filtreParCompteApplique = $compte_id !== null || 
                                      ($comptes_ids !== null && !empty($comptes_ids)) || 
                                      $classe_compte !== null;
            
            if (!$filtreParCompteApplique) {
                // Validation uniquement pour Grand Livre complet (tous les comptes)
                $this->validerEquilibre($totalGeneral);
            } else {
                // Log pour information (pas d'erreur, c'est normal avec filtre)
                Log::info("Grand Livre avec filtre par compte - Équilibre non validé (normal)", [
                    'entreprise_id' => $entreprise_id,
                    'compte_id' => $compte_id,
                    'classe_compte' => $classe_compte,
                    'total_debit' => $totalGeneral['total_debit'],
                    'total_credit' => $totalGeneral['total_credit'],
                    'ecart' => abs($totalGeneral['total_debit'] - $totalGeneral['total_credit'])
                ]);
            }

            Log::info("Grand Livre Général généré avec succès", [
                'entreprise_id' => $entreprise_id,
                'nombre_comptes' => count($comptesAvecLignes),
                'total_general' => $totalGeneral,
                'filtre_par_compte' => $filtreParCompteApplique
            ]);

            return [
                'comptes' => $comptesAvecLignes,
                'total_general' => $totalGeneral,
                'periode' => [
                    'date_debut' => $dateDebut->format('Y-m-d'),
                    'date_fin' => $dateFin->format('Y-m-d')
                ]
            ];

        } catch (Exception $e) {
            Log::error("Erreur génération Grand Livre Général", [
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
     * Déterminer la liste des comptes à traiter
     */
    private function determinerComptes(
        int $entreprise_id,
        ?int $compte_id,
        ?array $comptes_ids,
        ?int $classe_compte
    ): array {
        // Filtrer par compte unique
        if ($compte_id) {
            return [$compte_id];
        }

        // Filtrer par liste de comptes
        if ($comptes_ids && !empty($comptes_ids)) {
            return $comptes_ids;
        }

        $query = PlanComptableInstance::query();

        // Filtrer par classe (1-8) - La classe est déterminée par le premier chiffre du code
        if ($classe_compte) {
            // En OHADA, la classe est le premier chiffre du numéro de compte
            // Ex: Classe 4 = comptes commençant par 4 (411, 401, etc.)
            $query->where(function ($q) use ($classe_compte) {
                $q->where('code', 'LIKE', $classe_compte . '%')
                  ->orWhere('code_plan_comptable', 'LIKE', $classe_compte . '%');
            });
        }

        // Récupérer tous les comptes (ou filtrés par classe)
        return $query->pluck('id')->toArray();
    }

    /**
     * Calculer les soldes initiaux par compte (avant date_debut)
     */
    private function calculerSoldesInitiaux(int $entreprise_id, array $comptesIds, Carbon $dateDebut): array
    {
        $soldes = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->where('ec.date_comptable', '<', $dateDebut->format('Y-m-d'))
            ->whereIn('lec.compte_id', $comptesIds)
            ->select(
                'lec.compte_id',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit')
            )
            ->groupBy('lec.compte_id')
            ->get()
            ->keyBy('compte_id')
            ->map(function ($item) {
                $soldeNet = (float)$item->total_debit - (float)$item->total_credit;
                return [
                    'debit' => (float)$item->total_debit,
                    'credit' => (float)$item->total_credit,
                    'solde_net' => $soldeNet,
                    'solde_debiteur' => $soldeNet > 0 ? abs($soldeNet) : 0,
                    'solde_crediteur' => $soldeNet < 0 ? abs($soldeNet) : 0
                ];
            })
            ->toArray();

        // Initialiser à zéro les comptes sans mouvement
        foreach ($comptesIds as $compteId) {
            if (!isset($soldes[$compteId])) {
                $soldes[$compteId] = [
                    'debit' => 0,
                    'credit' => 0,
                    'solde_net' => 0,
                    'solde_debiteur' => 0,
                    'solde_crediteur' => 0
                ];
            }
        }

        return $soldes;
    }

    /**
     * Récupérer toutes les lignes de la période avec détails
     */
    private function recupererLignesPeriode(
        int $entreprise_id,
        array $comptesIds,
        Carbon $dateDebut,
        Carbon $dateFin,
        ?int $journal_id,
        string $tri
    ): array {
        $query = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->leftJoin('journaux_comptables as j', 'ec.journal_id', '=', 'j.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [
                $dateDebut->format('Y-m-d'),
                $dateFin->format('Y-m-d')
            ])
            ->whereIn('lec.compte_id', $comptesIds)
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
                'ec.date_comptable',
                'ec.numero as numero_ecriture',
                'ec.numero_piece',
                'ec.libelle as libelle_ecriture',
                'j.code as code_journal',
                'j.libelle as libelle_journal'
            );

        // Filtrer par journal si spécifié
        if ($journal_id) {
            $query->where('ec.journal_id', $journal_id);
        }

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
        array $comptesIds,
        array $soldesInitiaux,
        array $lignesPeriode,
        bool $avec_soldes_nuls
    ): array {
        // Charger les comptes
        $comptes = PlanComptableInstance::whereIn('id', $comptesIds)
            ->get()
            ->keyBy('id');

        $result = [];

        foreach ($comptesIds as $compteId) {
            $compte = $comptes->get($compteId);
            if (!$compte) {
                continue;
            }

            $soldeInitial = $soldesInitiaux[$compteId] ?? [
                'debit' => 0,
                'credit' => 0,
                'solde_net' => 0,
                'solde_debiteur' => 0,
                'solde_crediteur' => 0
            ];

            // Filtrer lignes pour ce compte
            $lignesCompte = array_filter($lignesPeriode, function ($ligne) use ($compteId) {
                return $ligne->compte_id == $compteId;
            });

            // Si pas de lignes et avec_soldes_nuls = false, exclure
            if (empty($lignesCompte) && !$avec_soldes_nuls) {
                // Vérifier si solde initial non nul
                if ($soldeInitial['solde_debiteur'] == 0 && $soldeInitial['solde_crediteur'] == 0) {
                    continue;
                }
            }

            // Calculer soldes cumulés ligne par ligne
            $soldeCumule = $soldeInitial['solde_net'];
            $lignesAvecSolde = [];
            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($lignesCompte as $ligne) {
                $debit = (float)$ligne->debit;
                $credit = (float)$ligne->credit;
                
                $totalDebit += $debit;
                $totalCredit += $credit;
                
                // Calculer solde cumulé
                $soldeCumule = $soldeCumule + $debit - $credit;

                // Déterminer solde débiteur/créditeur
                $soldeDebiteur = $soldeCumule > 0 ? abs($soldeCumule) : 0;
                $soldeCrediteur = $soldeCumule < 0 ? abs($soldeCumule) : 0;

                $lignesAvecSolde[] = [
                    'id' => $ligne->id,
                    'date' => $ligne->date_comptable,
                    'journal_code' => $ligne->code_journal ?? '-',
                    'journal_libelle' => $ligne->libelle_journal ?? '-',
                    'numero_piece' => $ligne->numero_piece ?? '-',
                    'numero_ecriture' => $ligne->numero_ecriture ?? '-',
                    'libelle' => $ligne->libelle_ligne ?? $ligne->libelle_ecriture ?? '-',
                    'reference' => $ligne->reference,
                    'debit' => round($debit, 2),
                    'credit' => round($credit, 2),
                    'solde_debiteur' => round($soldeDebiteur, 2),
                    'solde_crediteur' => round($soldeCrediteur, 2)
                ];
            }

            // Calculer solde final
            $soldeFinal = $soldeInitial['solde_net'] + $totalDebit - $totalCredit;
            $soldeFinalDebiteur = $soldeFinal > 0 ? abs($soldeFinal) : 0;
            $soldeFinalCrediteur = $soldeFinal < 0 ? abs($soldeFinal) : 0;

            $result[] = [
                'compte' => [
                    'id' => $compte->id,
                    'numero_compte' => $compte->code ?? $compte->code_plan_comptable ?? '-',
                    'libelle' => $compte->libelle ?? '-',
                    'solde_initial_debit' => round($soldeInitial['solde_debiteur'], 2),
                    'solde_initial_credit' => round($soldeInitial['solde_crediteur'], 2)
                ],
                'lignes' => $lignesAvecSolde,
                'totaux' => [
                    'total_debit' => round($totalDebit, 2),
                    'total_credit' => round($totalCredit, 2),
                    'solde_final_debit' => round($soldeFinalDebiteur, 2),
                    'solde_final_credit' => round($soldeFinalCrediteur, 2)
                ]
            ];
        }

        // Trier par numéro de compte
        usort($result, function ($a, $b) {
            return strcmp($a['compte']['numero_compte'], $b['compte']['numero_compte']);
        });

        return $result;
    }

    /**
     * Calculer totaux généraux
     */
    private function calculerTotauxGeneraux(array $comptesAvecLignes): array
    {
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($comptesAvecLignes as $compte) {
            $totalDebit += (float)$compte['totaux']['total_debit'];
            $totalCredit += (float)$compte['totaux']['total_credit'];
        }

        return [
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2)
        ];
    }

    /**
     * Valider l'équilibre
     */
    private function validerEquilibre(array $totalGeneral): void
    {
        $ecart = abs($totalGeneral['total_debit'] - $totalGeneral['total_credit']);
        $seuil = 0.01; // Tolérance de 0.01 FCFA

        if ($ecart > $seuil) {
            throw new Exception(
                "Déséquilibre dans le Grand Livre : " .
                "Débit = " . number_format($totalGeneral['total_debit'], 2, ',', ' ') . " FCFA, " .
                "Crédit = " . number_format($totalGeneral['total_credit'], 2, ',', ' ') . " FCFA, " .
                "Écart = " . number_format($ecart, 2, ',', ' ') . " FCFA"
            );
        }
    }
}