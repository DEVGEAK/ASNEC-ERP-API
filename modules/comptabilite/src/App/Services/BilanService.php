<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

/**
 * Service pour générer le Bilan comptable OHADA
 * 
 * Document présentant la situation patrimoniale de l'entreprise à une date donnée,
 * avec l'ACTIF (ce que l'entreprise possède) et le PASSIF (ce que l'entreprise doit)
 * en équilibre parfait.
 */
class BilanService
{
    /**
     * Générer le Bilan
     * 
     * @param int $entreprise_id ID de l'entreprise
     * @param string $date_cloture Date de clôture (format: Y-m-d)
     * @param bool $avec_soldes_nuls Inclure comptes sans solde (défaut: false)
     * @param int|null $niveau_detail Niveau de détail (1-5, défaut: 2)
     * @param string $format Format : 'simplifie' (défaut), 'detaille', 'fonctionnel'
     * @param bool $comparatif Afficher N-1 ? (défaut: false)
     * @return array
     * @throws Exception
     */
    public function genererBilan(
        int $entreprise_id,
        string $date_cloture,
        bool $avec_soldes_nuls = false,
        ?int $niveau_detail = 2,
        string $format = 'simplifie',
        bool $comparatif = false
    ): array {
        try {
            // Valider la date
            $dateCloture = Carbon::parse($date_cloture)->endOfDay();

            Log::info("Génération Bilan", [
                'entreprise_id' => $entreprise_id,
                'date_cloture' => $dateCloture->format('Y-m-d'),
                'niveau_detail' => $niveau_detail,
                'avec_soldes_nuls' => $avec_soldes_nuls,
                'format' => $format,
                'comparatif' => $comparatif
            ]);

            // Charger l'entreprise
            $entreprise = Entreprise::findOrFail($entreprise_id);

            // ÉTAPE 1 : Calculer soldes à la date de clôture
            $soldesComptes = $this->calculerSoldesDateCloture($entreprise_id, $dateCloture, $niveau_detail);

            // ÉTAPE 2 : Séparer Actif et Passif
            $actif = $this->organiserActif($soldesComptes['actif'], $niveau_detail, $avec_soldes_nuls);
            $passif = $this->organiserPassif($soldesComptes['passif'], $niveau_detail, $avec_soldes_nuls);

            // ÉTAPE 3 : Calculer totaux
            $totalActif = $this->calculerTotalActif($actif);
            $totalPassif = $this->calculerTotalPassif($passif);

            // Log pour diagnostic
            Log::info("Bilan - Totaux calculés", [
                'total_actif' => $totalActif,
                'total_passif' => $totalPassif,
                'nombre_comptes_actif' => count($soldesComptes['actif']),
                'nombre_comptes_passif' => count($soldesComptes['passif']),
                'avec_soldes_nuls' => $avec_soldes_nuls,
                'details_actif' => array_map(function($c) {
                    return [
                        'numero' => $c['numero_compte'],
                        'libelle' => $c['libelle'],
                        'solde_brut' => $c['solde_brut']
                    ];
                }, array_slice($soldesComptes['actif'], 0, 10))
            ]);

            // ÉTAPE 4 : Vérifier équilibre (OBLIGATOIRE)
            // On vérifie l'équilibre mais on ne bloque pas l'affichage pour permettre le diagnostic
            $equilibreValide = true;
            $messageEquilibre = null;
            $difference = abs($totalActif - $totalPassif);
            $seuil = 0.01; // Tolérance de 0.01 FCFA
            
            if ($difference > $seuil) {
                $equilibreValide = false;
                $messageEquilibre = "Le bilan n'est pas équilibré : " .
                    "ACTIF = " . number_format($totalActif, 2, ',', ' ') . " FCFA, " .
                    "PASSIF = " . number_format($totalPassif, 2, ',', ' ') . " FCFA, " .
                    "Écart = " . number_format($difference, 2, ',', ' ') . " FCFA. " .
                    "Veuillez vérifier les écritures comptables.";
                
                Log::warning("Bilan déséquilibré - Affichage autorisé pour diagnostic", [
                    'total_actif' => $totalActif,
                    'total_passif' => $totalPassif,
                    'difference' => $difference,
                    'message' => $messageEquilibre
                ]);
                // On continue sans bloquer pour permettre le diagnostic
            }

            // ÉTAPE 5 : Bilan comparatif N-1 si demandé
            $bilanN1 = null;
            if ($comparatif) {
                $dateClotureN1 = $dateCloture->copy()->subYear()->endOfDay();
                $soldesN1 = $this->calculerSoldesDateCloture($entreprise_id, $dateClotureN1, $niveau_detail);
                $bilanN1 = [
                    'actif' => $this->organiserActif($soldesN1['actif'], $niveau_detail, $avec_soldes_nuls),
                    'passif' => $this->organiserPassif($soldesN1['passif'], $niveau_detail, $avec_soldes_nuls),
                    'total_actif' => $this->calculerTotalActif($this->organiserActif($soldesN1['actif'], $niveau_detail, $avec_soldes_nuls)),
                    'total_passif' => $this->calculerTotalPassif($this->organiserPassif($soldesN1['passif'], $niveau_detail, $avec_soldes_nuls))
                ];
            }

            Log::info("Bilan généré avec succès", [
                'entreprise_id' => $entreprise_id,
                'total_actif' => $totalActif,
                'total_passif' => $totalPassif,
                'equilibre' => abs($totalActif - $totalPassif) < 0.01
            ]);

            return [
                'entreprise' => [
                    'id' => $entreprise->id,
                    'raison_sociale' => $entreprise->raison_sociale ?? $entreprise->nom_commercial ?? 'Entreprise',
                    'capital_social' => $entreprise->capital_social ?? 0
                ],
                'date_cloture' => $dateCloture->format('Y-m-d'),
                'exercice' => $this->genererLibelleExercice($dateCloture),
                'actif' => $actif,
                'passif' => $passif,
                'total_actif' => $totalActif,
                'total_passif' => $totalPassif,
                'equilibre' => [
                    'actif' => $totalActif,
                    'passif' => $totalPassif,
                    'difference' => round($totalActif - $totalPassif, 2),
                    'equilibre' => $equilibreValide && abs($totalActif - $totalPassif) < 0.01,
                    'avertissement' => $messageEquilibre
                ],
                'bilan_n1' => $bilanN1
            ];

        } catch (Exception $e) {
            Log::error("Erreur génération Bilan", [
                'entreprise_id' => $entreprise_id,
                'date_cloture' => $date_cloture,
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Calculer soldes à la date de clôture
     */
    private function calculerSoldesDateCloture(
        int $entreprise_id,
        Carbon $dateCloture,
        ?int $niveau_detail
    ): array {
        $query = DB::table('lignes_ecritures_comptables as lec')
            ->join('ecritures_comptables as ec', 'lec.ecriture_comptable_id', '=', 'ec.id')
            ->join('plan_comptable as plan', 'lec.compte_id', '=', 'plan.id')
            ->where('ec.entreprise_id', $entreprise_id)
            ->where('ec.statut', 'validee')
            ->where('ec.date_comptable', '<=', $dateCloture->format('Y-m-d'))
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->where('plan.code', 'LIKE', '1%')
                       ->orWhere('plan.code_plan_comptable', 'LIKE', '1%');
                })
                ->orWhere(function ($q2) {
                    $q2->where('plan.code', 'LIKE', '2%')
                       ->orWhere('plan.code_plan_comptable', 'LIKE', '2%');
                })
                ->orWhere(function ($q2) {
                    $q2->where('plan.code', 'LIKE', '3%')
                       ->orWhere('plan.code_plan_comptable', 'LIKE', '3%');
                })
                ->orWhere(function ($q2) {
                    $q2->where('plan.code', 'LIKE', '4%')
                       ->orWhere('plan.code_plan_comptable', 'LIKE', '4%');
                })
                ->orWhere(function ($q2) {
                    $q2->where('plan.code', 'LIKE', '5%')
                       ->orWhere('plan.code_plan_comptable', 'LIKE', '5%');
                });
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

        $actif = [];
        $passif = [];
        $amortissementsDepreciations = []; // Stocker séparément pour traitement ultérieur

        foreach ($resultats as $row) {
            $numeroCompte = $row->code ?? $row->code_plan_comptable ?? '';
            $premierChiffre = substr($numeroCompte, 0, 1);
            $deuxPremiers = substr($numeroCompte, 0, 2);
            
            $soldeBrut = (float)$row->total_debit - (float)$row->total_credit;
            $soldeDebiteur = $soldeBrut > 0 ? abs($soldeBrut) : 0;
            $soldeCrediteur = $soldeBrut < 0 ? abs($soldeBrut) : 0;

            $compte = [
                'compte_id' => $row->compte_id,
                'numero_compte' => $numeroCompte,
                'libelle' => $row->libelle ?? '-',
                'solde_brut' => round($soldeBrut, 2),
                'solde_debiteur' => round($soldeDebiteur, 2),
                'solde_crediteur' => round($soldeCrediteur, 2),
                'total_debit' => round((float)$row->total_debit, 2),
                'total_credit' => round((float)$row->total_credit, 2),
                'niveau' => $row->niveau ?? 0
            ];

            // Traiter séparément les comptes d'amortissements et dépréciations
            if (in_array($deuxPremiers, ['28', '29', '39', '49', '59'])) {
                $amortissementsDepreciations[] = $compte;
                continue; // Ne pas les ajouter à actif/passif maintenant
            }

            // Classer selon classe et nature du compte
            if ($premierChiffre === '2') {
                // ACTIF IMMOBILISÉ (classe 2)
                // Normalement solde débiteur, mais si créditeur c'est une anomalie à signaler
                $actif[] = $compte;
            } elseif ($premierChiffre === '3') {
                // ACTIF CIRCULANT - Stocks (classe 3)
                // Normalement solde débiteur, mais si créditeur c'est une anomalie à signaler
                $actif[] = $compte;
            } elseif ($premierChiffre === '4') {
                // Classe 4 : Tiers (peut être Actif ou Passif selon solde)
                if ($soldeBrut > 0) {
                    // Solde débiteur = ACTIF (créances)
                    $actif[] = $compte;
                } elseif ($soldeBrut < 0) {
                    // Solde créditeur = PASSIF (dettes)
                    $passif[] = $compte;
                }
            } elseif ($premierChiffre === '5') {
                // Classe 5 : Trésorerie (peut être Actif ou Passif selon solde)
                if ($soldeBrut > 0) {
                    // Solde débiteur = ACTIF (trésorerie positive)
                    $actif[] = $compte;
                } elseif ($soldeBrut < 0) {
                    // Solde créditeur = PASSIF (découverts)
                    $passif[] = $compte;
                }
            } elseif ($premierChiffre === '1') {
                // PASSIF - Capitaux propres et dettes financières (classe 1)
                $passif[] = $compte;
            }
        }

        // Traiter les amortissements et dépréciations
        foreach ($amortissementsDepreciations as $compte) {
            $numero = $compte['numero_compte'];
            $deuxPremiers = substr($numero, 0, 2);
            
            // Les amortissements/dépréciations ont un solde créditeur (négatif)
            $montant = abs($compte['solde_crediteur']);
            
            if (strlen($numero) >= 3) {
                $troisiemeChiffre = substr($numero, 2, 1);
                
                if ($deuxPremiers === '28') {
                    // Amortissements immobilisations → associer à 2X
                    $compteParent = '2' . $troisiemeChiffre;
                    // Stocker pour traitement dans organiserActif
                    $compte['compte_parent'] = $compteParent;
                    $compte['type'] = 'amortissement';
                    $actif[] = $compte; // Ajouter à actif pour traitement
                } elseif ($deuxPremiers === '29') {
                    // Dépréciations immobilisations → associer à 2X
                    $compteParent = '2' . $troisiemeChiffre;
                    $compte['compte_parent'] = $compteParent;
                    $compte['type'] = 'depreciation';
                    $actif[] = $compte;
                } elseif ($deuxPremiers === '39') {
                    // Dépréciations stocks → associer à 3X
                    $compteParent = '3' . $troisiemeChiffre;
                    $compte['compte_parent'] = $compteParent;
                    $compte['type'] = 'depreciation';
                    $actif[] = $compte;
                } elseif ($deuxPremiers === '49') {
                    // Dépréciations créances → associer à 4X
                    $compteParent = '4' . $troisiemeChiffre;
                    $compte['compte_parent'] = $compteParent;
                    $compte['type'] = 'depreciation';
                    $actif[] = $compte;
                } elseif ($deuxPremiers === '59') {
                    // Dépréciations trésorerie → associer à 5X
                    $compteParent = '5' . $troisiemeChiffre;
                    $compte['compte_parent'] = $compteParent;
                    $compte['type'] = 'depreciation';
                    $actif[] = $compte;
                }
            }
        }

        return [
            'actif' => $actif,
            'passif' => $passif
        ];
    }

    /**
     * Organiser l'Actif par catégories
     */
    private function organiserActif(array $actif, ?int $niveau_detail, bool $avec_soldes_nuls): array
    {
        $structure = [
            'immobilise' => [
                'libelle' => 'ACTIF IMMOBILISÉ',
                'details' => [],
                'total' => 0
            ],
            'circulant' => [
                'libelle' => 'ACTIF CIRCULANT',
                'details' => [],
                'total' => 0
            ],
            'tresorerie' => [
                'libelle' => 'TRÉSORERIE-ACTIF',
                'details' => [],
                'total' => 0
            ]
        ];

        // Comptes d'amortissements et dépréciations (à soustraire)
        $amortissements = [];
        $depreciations = [];

        foreach ($actif as $compte) {
            $numero = $compte['numero_compte'];
            $premierChiffre = substr($numero, 0, 1);
            $deuxPremiers = substr($numero, 0, 2);
            $solde = $compte['solde_brut'];

            // Filtrer soldes nuls si demandé
            if (!$avec_soldes_nuls && abs($solde) < 0.01) {
                continue;
            }

            // Gérer amortissements et dépréciations (déjà traités dans calculerSoldesDateCloture)
            if (isset($compte['type']) && ($compte['type'] === 'amortissement' || $compte['type'] === 'depreciation')) {
                $compteParent = $compte['compte_parent'] ?? '';
                // Les amortissements/dépréciations ont un solde créditeur (négatif)
                $montant = abs($compte['solde_crediteur']);
                
                if ($compte['type'] === 'amortissement') {
                    $amortissements[$compteParent] = ($amortissements[$compteParent] ?? 0) + $montant;
                } else {
                    $depreciations[$compteParent] = ($depreciations[$compteParent] ?? 0) + $montant;
                }
                continue; // Ne pas les traiter comme comptes normaux
            }

            // Classer par catégorie
            if ($premierChiffre === '2') {
                // ACTIF IMMOBILISÉ
                // Pour les comptes classe 2, on prend toujours la valeur absolue du solde
                // Si solde créditeur (anormal), on le signale mais on l'affiche quand même
                $cle = $this->getCleImmobilisation($deuxPremiers);
                if (!isset($structure['immobilise']['details'][$cle])) {
                    $structure['immobilise']['details'][$cle] = [
                        'libelle' => $this->getLibelleImmobilisation($deuxPremiers),
                        'valeur_brute' => 0,
                        'amortissements' => 0,
                        'depreciations' => 0,
                        'valeur_nette' => 0,
                        'details' => []
                    ];
                }
                // Utiliser le solde débiteur (positif) ou 0 si créditeur
                $valeurBrute = $solde > 0 ? $solde : 0;
                $structure['immobilise']['details'][$cle]['valeur_brute'] += $valeurBrute;
                $structure['immobilise']['details'][$cle]['details'][] = $compte;
            } elseif ($premierChiffre === '3') {
                // ACTIF CIRCULANT - Stocks
                // Pour les comptes classe 3, on prend toujours la valeur absolue du solde
                $cle = $this->getCleStock($deuxPremiers);
                if (!isset($structure['circulant']['details'][$cle])) {
                    $structure['circulant']['details'][$cle] = [
                        'libelle' => $this->getLibelleStock($deuxPremiers),
                        'valeur_brute' => 0,
                        'depreciations' => 0,
                        'valeur_nette' => 0,
                        'details' => []
                    ];
                }
                // Utiliser le solde débiteur (positif) ou 0 si créditeur
                $valeurBrute = $solde > 0 ? $solde : 0;
                $structure['circulant']['details'][$cle]['valeur_brute'] += $valeurBrute;
                $structure['circulant']['details'][$cle]['details'][] = $compte;
            } elseif ($premierChiffre === '4' && $solde > 0) {
                // ACTIF CIRCULANT - Créances
                $cle = $this->getCleCréance($deuxPremiers);
                if (!isset($structure['circulant']['details'][$cle])) {
                    $structure['circulant']['details'][$cle] = [
                        'libelle' => $this->getLibelleCréance($deuxPremiers),
                        'valeur_brute' => 0,
                        'depreciations' => 0,
                        'valeur_nette' => 0,
                        'details' => []
                    ];
                }
                $structure['circulant']['details'][$cle]['valeur_brute'] += abs($solde);
                $structure['circulant']['details'][$cle]['details'][] = $compte;
            } elseif ($premierChiffre === '5' && $solde > 0) {
                // TRÉSORERIE-ACTIF
                $cle = $this->getCleTresorerie($deuxPremiers);
                if (!isset($structure['tresorerie']['details'][$cle])) {
                    $structure['tresorerie']['details'][$cle] = [
                        'libelle' => $this->getLibelleTresorerie($deuxPremiers),
                        'valeur_nette' => 0,
                        'details' => []
                    ];
                }
                $structure['tresorerie']['details'][$cle]['valeur_nette'] += abs($solde);
                $structure['tresorerie']['details'][$cle]['details'][] = $compte;
            }
        }

        // Appliquer amortissements et dépréciations
        // Pour chaque détail, chercher les amortissements/dépréciations correspondants
        foreach ($structure['immobilise']['details'] as $cle => $item) {
            // Extraire le sous-compte depuis la clé (ex: "21_incorporelles" → "21")
            $sousCompte = substr($cle, 0, 2);
            $amort = $amortissements[$sousCompte] ?? 0;
            $deprec = $depreciations[$sousCompte] ?? 0;
            $structure['immobilise']['details'][$cle]['amortissements'] = round($amort, 2);
            $structure['immobilise']['details'][$cle]['depreciations'] = round($deprec, 2);
            $structure['immobilise']['details'][$cle]['valeur_nette'] = round($item['valeur_brute'] - $amort - $deprec, 2);
        }

        foreach ($structure['circulant']['details'] as $cle => $item) {
            // Extraire le sous-compte depuis la clé
            $sousCompte = substr($cle, 0, 2);
            $deprec = $depreciations[$sousCompte] ?? 0;
            $structure['circulant']['details'][$cle]['depreciations'] = round($deprec, 2);
            $structure['circulant']['details'][$cle]['valeur_nette'] = round($item['valeur_brute'] - $deprec, 2);
        }

        // Calculer totaux
        $structure['immobilise']['total'] = round(array_sum(array_column($structure['immobilise']['details'], 'valeur_nette')), 2);
        $structure['circulant']['total'] = round(array_sum(array_column($structure['circulant']['details'], 'valeur_nette')), 2);
        $structure['tresorerie']['total'] = round(array_sum(array_column($structure['tresorerie']['details'], 'valeur_nette')), 2);

        return $structure;
    }

    /**
     * Organiser le Passif par catégories
     */
    private function organiserPassif(array $passif, ?int $niveau_detail, bool $avec_soldes_nuls): array
    {
        $structure = [
            'capitaux_propres' => [
                'libelle' => 'CAPITAUX PROPRES',
                'details' => [],
                'total' => 0
            ],
            'dettes_financieres' => [
                'libelle' => 'DETTES FINANCIÈRES',
                'details' => [],
                'total' => 0
            ],
            'dettes_exploitation' => [
                'libelle' => 'DETTES D\'EXPLOITATION',
                'details' => [],
                'total' => 0
            ],
            'tresorerie' => [
                'libelle' => 'TRÉSORERIE-PASSIF',
                'details' => [],
                'total' => 0
            ]
        ];

        foreach ($passif as $compte) {
            $numero = $compte['numero_compte'];
            $premierChiffre = substr($numero, 0, 1);
            $deuxPremiers = substr($numero, 0, 2);
            $solde = abs($compte['solde_crediteur']);

            // Filtrer soldes nuls si demandé
            if (!$avec_soldes_nuls && $solde < 0.01) {
                continue;
            }

            // Classer par catégorie
            if ($premierChiffre === '1') {
                if (in_array($deuxPremiers, ['10', '11', '12', '13', '14', '15'])) {
                    // CAPITAUX PROPRES
                    $cle = $this->getCleCapitauxPropres($deuxPremiers);
                    if (!isset($structure['capitaux_propres']['details'][$cle])) {
                        $structure['capitaux_propres']['details'][$cle] = [
                            'libelle' => $this->getLibelleCapitauxPropres($deuxPremiers),
                            'montant' => 0,
                            'details' => []
                        ];
                    }
                    // Gérer comptes négatifs (109, 119, 129)
                    if (in_array($deuxPremiers, ['109', '119', '129'])) {
                        $structure['capitaux_propres']['details'][$cle]['montant'] -= $solde;
                    } else {
                        $structure['capitaux_propres']['details'][$cle]['montant'] += $solde;
                    }
                    $structure['capitaux_propres']['details'][$cle]['details'][] = $compte;
                } elseif (in_array($deuxPremiers, ['16', '17', '18'])) {
                    // DETTES FINANCIÈRES
                    $cle = $this->getCleDetteFinanciere($deuxPremiers);
                    if (!isset($structure['dettes_financieres']['details'][$cle])) {
                        $structure['dettes_financieres']['details'][$cle] = [
                            'libelle' => $this->getLibelleDetteFinanciere($deuxPremiers),
                            'montant' => 0,
                            'details' => []
                        ];
                    }
                    $structure['dettes_financieres']['details'][$cle]['montant'] += $solde;
                    $structure['dettes_financieres']['details'][$cle]['details'][] = $compte;
                }
            } elseif ($premierChiffre === '4' && $compte['solde_brut'] < 0) {
                // DETTES D'EXPLOITATION
                $cle = $this->getCleDetteExploitation($deuxPremiers);
                if (!isset($structure['dettes_exploitation']['details'][$cle])) {
                    $structure['dettes_exploitation']['details'][$cle] = [
                        'libelle' => $this->getLibelleDetteExploitation($deuxPremiers),
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['dettes_exploitation']['details'][$cle]['montant'] += $solde;
                $structure['dettes_exploitation']['details'][$cle]['details'][] = $compte;
            } elseif ($premierChiffre === '5' && $compte['solde_brut'] < 0) {
                // TRÉSORERIE-PASSIF
                $cle = $this->getCleTresoreriePassif($deuxPremiers);
                if (!isset($structure['tresorerie']['details'][$cle])) {
                    $structure['tresorerie']['details'][$cle] = [
                        'libelle' => $this->getLibelleTresoreriePassif($deuxPremiers),
                        'montant' => 0,
                        'details' => []
                    ];
                }
                $structure['tresorerie']['details'][$cle]['montant'] += $solde;
                $structure['tresorerie']['details'][$cle]['details'][] = $compte;
            }
        }

        // Arrondir les montants
        foreach ($structure as $categorie => $data) {
            foreach ($data['details'] as $key => $item) {
                $structure[$categorie]['details'][$key]['montant'] = round($item['montant'], 2);
            }
            $structure[$categorie]['total'] = round(array_sum(array_column($data['details'], 'montant')), 2);
        }

        return $structure;
    }

    /**
     * Calculer total Actif
     */
    private function calculerTotalActif(array $actif): float
    {
        return round(
            ($actif['immobilise']['total'] ?? 0) +
            ($actif['circulant']['total'] ?? 0) +
            ($actif['tresorerie']['total'] ?? 0),
            2
        );
    }

    /**
     * Calculer total Passif
     */
    private function calculerTotalPassif(array $passif): float
    {
        return round(
            ($passif['capitaux_propres']['total'] ?? 0) +
            ($passif['dettes_financieres']['total'] ?? 0) +
            ($passif['dettes_exploitation']['total'] ?? 0) +
            ($passif['tresorerie']['total'] ?? 0),
            2
        );
    }

    /**
     * Valider l'équilibre (OBLIGATOIRE)
     */
    private function validerEquilibre(float $totalActif, float $totalPassif): void
    {
        $difference = abs($totalActif - $totalPassif);
        $seuil = 0.01; // Tolérance de 0.01 FCFA

        if ($difference > $seuil) {
            // Si ACTIF = 0, c'est probablement un problème de données ou de filtrage
            // On log l'erreur mais on ne bloque pas pour permettre le diagnostic
            if ($totalActif == 0) {
                Log::error("Bilan déséquilibré avec ACTIF = 0", [
                    'total_actif' => $totalActif,
                    'total_passif' => $totalPassif,
                    'difference' => $difference,
                    'message' => 'Aucun compte ACTIF trouvé. Vérifiez : 1) Existence de comptes classe 2, 3, 4 (débiteurs), 5 (débiteurs) 2) Date de clôture 3) Option "Avec soldes nuls"'
                ]);
            }
            
            throw new Exception(
                "Le bilan n'est pas équilibré : " .
                "ACTIF = " . number_format($totalActif, 2, ',', ' ') . " FCFA, " .
                "PASSIF = " . number_format($totalPassif, 2, ',', ' ') . " FCFA, " .
                "Écart = " . number_format($difference, 2, ',', ' ') . " FCFA. " .
                ($totalActif == 0 
                    ? "Aucun compte ACTIF trouvé. Essayez avec l'option 'Avec soldes nuls' activée ou vérifiez les écritures comptables."
                    : "Veuillez vérifier les écritures comptables.")
            );
        }
    }

    /**
     * Méthodes helper pour les clés et libellés
     */
    private function getCleImmobilisation(string $sousCompte): string
    {
        $cles = [
            '20' => '20_charges_immobilisees',
            '21' => '21_incorporelles',
            '22' => '22_terrains',
            '23' => '23_batiments',
            '24' => '24_materiel',
            '25' => '25_avances',
            '26' => '26_participations',
            '27' => '27_immobilisations_financieres'
        ];
        return $cles[$sousCompte] ?? $sousCompte . '_immobilisation';
    }

    private function getLibelleImmobilisation(string $sousCompte): string
    {
        $libelles = [
            '20' => 'Charges immobilisées',
            '21' => 'Immobilisations incorporelles',
            '22' => 'Terrains',
            '23' => 'Bâtiments, installations techniques',
            '24' => 'Matériel',
            '25' => 'Avances et acomptes versés',
            '26' => 'Titres de participation',
            '27' => 'Autres immobilisations financières'
        ];
        return $libelles[$sousCompte] ?? "Immobilisation {$sousCompte}";
    }

    private function getCleStock(string $sousCompte): string
    {
        return '30_stocks';
    }

    private function getLibelleStock(string $sousCompte): string
    {
        $libelles = [
            '30' => 'Marchandises',
            '31' => 'Matières premières',
            '32' => 'Autres approvisionnements',
            '35' => 'Produits'
        ];
        return $libelles[$sousCompte] ?? 'Stocks';
    }

    private function getCleCréance(string $sousCompte): string
    {
        if ($sousCompte === '41') return '41_clients';
        if ($sousCompte === '44') return '44_etat';
        return '40_autres_creances';
    }

    private function getLibelleCréance(string $sousCompte): string
    {
        $libelles = [
            '40' => 'Fournisseurs débiteurs',
            '41' => 'Clients',
            '42' => 'Personnel débiteur',
            '43' => 'Organismes sociaux débiteurs',
            '44' => 'État (créances)',
            '45' => 'Autres débiteurs'
        ];
        return $libelles[$sousCompte] ?? 'Créances';
    }

    private function getCleTresorerie(string $sousCompte): string
    {
        if ($sousCompte === '52') return '52_banques';
        if ($sousCompte === '57') return '57_caisse';
        return '50_tresorerie';
    }

    private function getLibelleTresorerie(string $sousCompte): string
    {
        $libelles = [
            '50' => 'Titres de placement',
            '51' => 'Valeurs à encaisser',
            '52' => 'Banques',
            '53' => 'Établissements financiers',
            '57' => 'Caisse'
        ];
        return $libelles[$sousCompte] ?? 'Trésorerie';
    }

    private function getCleCapitauxPropres(string $sousCompte): string
    {
        if ($sousCompte === '10') return '10_capital_reserves';
        if ($sousCompte === '11') return '11_ran';
        if ($sousCompte === '12') return '12_resultat';
        return $sousCompte . '_capitaux';
    }

    private function getLibelleCapitauxPropres(string $sousCompte): string
    {
        $libelles = [
            '10' => 'Capital et réserves',
            '101' => 'Capital social',
            '104' => 'Primes liées au capital',
            '106' => 'Réserves',
            '11' => 'Report à nouveau',
            '110' => 'RAN créditeur',
            '12' => 'Résultat de l\'exercice',
            '121' => 'Bénéfice',
            '129' => 'Perte'
        ];
        return $libelles[$sousCompte] ?? 'Capitaux propres';
    }

    private function getCleDetteFinanciere(string $sousCompte): string
    {
        return '16_emprunts';
    }

    private function getLibelleDetteFinanciere(string $sousCompte): string
    {
        $libelles = [
            '16' => 'Emprunts et dettes assimilées',
            '17' => 'Dettes de location-acquisition',
            '18' => 'Dettes liées à des participations'
        ];
        return $libelles[$sousCompte] ?? 'Dettes financières';
    }

    private function getCleDetteExploitation(string $sousCompte): string
    {
        if ($sousCompte === '40') return '401_fournisseurs';
        if ($sousCompte === '42') return '422_personnel';
        if ($sousCompte === '43') return '43_organismes';
        if ($sousCompte === '44') return '44_etat';
        return '40_autres_dettes';
    }

    private function getLibelleDetteExploitation(string $sousCompte): string
    {
        $libelles = [
            '40' => 'Fournisseurs',
            '401' => 'Fournisseurs',
            '41' => 'Clients créditeurs',
            '42' => 'Personnel',
            '422' => 'Personnel (salaires à payer)',
            '43' => 'Organismes sociaux',
            '44' => 'État (dettes fiscales)',
            '45' => 'Autres créanciers'
        ];
        return $libelles[$sousCompte] ?? 'Dettes d\'exploitation';
    }

    private function getCleTresoreriePassif(string $sousCompte): string
    {
        return '56_decouvert';
    }

    private function getLibelleTresoreriePassif(string $sousCompte): string
    {
        $libelles = [
            '56' => 'Banques (découverts)',
            '59' => 'Provisions trésorerie'
        ];
        return $libelles[$sousCompte] ?? 'Trésorerie-Passif';
    }

    /**
     * Générer libellé exercice
     */
    private function genererLibelleExercice(Carbon $dateCloture): string
    {
        $annee = $dateCloture->format('Y');
        $mois = (int)$dateCloture->format('m');
        $jour = (int)$dateCloture->format('d');

        // Si date = 31/12, c'est un exercice complet
        if ($mois === 12 && $jour === 31) {
            return "Exercice {$annee}";
        }

        return "Situation au " . $dateCloture->format('d/m/Y');
    }
}