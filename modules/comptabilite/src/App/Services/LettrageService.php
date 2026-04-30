<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ILettrageService;
use Asnec\Comptabilite\App\Models\Lettrage;
use Asnec\Comptabilite\App\Models\LettrageEcriture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LettrageService implements ILettrageService
{
    /**
     * Effectuer un lettrage automatique pour un tiers et un compte comptable
     */
    public function lettrerAutomatiquement(int $tiersId, int $compteComptableId): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer TOUTES les écritures non lettrées pour ce tiers et ce compte
            $ecritures = DB::table('ecritures_comptables')
                ->where('tiers_id', $tiersId)
                ->where('statut', 'validee')
                ->whereIn('statut_lettrage', ['non_lettre', 'partiel'])
                ->where('montant_non_lettre', '>', 0)
                ->orderBy('date_comptable', 'ASC')  // FIFO : plus ancien d'abord
                ->get();
            
            // Filtrer par compte_comptable_id via les lignes d'écriture et séparer débits/crédits en une seule passe
            $debits = collect();
            $credits = collect();
            $idsEcritures = $ecritures->pluck('id')->toArray();
            
            // Récupérer toutes les lignes d'écriture pour ces écritures et ce compte
            $lignesCompte = DB::table('lignes_ecritures_comptables')
                ->whereIn('ecriture_comptable_id', $idsEcritures)
                ->where('compte_id', $compteComptableId)
                ->where(function($query) {
                    $query->where('debit', '>', 0)
                          ->orWhere('credit', '>', 0);
                })
                ->get()
                ->keyBy('ecriture_comptable_id');
            
            // Séparer débits et crédits
            foreach ($ecritures as $ecriture) {
                $ligneCompte = $lignesCompte->get($ecriture->id);
                
                if ($ligneCompte) {
                    if ($ligneCompte->debit > 0) {
                        $debits->push($ecriture);
                    } elseif ($ligneCompte->credit > 0) {
                        $credits->push($ecriture);
                    }
                }
            }
            
            if ($debits->isEmpty() && $credits->isEmpty()) {
                return [
                    'success' => true,
                    'count' => 0,
                    'lettres' => [],
                    'message' => "Aucune écriture non lettrée trouvée pour ce tiers et ce compte"
                ];
            }
            
            $lettragesCrees = [];
            
            // PHASE A : Pour chaque débit, chercher crédit(s) correspondant(s) (1:1 et 1:N)
            foreach ($debits as $debitIndex => $debit) {
                if ($debit->montant_non_lettre == 0 || $debit->montant_non_lettre <= 0.01) continue;
                
                $montantALettrer = (float) $debit->montant_non_lettre;
                $creditsALettrer = [];
                
                // 3a. Chercher d'abord un crédit EXACT (même montant) - Lettrage 1:1
                $creditExact = $credits->first(function($c) use ($montantALettrer) {
                    return abs((float)$c->montant_non_lettre - $montantALettrer) < 0.01; // Tolérance de 0.01
                });
                
                if ($creditExact) {
                    // Lettrage 1:1 (simple)
                    $creditsALettrer[] = [
                        'id' => $creditExact->id,
                        'montant' => (float) $creditExact->montant_non_lettre,
                        'sens' => 'credit'
                    ];
                    
                    // Retirer ce crédit de la liste
                    $credits = $credits->reject(function($c) use ($creditExact) {
                        return $c->id == $creditExact->id;
                    })->values();
                    
                } else {
                    // 3b. Chercher plusieurs crédits pour atteindre le montant - Lettrage 1:N
                    $soldeRestant = $montantALettrer;

                    foreach ($credits as $creditIndex => $credit) {
                        if ($soldeRestant <= 0.01) break; // Tolérance
                        if ($credit->montant_non_lettre <= 0 || $credit->montant_non_lettre <= 0.01) continue;

                        $montantUtilise = min((float)$credit->montant_non_lettre, $soldeRestant);

                        $creditsALettrer[] = [
                            'id' => $credit->id,
                            'montant' => $montantUtilise,
                            'sens' => 'credit'
                        ];

                        $soldeRestant -= $montantUtilise;

                        // Mettre à jour le montant_non_lettre du crédit dans la collection
                        $credit->montant_non_lettre = (float)$credit->montant_non_lettre - $montantUtilise;

                        // Si crédit totalement utilisé, le retirer
                        if ($credit->montant_non_lettre <= 0.01) {
                            $credits = $credits->forget($creditIndex)->values();
                        }
                    }

                    // Lettrage partiel (style Odoo) : le débit n'est lettré que pour le montant réellement couvert
                    $montantALettrer = $montantALettrer - $soldeRestant;
                }

                // 4. Si on a trouvé des crédits, créer le lettrage
                if (!empty($creditsALettrer) && $montantALettrer > 0.01) {
                    $ecrituresALettrer = [
                        [
                            'id' => $debit->id,
                            'montant_a_lettrer' => $montantALettrer, // montant réellement couvert par les crédits
                            'sens' => 'debit'
                        ],
                        ...$creditsALettrer
                    ];

                    $resultat = $this->creerLettrage($tiersId, $compteComptableId, $ecrituresALettrer, Auth::id());

                    if ($resultat['success']) {
                        $lettragesCrees[] = $resultat['numero_lettre'];

                        // Mettre à jour le montant_non_lettre du débit dans la collection
                        $debit->montant_non_lettre = max(0, (float)$debit->montant_non_lettre - $montantALettrer);
                    }
                }
            }
            
            // PHASE B : Pour chaque crédit restant, chercher débit(s) correspondant(s) (N:1) ⭐ NOUVEAU
            foreach ($credits as $creditIndex => $credit) {
                if ($credit->montant_non_lettre == 0 || $credit->montant_non_lettre <= 0.01) continue;
                
                $montantALettrer = (float) $credit->montant_non_lettre;
                $debitsALettrer = [];
                $soldeRestant = $montantALettrer;
                
                // Chercher plusieurs débits pour atteindre le montant du crédit
                foreach ($debits as $debitIndex => $debit) {
                    if ($soldeRestant <= 0.01) break; // Tolérance
                    if ($debit->montant_non_lettre <= 0 || $debit->montant_non_lettre <= 0.01) continue;
                    
                    $montantUtilise = min((float)$debit->montant_non_lettre, $soldeRestant);
                    
                    $debitsALettrer[] = [
                        'id' => $debit->id,
                        'montant_a_lettrer' => $montantUtilise,
                        'sens' => 'debit'
                    ];
                    
                    $soldeRestant -= $montantUtilise;
                    
                    // Mettre à jour le montant_non_lettre du débit dans la collection
                    $debit->montant_non_lettre = (float)$debit->montant_non_lettre - $montantUtilise;
                    
                    // Si débit totalement utilisé, le retirer
                    if ($debit->montant_non_lettre <= 0.01) {
                        $debits = $debits->forget($debitIndex)->values();
                    }
                }
                
                // Si solde = 0 (tous les débits trouvés), créer le lettrage N:1
                if ($soldeRestant <= 0.01 && !empty($debitsALettrer)) {
                    $ecrituresALettrer = [
                        [
                            'id' => $credit->id,
                            'montant_a_lettrer' => $montantALettrer,
                            'sens' => 'credit'
                        ],
                        ...$debitsALettrer
                    ];
                    
                    $resultat = $this->creerLettrage($tiersId, $compteComptableId, $ecrituresALettrer, Auth::id());
                    
                    if ($resultat['success']) {
                        $lettragesCrees[] = $resultat['numero_lettre'];
                        
                        // Mettre à jour le montant_non_lettre du crédit dans la collection
                        $credit->montant_non_lettre = 0;
                    }
                }
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'count' => count($lettragesCrees),
                'lettres' => $lettragesCrees,
                'message' => count($lettragesCrees) . " lettrage(s) automatique(s) créé(s)"
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors du lettrage automatique', [
                'tiers_id' => $tiersId,
                'compte_comptable_id' => $compteComptableId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => "Erreur : " . $e->getMessage()
            ];
        }
    }
    
    /**
     * Effectuer un lettrage manuel avec sélection d'écritures
     * 
     * @param int $tiersId ID du tiers
     * @param int $compteComptableId ID du compte comptable
     * @param array $ecrituresIds Array d'IDs d'écritures à lettrer
     * @return array ['success' => bool, 'numero_lettre' => string|null, 'message' => string]
     */
    public function lettrerManuellement(int $tiersId, int $compteComptableId, array $ecrituresIds): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer les écritures sélectionnées
            $ecritures = EcritureComptable::whereIn('id', $ecrituresIds)
                ->where('tiers_id', $tiersId)
                ->where('statut', 'validee')
                ->whereIn('statut_lettrage', ['non_lettre', 'partiel'])
                ->where('montant_non_lettre', '>', 0)
                ->get();
            
            if ($ecritures->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'Aucune écriture valide trouvée pour le lettrage'
                ];
            }
            
            // 2. Filtrer par compte_comptable_id via les lignes d'écriture
            $idsEcritures = $ecritures->pluck('id')->toArray();
            
            $lignesCompte = DB::table('lignes_ecritures_comptables')
                ->whereIn('ecriture_comptable_id', $idsEcritures)
                ->where('compte_id', $compteComptableId)
                ->where(function($query) {
                    $query->where('debit', '>', 0)
                          ->orWhere('credit', '>', 0);
                })
                ->get()
                ->keyBy('ecriture_comptable_id');
            
            // 3. Séparer débits et crédits et préparer les données pour le lettrage
            $ecrituresALettrer = [];
            $montantDebitTotal = 0;
            $montantCreditTotal = 0;
            
            foreach ($ecritures as $ecriture) {
                $ligneCompte = $lignesCompte->get($ecriture->id);
                
                if (!$ligneCompte) {
                    continue; // Ignorer les écritures sans ligne pour ce compte
                }
                
                if ($ligneCompte->debit > 0) {
                    $montantALettrer = min((float)$ecriture->montant_non_lettre, (float)$ligneCompte->debit);
                    $ecrituresALettrer[] = [
                        'id' => $ecriture->id,
                        'montant_a_lettrer' => $montantALettrer,
                        'sens' => 'debit'
                    ];
                    $montantDebitTotal += $montantALettrer;
                } elseif ($ligneCompte->credit > 0) {
                    $montantALettrer = min((float)$ecriture->montant_non_lettre, (float)$ligneCompte->credit);
                    $ecrituresALettrer[] = [
                        'id' => $ecriture->id,
                        'montant' => $montantALettrer,
                        'sens' => 'credit'
                    ];
                    $montantCreditTotal += $montantALettrer;
                }
            }
            
            if (empty($ecrituresALettrer)) {
                return [
                    'success' => false,
                    'message' => 'Aucune écriture valide trouvée pour ce compte comptable'
                ];
            }
            
            // 4. Vérifier l'équilibre (débit = crédit)
            $solde = abs($montantDebitTotal - $montantCreditTotal);
            $tolerance = 0.01; // Tolérance d'arrondi
            
            if ($solde > $tolerance) {
                return [
                    'success' => false,
                    'message' => "Le lettrage n'est pas équilibré. Débit : " . number_format($montantDebitTotal, 2) . " FCFA, Crédit : " . number_format($montantCreditTotal, 2) . " FCFA, Solde : " . number_format($solde, 2) . " FCFA"
                ];
            }
            
            // 5. Créer le lettrage
            $resultat = $this->creerLettrage($tiersId, $compteComptableId, $ecrituresALettrer, Auth::id());
            
            if ($resultat['success']) {
                DB::commit();
                
                return [
                    'success' => true,
                    'numero_lettre' => $resultat['numero_lettre'],
                    'message' => "Lettrage manuel créé avec succès : " . $resultat['numero_lettre']
                ];
            } else {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'Erreur lors de la création du lettrage'
                ];
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors du lettrage manuel', [
                'tiers_id' => $tiersId,
                'compte_comptable_id' => $compteComptableId,
                'ecritures_ids' => $ecrituresIds,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => "Erreur : " . $e->getMessage()
            ];
        }
    }
    
    /**
     * Créer une lettre de lettrage
     * 
     * @param int $tiersId ID du tiers
     * @param int $compteComptableId ID du compte comptable
     * @param array $ecrituresALettrer Array d'écritures avec leurs montants et sens
     * @param int|null $userId ID de l'utilisateur
     * @return array ['success' => bool, 'numero_lettre' => string|null]
     */
    private function creerLettrage(int $tiersId, int $compteComptableId, array $ecrituresALettrer, ?int $userId = null): array
    {
        try {
            // Récupérer le tiers pour déterminer le type
            $tiers = \Asnec\Crm\App\Models\Tiers::find($tiersId);
            if (!$tiers) {
                throw new \Exception("Tiers introuvable : {$tiersId}");
            }
            
            $type = in_array($tiers->type, ['CLIENT', 'PROSPECT']) ? 'client' : 'fournisseur';
            
            // Récupérer l'entreprise depuis le tiers ou la première écriture
            $premiereEcriture = EcritureComptable::find($ecrituresALettrer[0]['id']);
            if (!$premiereEcriture) {
                throw new \Exception("Écriture introuvable : {$ecrituresALettrer[0]['id']}");
            }
            
            $entrepriseId = $premiereEcriture->entreprise_id;
            
            // Calculer les montants
            $montantDebit = 0;
            $montantCredit = 0;
            
            foreach ($ecrituresALettrer as $ecritureData) {
                if ($ecritureData['sens'] === 'debit') {
                    $montantDebit += $ecritureData['montant_a_lettrer'] ?? $ecritureData['montant'] ?? 0;
                } else {
                    $montantCredit += $ecritureData['montant'] ?? $ecritureData['montant_a_lettrer'] ?? 0;
                }
            }
            
            $montantTotal = max($montantDebit, $montantCredit);
            $solde = abs($montantDebit - $montantCredit);
            
            // Générer le numéro de lettre
            $numeroLettre = $this->genererNumeroLettre($entrepriseId);
            
            // Créer le lettrage
            $lettrage = Lettrage::create([
                'numero_lettre' => $numeroLettre,
                'entreprise_id' => $entrepriseId,
                'tiers_id' => $tiersId,
                'compte_comptable_id' => $compteComptableId,
                'type' => $type,
                'date_lettrage' => now()->format('Y-m-d'),
                'montant_total' => $montantTotal,
                'montant_debit' => $montantDebit,
                'montant_credit' => $montantCredit,
                'solde' => $solde,
                'statut' => 'brouillon',
                'created_by' => $userId,
            ]);
            
            // Créer les liens lettrage_ecritures et mettre à jour les écritures
            $dateLettrage = now();
            
            foreach ($ecrituresALettrer as $ecritureData) {
                $ecritureId = $ecritureData['id'];
                // Gérer les deux formats : montant_a_lettrer (pour débits) et montant (pour crédits)
                $montantLettre = $ecritureData['sens'] === 'debit' 
                    ? ($ecritureData['montant_a_lettrer'] ?? $ecritureData['montant'] ?? 0)
                    : ($ecritureData['montant'] ?? $ecritureData['montant_a_lettrer'] ?? 0);
                
                // Créer le lien lettrage_ecriture
                LettrageEcriture::create([
                    'lettrage_id' => $lettrage->id,
                    'ecriture_comptable_id' => $ecritureId,
                    'montant_lettre' => $montantLettre,
                    'sens' => $ecritureData['sens'],
                    'date_lettrage' => $dateLettrage,
                    'created_by' => $userId,
                ]);
                
                // Mettre à jour l'écriture comptable
                $ecriture = EcritureComptable::find($ecritureId);
                if ($ecriture) {
                    $nouveauMontantLettre = (float)$ecriture->montant_lettre + $montantLettre;
                    $nouveauMontantNonLettre = (float)$ecriture->montant_non_lettre - $montantLettre;
                    
                    // Déterminer le nouveau statut
                    $nouveauStatut = 'lettre';
                    if ($nouveauMontantNonLettre > 0.01) {
                        $nouveauStatut = 'partiel';
                    }
                    
                    $ecriture->update([
                        'montant_lettre' => $nouveauMontantLettre,
                        'montant_non_lettre' => max(0, $nouveauMontantNonLettre),
                        'statut_lettrage' => $nouveauStatut,
                        'date_lettrage' => $dateLettrage,
                    ]);
                }
            }
            
            return [
                'success' => true,
                'numero_lettre' => $numeroLettre
            ];
            
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du lettrage', [
                'tiers_id' => $tiersId,
                'compte_comptable_id' => $compteComptableId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'numero_lettre' => null
            ];
        }
    }
    
    /**
     * Générer le prochain numéro de lettre de lettrage
     * Format : A, B, C... Z, AA, AB... AZ, BA... ZZ, AAA...
     * 
     * @param int $entrepriseId ID de l'entreprise
     * @return string Numéro de lettre unique pour l'entreprise
     */
    private function genererNumeroLettre(int $entrepriseId): string
    {
        // 1. Récupérer la dernière lettre utilisée pour cette entreprise
        $dernierLettrage = Lettrage::where('entreprise_id', $entrepriseId)
            ->orderBy('id', 'desc')
            ->first();
        
        // 2. Si aucun lettrage, commencer par "A"
        if (!$dernierLettrage || !$dernierLettrage->numero_lettre) {
            return 'A';
        }
        
        $derniereLettre = $dernierLettrage->numero_lettre;
        
        // 3. Incrémenter la lettre
        return $this->incrementerLettre($derniereLettre);
    }
    
    /**
     * Incrémenter une lettre selon la logique alphabétique
     * A → B, Z → AA, AZ → BA, ZZ → AAA
     * 
     * @param string $lettre Lettre actuelle
     * @return string Lettre incrémentée
     */
    private function incrementerLettre(string $lettre): string
    {
        $lettre = strtoupper(trim($lettre));
        $longueur = strlen($lettre);
        $chars = str_split($lettre);
        
        // Parcourir de droite à gauche (comme pour incrémenter un nombre)
        for ($i = $longueur - 1; $i >= 0; $i--) {
            if ($chars[$i] === 'Z') {
                // Si on est à Z, on remet à A et on continue (report)
                $chars[$i] = 'A';
                
                // Si c'est le premier caractère qui déborde
                if ($i === 0) {
                    // Z → AA, ZZ → AAA, ZZZ → AAAA
                    return str_repeat('A', $longueur + 1);
                }
            } else {
                // Sinon, on incrémente simplement ce caractère
                $chars[$i] = chr(ord($chars[$i]) + 1);
                break;
            }
        }
        
        return implode('', $chars);
    }
    
    /**
     * Valider un lettrage
     * 
     * @param int $lettrageId ID du lettrage
     * @return array ['success' => bool, 'message' => string]
     */
    public function valider(int $lettrageId): array
    {
        DB::beginTransaction();
        
        try {
            $lettrage = Lettrage::find($lettrageId);
            
            if (!$lettrage) {
                return [
                    'success' => false,
                    'message' => 'Lettrage introuvable'
                ];
            }
            
            if ($lettrage->statut === 'valide') {
                return [
                    'success' => false,
                    'message' => 'Le lettrage est déjà validé'
                ];
            }
            
            if ($lettrage->statut === 'annule') {
                return [
                    'success' => false,
                    'message' => 'Impossible de valider un lettrage annulé'
                ];
            }
            
            // Vérifier l'équilibre
            if (abs($lettrage->solde) > 0.01) {
                return [
                    'success' => false,
                    'message' => 'Le lettrage n\'est pas équilibré. Impossible de valider.'
                ];
            }
            
            // Valider le lettrage
            $lettrage->update([
                'statut' => 'valide',
                'valide_par' => Auth::id(),
                'date_validation' => now(),
                'updated_by' => Auth::id(),
            ]);
            
            DB::commit();
            
            Log::info('Lettrage validé', [
                'lettrage_id' => $lettrageId,
                'numero_lettre' => $lettrage->numero_lettre,
                'valide_par' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'message' => "Lettrage {$lettrage->numero_lettre} validé avec succès"
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation du lettrage', [
                'lettrage_id' => $lettrageId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => "Erreur : " . $e->getMessage()
            ];
        }
    }
    
    /**
     * Dévalider un lettrage (retour en brouillon)
     * 
     * @param int $lettrageId ID du lettrage
     * @return array ['success' => bool, 'message' => string]
     */
    public function devalider(int $lettrageId): array
    {
        DB::beginTransaction();
        
        try {
            $lettrage = Lettrage::find($lettrageId);
            
            if (!$lettrage) {
                return [
                    'success' => false,
                    'message' => 'Lettrage introuvable'
                ];
            }
            
            if ($lettrage->statut !== 'valide') {
                return [
                    'success' => false,
                    'message' => 'Seuls les lettrages validés peuvent être dévalidés'
                ];
            }
            
            // Dévalider le lettrage
            $lettrage->update([
                'statut' => 'brouillon',
                'valide_par' => null,
                'date_validation' => null,
                'updated_by' => Auth::id(),
            ]);
            
            DB::commit();
            
            Log::info('Lettrage dévalidé', [
                'lettrage_id' => $lettrageId,
                'numero_lettre' => $lettrage->numero_lettre,
                'devalide_par' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'message' => "Lettrage {$lettrage->numero_lettre} dévalidé avec succès"
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la dévalidation du lettrage', [
                'lettrage_id' => $lettrageId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => "Erreur : " . $e->getMessage()
            ];
        }
    }
    
    /**
     * Délettrer (annuler un lettrage)
     * 
     * @param int $lettrageId ID du lettrage
     * @return array ['success' => bool, 'message' => string]
     */
    public function delettrer(int $lettrageId): array
    {
        DB::beginTransaction();
        
        try {
            $lettrage = Lettrage::with('lettrageEcritures')->find($lettrageId);
            
            if (!$lettrage) {
                return [
                    'success' => false,
                    'message' => 'Lettrage introuvable'
                ];
            }
            
            if ($lettrage->statut === 'valide') {
                return [
                    'success' => false,
                    'message' => 'Impossible de délettrer un lettrage validé. Veuillez d\'abord le dévalider.'
                ];
            }
            
            // Récupérer toutes les écritures liées à ce lettrage
            $lettrageEcritures = LettrageEcriture::where('lettrage_id', $lettrageId)->get();
            
            // Pour chaque écriture, remettre les montants à jour
            foreach ($lettrageEcritures as $lettrageEcriture) {
                $ecriture = EcritureComptable::find($lettrageEcriture->ecriture_comptable_id);
                
                if ($ecriture) {
                    // Retirer le montant lettré
                    $nouveauMontantLettre = max(0, (float)$ecriture->montant_lettre - (float)$lettrageEcriture->montant_lettre);
                    $nouveauMontantNonLettre = (float)$ecriture->montant_non_lettre + (float)$lettrageEcriture->montant_lettre;
                    
                    // Déterminer le nouveau statut
                    $nouveauStatut = 'non_lettre';
                    if ($nouveauMontantLettre > 0.01) {
                        $nouveauStatut = 'partiel';
                    }
                    
                    $ecriture->update([
                        'montant_lettre' => $nouveauMontantLettre,
                        'montant_non_lettre' => $nouveauMontantNonLettre,
                        'statut_lettrage' => $nouveauStatut,
                        'date_lettrage' => null,
                    ]);
                }
            }
            
            // Supprimer les liens lettrage_ecritures
            LettrageEcriture::where('lettrage_id', $lettrageId)->delete();
            
            // Annuler le lettrage
            $lettrage->update([
                'statut' => 'annule',
                'updated_by' => Auth::id(),
            ]);
            
            DB::commit();
            
            Log::info('Lettrage délettré', [
                'lettrage_id' => $lettrageId,
                'numero_lettre' => $lettrage->numero_lettre,
                'delettre_par' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'message' => "Lettrage {$lettrage->numero_lettre} délettré avec succès. Les écritures ont été remises à leur état initial."
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors du délettrage', [
                'lettrage_id' => $lettrageId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => "Erreur : " . $e->getMessage()
            ];
        }
    }
}
