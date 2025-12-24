<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

/**
 * Service pour générer le Compte de Résultat comptable OHADA
 * 
 * Document présentant les charges (classe 6) et produits (classe 7)
 * pour calculer le résultat net de l'entreprise (bénéfice ou perte).
 */
class CompteResultatService
{
    /**
     * Générer le Compte de Résultat
     * 
     * @param int $entreprise_id ID de l'entreprise
     * @param string $date_debut Date de début (format: Y-m-d)
     * @param string $date_fin Date de fin (format: Y-m-d)
     * @param int|null $niveau_detail Niveau de détail (1-5, défaut: 3)
     * @param bool $avec_soldes_nuls Inclure comptes sans mouvement (défaut: false)
     * @param string $format Format : 'simplifie' (défaut), 'detaille', 'fiscal'
     * @return array
     * @throws Exception
     */
    public function genererCompteResultat(
        int $entreprise_id,
        string $date_debut,
        string $date_fin,
        ?int $niveau_detail = 3,
        bool $avec_soldes_nuls = false,
        string $format = 'simplifie'
    ): array {
        try {
            // Valider les dates
            $dateDebut = Carbon::parse($date_debut)->startOfDay();
            $dateFin = Carbon::parse($date_fin)->endOfDay();
            
            if ($dateDebut->gt($dateFin)) {
                throw new Exception("La date de début doit être antérieure à la date de fin");
            }

            Log::info("Génération Compte de Résultat", [
                'entreprise_id' => $entreprise_id,
                'date_debut' => $dateDebut->format('Y-m-d'),
                'date_fin' => $dateFin->format('Y-m-d'),
                'niveau_detail' => $niveau_detail,
                'avec_soldes_nuls' => $avec_soldes_nuls,
                'format' => $format
            ]);

            // Charger l'entreprise
            $entreprise = Entreprise::findOrFail($entreprise_id);

            // ÉTAPE 1 : Calculer montants par compte (classe 6 et 7)
            $montantsComptes = $this->calculerMontantsParCompte($entreprise_id, $dateDebut, $dateFin, $niveau_detail, $avec_soldes_nuls);

            // ÉTAPE 2 : Séparer charges (classe 6) et produits (classe 7)
            $charges = $this->organiserCharges($montantsComptes['charges'], $niveau_detail, $avec_soldes_nuls);
            $produits = $this->organiserProduits($montantsComptes['produits'], $niveau_detail, $avec_soldes_nuls);

            // ÉTAPE 3 : Calculer totaux par catégorie
            $totalCharges = $this->calculerTotalCharges($charges);
            $totalProduits = $this->calculerTotalProduits($produits);

            // ÉTAPE 4 : Calculer résultats intermédiaires
            $resultats = $this->calculerResultats($charges, $produits, $totalCharges, $totalProduits);

            // ÉTAPE 5 : Valider cohérence
            $this->validerCohérence($totalCharges, $totalProduits, $resultats);

            Log::info("Compte de Résultat généré avec succès", [
                'entreprise_id' => $entreprise_id,
                'total_charges' => $totalCharges,
                'total_produits' => $totalProduits,
                'resultat_net' => $resultats['resultat_net']
            ]);

            return [
                'entreprise' => [
                    'id' => $entreprise->id,
                    'raison_sociale' => $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? 'Entreprise',
                ],
                'periode' => [
                    'date_debut' => $dateDebut->format('Y-m-d'),
                    'date_fin' => $dateFin->format('Y-m-d'),
                    'libelle' => $this->genererLibellePeriode($dateDebut, $dateFin)
                ],
                'charges' => $charges,
                'produits' => $produits,
                'resultats' => $resultats,
                'total_charges' => $totalCharges,
                'total_produits' => $totalProduits
            ];

        } catch (Exception $e) {
            Log::error("Erreur génération Compte de Résultat", [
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
     * Calculer montants par compte (classe 6 et 7)
     */
    private function calculerMontantsParCompte(
        int $entreprise_id,
        Carbon $dateDebut,
        Carbon $dateFin,
        ?int $niveau_detail,
        bool $avec_soldes_nuls
    ): array {
        // Récupérer tous les comptes classe 6 et 7
        $query = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->join('plan_comptable as plan', 'lec.compte_id', '=', 'plan.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->whereBetween('ec.date_comptable', [
                $dateDebut->format('Y-m-d'),
                $dateFin->format('Y-m-d')
            ])
            ->where(function ($q) {
                $q->where('plan.code', 'LIKE', '6%')
                  ->orWhere('plan.code', 'LIKE', '7%')
                  ->orWhere('plan.code_plan_comptable', 'LIKE', '6%')
                  ->orWhere('plan.code_plan_comptable', 'LIKE', '7%');
            })
            ->select(
                'lec.compte_id',
                'plan.code',
                'plan.code_plan_comptable',
                'plan.libelle',
                'plan.niveau',
                DB::raw('COALESCE(SUM(lec.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(lec.credit), 0) as total_credit')
            )
            ->groupBy('lec.compte_id', 'plan.code', 'plan.code_plan_comptable', 'plan.libelle', 'plan.niveau');

        // Filtrer par niveau si spécifié
        if ($niveau_detail !== null) {
            $query->where('plan.niveau', $niveau_detail);
        }

        $resultats = $query->get();

        $charges = [];
        $produits = [];

        foreach ($resultats as $row) {
            $numeroCompte = $row->code ?? $row->code_plan_comptable ?? '';
            $premierChiffre = substr($numeroCompte, 0, 1);

            if ($premierChiffre === '6') {
                // CHARGES : Montant = Débit - Crédit
                $montant = (float)$row->total_debit - (float)$row->total_credit;
                
                if ($montant != 0 || $avec_soldes_nuls) {
                    $charges[] = [
                        'compte_id' => $row->compte_id,
                        'numero_compte' => $numeroCompte,
                        'libelle' => $row->libelle ?? '-',
                        'montant' => round($montant, 2),
                        'total_debit' => round((float)$row->total_debit, 2),
                        'total_credit' => round((float)$row->total_credit, 2),
                        'niveau' => $row->niveau ?? 0
                    ];
                }
            } elseif ($premierChiffre === '7') {
                // PRODUITS : Montant = Crédit - Débit
                $montant = (float)$row->total_credit - (float)$row->total_debit;
                
                if ($montant != 0 || $avec_soldes_nuls) {
                    $produits[] = [
                        'compte_id' => $row->compte_id,
                        'numero_compte' => $numeroCompte,
                        'libelle' => $row->libelle ?? '-',
                        'montant' => round($montant, 2),
                        'total_debit' => round((float)$row->total_debit, 2),
                        'total_credit' => round((float)$row->total_credit, 2),
                        'niveau' => $row->niveau ?? 0
                    ];
                }
            }
        }

        return [
            'charges' => $charges,
            'produits' => $produits
        ];
    }

    /**
     * Organiser les charges par catégorie
     */
    private function organiserCharges(array $charges, ?int $niveau_detail, bool $avec_soldes_nuls): array
    {
        $structure = [
            'exploitation' => [],
            'financieres' => [],
            'hao' => []
        ];

        foreach ($charges as $charge) {
            $numero = $charge['numero_compte'];
            $sousCompte = substr($numero, 0, 2); // Ex: "60", "61", "67"
            $montant = $charge['montant'];

            // Filtrer soldes nuls si demandé
            if (!$avec_soldes_nuls && abs($montant) < 0.01) {
                continue;
            }

            // Catégoriser selon sous-compte OHADA
            if (in_array($sousCompte, ['60', '61', '62', '63', '64', '65'])) {
                // Charges d'exploitation
                $cle = $sousCompte . '_' . $this->getLibelleSousCompte($sousCompte);
                if (!isset($structure['exploitation'][$cle])) {
                    $structure['exploitation'][$cle] = [
                        'libelle' => $this->getLibelleSousCompte($sousCompte),
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['exploitation'][$cle]['montant'] += $montant;
                $structure['exploitation'][$cle]['details'][] = $charge;
            } elseif ($sousCompte === '66') {
                // Charges de personnel
                $cle = '66_personnel';
                if (!isset($structure['exploitation'][$cle])) {
                    $structure['exploitation'][$cle] = [
                        'libelle' => 'Charges de personnel',
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['exploitation'][$cle]['montant'] += $montant;
                $structure['exploitation'][$cle]['details'][] = $charge;
            } elseif ($sousCompte === '67') {
                // Charges financières
                $cle = '67_frais_financiers';
                if (!isset($structure['financieres'][$cle])) {
                    $structure['financieres'][$cle] = [
                        'libelle' => 'Frais financiers',
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['financieres'][$cle]['montant'] += $montant;
                $structure['financieres'][$cle]['details'][] = $charge;
            } elseif ($sousCompte === '68') {
                // Dotations amortissements/provisions
                $cle = '68_dotations';
                if (!isset($structure['exploitation'][$cle])) {
                    $structure['exploitation'][$cle] = [
                        'libelle' => 'Dotations amortissements/provisions',
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['exploitation'][$cle]['montant'] += $montant;
                $structure['exploitation'][$cle]['details'][] = $charge;
            } elseif ($sousCompte === '69') {
                // Charges HAO
                $cle = '69_charges_hao';
                if (!isset($structure['hao'][$cle])) {
                    $structure['hao'][$cle] = [
                        'libelle' => 'Charges HAO',
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['hao'][$cle]['montant'] += $montant;
                $structure['hao'][$cle]['details'][] = $charge;
            }
        }

        // Arrondir les montants
        foreach ($structure as $categorie => $items) {
            foreach ($items as $key => $item) {
                $structure[$categorie][$key]['montant'] = round($item['montant'], 2);
            }
        }

        return $structure;
    }

    /**
     * Organiser les produits par catégorie
     */
    private function organiserProduits(array $produits, ?int $niveau_detail, bool $avec_soldes_nuls): array
    {
        $structure = [
            'exploitation' => [],
            'financiers' => [],
            'hao' => []
        ];

        foreach ($produits as $produit) {
            $numero = $produit['numero_compte'];
            $sousCompte = substr($numero, 0, 2); // Ex: "70", "71", "77"
            $montant = $produit['montant'];

            // Filtrer soldes nuls si demandé
            if (!$avec_soldes_nuls && abs($montant) < 0.01) {
                continue;
            }

            // Catégoriser selon sous-compte OHADA
            if (in_array($sousCompte, ['70', '71', '72', '73', '75', '76', '78'])) {
                // Produits d'exploitation
                $cle = $sousCompte . '_' . $this->getLibelleSousCompte($sousCompte);
                if (!isset($structure['exploitation'][$cle])) {
                    $structure['exploitation'][$cle] = [
                        'libelle' => $this->getLibelleSousCompte($sousCompte),
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['exploitation'][$cle]['montant'] += $montant;
                $structure['exploitation'][$cle]['details'][] = $produit;
            } elseif ($sousCompte === '77') {
                // Produits financiers
                $cle = '77_revenus_financiers';
                if (!isset($structure['financiers'][$cle])) {
                    $structure['financiers'][$cle] = [
                        'libelle' => 'Revenus financiers',
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['financiers'][$cle]['montant'] += $montant;
                $structure['financiers'][$cle]['details'][] = $produit;
            } elseif ($sousCompte === '79') {
                // Produits HAO
                $cle = '79_produits_hao';
                if (!isset($structure['hao'][$cle])) {
                    $structure['hao'][$cle] = [
                        'libelle' => 'Produits HAO',
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['hao'][$cle]['montant'] += $montant;
                $structure['hao'][$cle]['details'][] = $produit;
            }
        }

        // Arrondir les montants
        foreach ($structure as $categorie => $items) {
            foreach ($items as $key => $item) {
                $structure[$categorie][$key]['montant'] = round($item['montant'], 2);
            }
        }

        return $structure;
    }

    /**
     * Obtenir le libellé d'un sous-compte OHADA
     */
    private function getLibelleSousCompte(string $sousCompte): string
    {
        $libelles = [
            '60' => 'Achats et variations stocks',
            '61' => 'Transports',
            '62' => 'Services extérieurs A',
            '63' => 'Services extérieurs B',
            '64' => 'Impôts et taxes',
            '65' => 'Autres charges',
            '66' => 'Charges de personnel',
            '67' => 'Frais financiers',
            '68' => 'Dotations amortissements/provisions',
            '69' => 'Charges HAO',
            '70' => 'Ventes',
            '71' => 'Subventions d\'exploitation',
            '72' => 'Production immobilisée',
            '73' => 'Variations stocks produits',
            '75' => 'Autres produits',
            '76' => 'Transferts de charges',
            '77' => 'Revenus financiers',
            '78' => 'Reprises provisions',
            '79' => 'Produits HAO'
        ];

        return $libelles[$sousCompte] ?? "Compte {$sousCompte}";
    }

    /**
     * Calculer total charges
     */
    private function calculerTotalCharges(array $charges): float
    {
        $total = 0;

        // Charges exploitation
        foreach ($charges['exploitation'] as $item) {
            $total += (float)$item['montant'];
        }

        // Charges financières
        foreach ($charges['financieres'] as $item) {
            $total += (float)$item['montant'];
        }

        // Charges HAO
        foreach ($charges['hao'] as $item) {
            $total += (float)$item['montant'];
        }

        return round($total, 2);
    }

    /**
     * Calculer total produits
     */
    private function calculerTotalProduits(array $produits): float
    {
        $total = 0;

        // Produits exploitation
        foreach ($produits['exploitation'] as $item) {
            $total += (float)$item['montant'];
        }

        // Produits financiers
        foreach ($produits['financiers'] as $item) {
            $total += (float)$item['montant'];
        }

        // Produits HAO
        foreach ($produits['hao'] as $item) {
            $total += (float)$item['montant'];
        }

        return round($total, 2);
    }

    /**
     * Calculer résultats intermédiaires
     */
    private function calculerResultats(array $charges, array $produits, float $totalCharges, float $totalProduits): array
    {
        // Résultat d'exploitation = Produits exploitation - Charges exploitation
        $totalProduitsExploitation = 0;
        foreach ($produits['exploitation'] as $item) {
            $totalProduitsExploitation += (float)$item['montant'];
        }

        $totalChargesExploitation = 0;
        foreach ($charges['exploitation'] as $item) {
            $totalChargesExploitation += (float)$item['montant'];
        }
        $resultatExploitation = round($totalProduitsExploitation - $totalChargesExploitation, 2);

        // Résultat financier = Produits financiers - Charges financières
        $totalProduitsFinanciers = 0;
        foreach ($produits['financiers'] as $item) {
            $totalProduitsFinanciers += (float)$item['montant'];
        }

        $totalChargesFinancieres = 0;
        foreach ($charges['financieres'] as $item) {
            $totalChargesFinancieres += (float)$item['montant'];
        }
        $resultatFinancier = round($totalProduitsFinanciers - $totalChargesFinancieres, 2);

        // Résultat HAO = Produits HAO - Charges HAO
        $totalProduitsHAO = 0;
        foreach ($produits['hao'] as $item) {
            $totalProduitsHAO += (float)$item['montant'];
        }

        $totalChargesHAO = 0;
        foreach ($charges['hao'] as $item) {
            $totalChargesHAO += (float)$item['montant'];
        }
        $resultatHAO = round($totalProduitsHAO - $totalChargesHAO, 2);

        // Résultat avant impôt
        $resultatAvantImpot = round($resultatExploitation + $resultatFinancier + $resultatHAO, 2);

        // Impôt sur résultat (calculer depuis compte 891 si disponible, sinon estimer 30%)
        // TODO: Récupérer depuis compte 891 si disponible
        $tauxImpot = 0.30; // 30% par défaut
        $impotSurResultat = round($resultatAvantImpot > 0 ? $resultatAvantImpot * $tauxImpot : 0, 2);

        // Résultat net
        $resultatNet = round($resultatAvantImpot - $impotSurResultat, 2);

        return [
            'resultat_exploitation' => $resultatExploitation,
            'resultat_financier' => $resultatFinancier,
            'resultat_hao' => $resultatHAO,
            'resultat_avant_impot' => $resultatAvantImpot,
            'impot_sur_resultat' => $impotSurResultat,
            'resultat_net' => $resultatNet,
            'type_resultat' => $resultatNet >= 0 ? 'benefice' : 'perte'
        ];
    }

    /**
     * Valider cohérence
     */
    private function validerCohérence(float $totalCharges, float $totalProduits, array $resultats): void
    {
        // Vérifier que résultat net = produits - charges
        $resultatCalcule = $totalProduits - $totalCharges;
        $ecart = abs($resultatCalcule - $resultats['resultat_net']);

        // Tolérance pour impôt sur résultat
        if ($ecart > 1000) { // Tolérance de 1000 FCFA pour l'impôt
            Log::warning("Écart dans calcul résultat net", [
                'resultat_calcule' => $resultatCalcule,
                'resultat_net' => $resultats['resultat_net'],
                'ecart' => $ecart
            ]);
        }
    }

    /**
     * Générer libellé période
     */
    private function genererLibellePeriode(Carbon $dateDebut, Carbon $dateFin): string
    {
        $anneeDebut = $dateDebut->format('Y');
        $anneeFin = $dateFin->format('Y');

        if ($anneeDebut === $anneeFin) {
            $moisDebut = $dateDebut->format('m');
            $moisFin = $dateFin->format('m');
            
            if ($moisDebut === '01' && $moisFin === '12') {
                return "Exercice {$anneeDebut}";
            }
            
            return "Période du " . $dateDebut->format('d/m/Y') . " au " . $dateFin->format('d/m/Y');
        }

        return "Période du " . $dateDebut->format('d/m/Y') . " au " . $dateFin->format('d/m/Y');
    }
}