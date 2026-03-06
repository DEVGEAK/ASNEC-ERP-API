<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IAcompteService;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\AcompteImputation;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Comptabilite\App\Services\CompteJournalService;
use Asnec\Crm\App\Models\Tiers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class AcompteService implements IAcompteService
{
    protected CompteTiersService $compteTiersService;
    protected CompteJournalService $compteJournalService;

    public function __construct(
        CompteTiersService $compteTiersService,
        CompteJournalService $compteJournalService
    ) {
        $this->compteTiersService = $compteTiersService;
        $this->compteJournalService = $compteJournalService;
    }

    /**
     * ========================================
     * ENREGISTREMENT DES ACOMPTES
     * ========================================
     */
    
    /**
     * Enregistrer un acompte CLIENT reçu
     * 
     * @param array $data [
     *   'entreprise_id' => int,
     *   'tiers_id' => int (client),
     *   'commande_id' => int|null,
     *   'montant' => float,
     *   'date_paiement' => date,
     *   'moyen_paiement_id' => int,
     *   'journal_id' => int (journal banque),
     *   'reference_externe' => string|null,
     *   'notes' => string|null,
     *   'type_paiement' => 'acompte'|'avance'
     * ]
     */
    public function enregistrerAcompteClient(array $data): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Validation
            $this->validerDonneesAcompte($data, 'client');
            
            // 2. Calculer le montant selon le type (fixe ou pourcentage)
            $montant = $this->calculerMontantAcompte($data);
            
            // 2.1. Valider que le montant ne dépasse pas le montant restant de la facture
            $factureId = $data['facture_id'] ?? null;
            if ($factureId) {
                $facture = Facture::find($factureId);
                if ($facture) {
                    $montantRestantFacture = (float)($facture->montant_restant ?? $facture->montant_ttc ?? $facture->montant_total ?? 0);
                    if ($montant > $montantRestantFacture) {
                        throw new Exception(
                            "Le montant de l'acompte (" . number_format($montant, 2, ',', ' ') . 
                            " FCFA) ne peut pas dépasser le montant restant de la facture (" . 
                            number_format($montantRestantFacture, 2, ',', ' ') . " FCFA)"
                        );
                    }
                }
            }
            
            // 3. Déterminer le journal_id (depuis moyen de paiement si non fourni)
            $journalId = $data['journal_id'] ?? null;
            $moyenPaiement = null;
            
            if (!$journalId && isset($data['moyen_paiement_id'])) {
                $moyenPaiement = \Asnec\Comptabilite\App\Models\MoyenPaiement::find($data['moyen_paiement_id']);
                
                Log::info("Récupération journal_id depuis moyen de paiement", [
                    'moyen_paiement_id' => $data['moyen_paiement_id'],
                    'moyen_paiement_trouve' => $moyenPaiement ? 'oui' : 'non',
                    'journal_id_moyen_paiement' => $moyenPaiement ? $moyenPaiement->journal_id : null,
                    'journal_id_raw' => $moyenPaiement ? $moyenPaiement->getRawOriginal('journal_id') : null
                ]);
                
                if ($moyenPaiement) {
                    // Utiliser getRawOriginal pour éviter le cast qui pourrait transformer null en 0
                    $journalIdRaw = $moyenPaiement->getRawOriginal('journal_id');
                    if ($journalIdRaw !== null && $journalIdRaw !== '') {
                        $journalId = (int) $journalIdRaw;
                    }
                }
            }
            
            if (!$journalId) {
                $moyenPaiementName = $moyenPaiement ? $moyenPaiement->name : 'ID ' . ($data['moyen_paiement_id'] ?? 'inconnu');
                Log::error("Journal_id manquant pour acompte client", [
                    'moyen_paiement_id' => $data['moyen_paiement_id'] ?? null,
                    'moyen_paiement_name' => $moyenPaiementName,
                    'journal_id_donne' => $data['journal_id'] ?? null
                ]);
                throw new Exception("Le moyen de paiement '{$moyenPaiementName}' n'a pas de journal comptable configuré. Veuillez configurer un journal sur ce moyen de paiement ou fournir un journal_id.");
            }
            
            // 4. Générer référence unique
            $reference = $this->genererReference('ACC-CLI');
            
            // 5. Valider facture_id si fourni
            $factureId = $data['facture_id'] ?? null;
            if ($factureId) {
                $facture = Facture::with('tiers')->find($factureId);
                if (!$facture) {
                    throw new Exception("Facture #{$factureId} introuvable");
                }
                // Vérifier que le tiers correspond
                if ($facture->tiers_id != $data['tiers_id']) {
                    throw new Exception("La facture ne correspond pas au tiers sélectionné");
                }
                // Vérifier le type de facture selon type_paiement
                $typePaiement = $data['type_paiement'] ?? 'acompte';
                if ($typePaiement === 'acompte' && $facture->type !== 'proforma') {
                    throw new Exception("Un acompte doit être lié à une facture de type 'proforma'");
                }
                // Une avance peut être liée à une proforma (paiement avant facturation) ou une facture
                // Vérifier que le tiers est bien un client
                if (!in_array($facture->tiers->type, ['CLIENT', 'PROSPECT'])) {
                    throw new Exception("La facture doit concerner un client");
                }
            }
            
            // 6. Créer le paiement (acompte)
            $acompte = Paiement::create([
                'ref' => $reference,
                'type' => 'entrant',
                'type_paiement' => $data['type_paiement'] ?? 'acompte',
                'tiers_id' => $data['tiers_id'],
                'facture_id' => $factureId,
                'commande_id' => null, // Plus utilisé, on utilise facture_id
                'montant' => $montant,
                'montant_impute' => 0.00,
                'montant_restant' => $montant,
                'montant_rembourse' => 0.00,
                'date_paiement' => $data['date_paiement'],
                'moyen_paiement_id' => $data['moyen_paiement_id'],
                'journal_id' => $journalId,
                'entreprise_id' => $data['entreprise_id'],
                'etat' => 'actif', // Statut 'actif' pour acompte disponible
                'mode' => $data['mode'] ?? 'NA',
                'note' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
            
            // 4. Créer l'écriture comptable
            // Mettre à jour $data avec le montant calculé et journal_id pour l'écriture
            $data['montant'] = $montant;
            $data['journal_id'] = $journalId;
            $ecriture = $this->creerEcritureAcompteClient($acompte, $data);
            
            // 5. Mettre à jour la facture si elle existe
            if ($factureId && $facture) {
                // Recharger la facture pour avoir les dernières valeurs
                $facture->refresh();
                
                $nouveauMontantPaye = (float)($facture->montant_paye ?? 0) + $montant;
                $montantTotalFacture = (float)($facture->montant_ttc ?? $facture->montant_total ?? 0);
                $nouveauMontantRestant = $montantTotalFacture - $nouveauMontantPaye;
                
                // Déterminer le nouvel état de paiement
                $nouvelEtatPaiement = 'non_paye';
                if ($nouveauMontantRestant <= 0.01) {
                    $nouvelEtatPaiement = 'paye';
                } elseif ($nouveauMontantPaye > 0) {
                    $nouvelEtatPaiement = 'partiel';
                }
                
                // Préparer les données de mise à jour
                $updateData = [
                    'montant_paye' => $nouveauMontantPaye,
                    'montant_restant' => max(0, $nouveauMontantRestant),
                    'etat_paiement' => $nouvelEtatPaiement,
                ];
                
                // Si le montant restant devient 0 et que la facture est une proforma, convertir en facture
                // Note: La validation interne reste inchangée et doit être faite manuellement via le bouton "Valider"
                if ($nouveauMontantRestant <= 0.01 && $facture->type === 'proforma') {
                    $updateData['type'] = 'facture';
                    
                    Log::info("🔄 Conversion proforma en facture après paiement complet", [
                        'facture_id' => $factureId,
                        'ancien_type' => 'proforma',
                        'nouveau_type' => 'facture',
                        'etat_validation_interne' => $facture->etat_validation_interne // Reste inchangé
                    ]);
                }
                
                $facture->update($updateData);
                
                Log::info("✅ Facture mise à jour après création acompte", [
                    'facture_id' => $factureId,
                    'montant_paye' => $nouveauMontantPaye,
                    'montant_restant' => $nouveauMontantRestant,
                    'etat_paiement' => $nouvelEtatPaiement,
                    'type_facture' => $facture->type
                ]);
                
                // Si la facture a été convertie en facture et est maintenant payée, générer les écritures comptables
                // NOTE IMPORTANTE : Pour les acomptes, on peut générer l'écriture comptable même si la facture
                // n'est pas validée (etat_validation_interne != 'valide_par_hierarchie'). La validation
                // interne n'est pas requise pour la génération d'écriture comptable lors du paiement par acompte.
                if ($nouveauMontantRestant <= 0.01 && $facture->type === 'facture') {
                    try {
                        // Vérifier qu'il n'existe pas déjà une écriture pour cette facture
                        $ecritureExistante = EcritureComptable::where('facture_id', $factureId)
                            ->where('type_ecriture', 'facture')
                            ->where('statut', '!=', 'annulee')
                            ->first();
                        
                        if (!$ecritureExistante) {
                            $ecritureService = app(FactureEcritureComptableService::class);
                            // Génération de l'écriture même si la facture n'est pas validée (spécifique aux acomptes)
                            $ecritureFacture = $ecritureService->genererEcritureComptable($facture->fresh());
                            
                            Log::info("✅ Écriture comptable générée automatiquement après conversion proforma (acompte)", [
                                'facture_id' => $factureId,
                                'ecriture_id' => $ecritureFacture->id,
                                'etat_validation_interne' => $facture->etat_validation_interne // Peut être 'brouillon'
                            ]);
                        } else {
                            Log::info("ℹ️ Écriture comptable déjà existante pour cette facture", [
                                'facture_id' => $factureId,
                                'ecriture_id' => $ecritureExistante->id
                            ]);
                        }
                    } catch (\Exception $e) {
                        // Logger l'erreur mais ne pas faire échouer la transaction
                        Log::error("❌ Erreur lors de la génération de l'écriture comptable après conversion", [
                            'facture_id' => $factureId,
                            'error' => $e->getMessage()
                        ]);
                        // Ne pas throw pour ne pas faire échouer la création de l'acompte
                    }
                }
            }
            
            DB::commit();
            
            Log::info("✅ Acompte client créé", [
                'acompte_id' => $acompte->id,
                'reference' => $reference,
                'montant' => $data['montant'],
                'ecriture_id' => $ecriture->id
            ]);
            
            return [
                'success' => true,
                'acompte_id' => $acompte->id,
                'reference' => $reference,
                'ecriture_id' => $ecriture->id,
                'message' => 'Acompte client enregistré avec succès'
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error("❌ Erreur enregistrement acompte client", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Enregistrer un acompte FOURNISSEUR versé
     */
    public function enregistrerAcompteFournisseur(array $data): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Validation
            $this->validerDonneesAcompte($data, 'fournisseur');
            
            // 2. Calculer le montant selon le type (fixe ou pourcentage)
            $montant = $this->calculerMontantAcompte($data);
            
            // 2.1. Valider que le montant ne dépasse pas le montant restant de la facture
            $factureId = $data['facture_id'] ?? null;
            if ($factureId) {
                $facture = Facture::find($factureId);
                if ($facture) {
                    $montantRestantFacture = (float)($facture->montant_restant ?? $facture->montant_ttc ?? $facture->montant_total ?? 0);
                    if ($montant > $montantRestantFacture) {
                        throw new Exception(
                            "Le montant de l'acompte (" . number_format($montant, 2, ',', ' ') . 
                            " FCFA) ne peut pas dépasser le montant restant de la facture (" . 
                            number_format($montantRestantFacture, 2, ',', ' ') . " FCFA)"
                        );
                    }
                }
            }
            
            // 3. Déterminer le journal_id (depuis moyen de paiement si non fourni)
            $journalId = $data['journal_id'] ?? null;
            $moyenPaiement = null;
            
            if (!$journalId && isset($data['moyen_paiement_id'])) {
                $moyenPaiement = \Asnec\Comptabilite\App\Models\MoyenPaiement::find($data['moyen_paiement_id']);
                
                Log::info("Récupération journal_id depuis moyen de paiement (fournisseur)", [
                    'moyen_paiement_id' => $data['moyen_paiement_id'],
                    'moyen_paiement_trouve' => $moyenPaiement ? 'oui' : 'non',
                    'journal_id_moyen_paiement' => $moyenPaiement ? $moyenPaiement->journal_id : null,
                    'journal_id_raw' => $moyenPaiement ? $moyenPaiement->getRawOriginal('journal_id') : null
                ]);
                
                if ($moyenPaiement) {
                    // Utiliser getRawOriginal pour éviter le cast qui pourrait transformer null en 0
                    $journalIdRaw = $moyenPaiement->getRawOriginal('journal_id');
                    if ($journalIdRaw !== null && $journalIdRaw !== '') {
                        $journalId = (int) $journalIdRaw;
                    }
                }
            }
            
            if (!$journalId) {
                $moyenPaiementName = $moyenPaiement ? $moyenPaiement->name : 'ID ' . ($data['moyen_paiement_id'] ?? 'inconnu');
                Log::error("Journal_id manquant pour acompte fournisseur", [
                    'moyen_paiement_id' => $data['moyen_paiement_id'] ?? null,
                    'moyen_paiement_name' => $moyenPaiementName,
                    'journal_id_donne' => $data['journal_id'] ?? null
                ]);
                throw new Exception("Le moyen de paiement '{$moyenPaiementName}' n'a pas de journal comptable configuré. Veuillez configurer un journal sur ce moyen de paiement ou fournir un journal_id.");
            }
            
            // 4. Générer référence unique
            $reference = $this->genererReference('ACC-FOUR');
            
            // 5. Valider facture_id si fourni
            $factureId = $data['facture_id'] ?? null;
            if ($factureId) {
                $facture = Facture::with('tiers')->find($factureId);
                if (!$facture) {
                    throw new Exception("Facture #{$factureId} introuvable");
                }
                // Vérifier que le tiers correspond
                if ($facture->tiers_id != $data['tiers_id']) {
                    throw new Exception("La facture ne correspond pas au tiers sélectionné");
                }
                // Vérifier le type de facture selon type_paiement
                $typePaiement = $data['type_paiement'] ?? 'acompte';
                if ($typePaiement === 'acompte' && $facture->type !== 'proforma') {
                    throw new Exception("Un acompte doit être lié à une facture de type 'proforma'");
                }
                // Une avance peut être liée à une proforma (paiement avant facturation) ou une facture
                // Vérifier que le tiers est bien un fournisseur
                if ($facture->tiers->type !== 'FOURNISSEUR') {
                    throw new Exception("La facture doit concerner un fournisseur");
                }
            }
            
            // 6. Créer le paiement (acompte)
            $acompte = Paiement::create([
                'ref' => $reference,
                'type' => 'sortant',
                'type_paiement' => $data['type_paiement'] ?? 'acompte',
                'tiers_id' => $data['tiers_id'],
                'facture_id' => $factureId,
                'commande_id' => null, // Plus utilisé, on utilise facture_id
                'montant' => $montant,
                'montant_impute' => 0.00,
                'montant_restant' => $montant,
                'montant_rembourse' => 0.00,
                'date_paiement' => $data['date_paiement'],
                'moyen_paiement_id' => $data['moyen_paiement_id'],
                'journal_id' => $journalId,
                'entreprise_id' => $data['entreprise_id'],
                'etat' => 'actif', // Statut 'actif' pour acompte disponible
                'mode' => $data['mode'] ?? 'NA',
                'note' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
            
            // 7. Créer l'écriture comptable
            // Mettre à jour $data avec le montant calculé et journal_id pour l'écriture
            $data['montant'] = $montant;
            $data['journal_id'] = $journalId;
            $ecriture = $this->creerEcritureAcompteFournisseur($acompte, $data);
            
            // 8. Mettre à jour la facture si elle existe
            if ($factureId && $facture) {
                // Recharger la facture pour avoir les dernières valeurs
                $facture->refresh();
                
                $nouveauMontantPaye = (float)($facture->montant_paye ?? 0) + $montant;
                $montantTotalFacture = (float)($facture->montant_ttc ?? $facture->montant_total ?? 0);
                $nouveauMontantRestant = $montantTotalFacture - $nouveauMontantPaye;
                
                // Déterminer le nouvel état de paiement
                $nouvelEtatPaiement = 'non_paye';
                if ($nouveauMontantRestant <= 0.01) {
                    $nouvelEtatPaiement = 'paye';
                } elseif ($nouveauMontantPaye > 0) {
                    $nouvelEtatPaiement = 'partiel';
                }
                
                // Préparer les données de mise à jour
                $updateData = [
                    'montant_paye' => $nouveauMontantPaye,
                    'montant_restant' => max(0, $nouveauMontantRestant),
                    'etat_paiement' => $nouvelEtatPaiement,
                ];
                
                // Si le montant restant devient 0 et que la facture est une proforma, convertir en facture
                // Note: La validation interne reste inchangée et doit être faite manuellement via le bouton "Valider"
                if ($nouveauMontantRestant <= 0.01 && $facture->type === 'proforma') {
                    $updateData['type'] = 'facture';
                    
                    Log::info("🔄 Conversion proforma en facture après paiement complet (fournisseur)", [
                        'facture_id' => $factureId,
                        'ancien_type' => 'proforma',
                        'nouveau_type' => 'facture',
                        'etat_validation_interne' => $facture->etat_validation_interne // Reste inchangé
                    ]);
                }
                
                $facture->update($updateData);
                
                Log::info("✅ Facture mise à jour après création acompte fournisseur", [
                    'facture_id' => $factureId,
                    'montant_paye' => $nouveauMontantPaye,
                    'montant_restant' => $nouveauMontantRestant,
                    'etat_paiement' => $nouvelEtatPaiement,
                    'type_facture' => $facture->type
                ]);
                
                // Si la facture a été convertie en facture et est maintenant payée, générer les écritures comptables
                // NOTE IMPORTANTE : Pour les acomptes, on peut générer l'écriture comptable même si la facture
                // n'est pas validée (etat_validation_interne != 'valide_par_hierarchie'). La validation
                // interne n'est pas requise pour la génération d'écriture comptable lors du paiement par acompte.
                if ($nouveauMontantRestant <= 0.01 && $facture->type === 'facture') {
                    try {
                        // Vérifier qu'il n'existe pas déjà une écriture pour cette facture
                        $ecritureExistante = EcritureComptable::where('facture_id', $factureId)
                            ->where('type_ecriture', 'facture')
                            ->where('statut', '!=', 'annulee')
                            ->first();
                        
                        if (!$ecritureExistante) {
                            $ecritureService = app(FactureEcritureComptableService::class);
                            // Génération de l'écriture même si la facture n'est pas validée (spécifique aux acomptes)
                            $ecritureFacture = $ecritureService->genererEcritureComptable($facture->fresh());
                            
                            Log::info("✅ Écriture comptable générée automatiquement après conversion proforma (acompte fournisseur)", [
                                'facture_id' => $factureId,
                                'ecriture_id' => $ecritureFacture->id,
                                'etat_validation_interne' => $facture->etat_validation_interne // Peut être 'brouillon'
                            ]);
                        } else {
                            Log::info("ℹ️ Écriture comptable déjà existante pour cette facture (fournisseur)", [
                                'facture_id' => $factureId,
                                'ecriture_id' => $ecritureExistante->id
                            ]);
                        }
                    } catch (\Exception $e) {
                        // Logger l'erreur mais ne pas faire échouer la transaction
                        Log::error("❌ Erreur lors de la génération de l'écriture comptable après conversion (fournisseur)", [
                            'facture_id' => $factureId,
                            'error' => $e->getMessage()
                        ]);
                        // Ne pas throw pour ne pas faire échouer la création de l'acompte
                    }
                }
            }
            
            DB::commit();
            
            Log::info("✅ Acompte fournisseur créé", [
                'acompte_id' => $acompte->id,
                'reference' => $reference,
                'montant' => $montant,
                'type_montant' => $data['type_montant'] ?? 'fixe',
                'journal_id' => $journalId,
                'ecriture_id' => $ecriture->id
            ]);
            
            return [
                'success' => true,
                'acompte_id' => $acompte->id,
                'reference' => $reference,
                'ecriture_id' => $ecriture->id,
                'message' => 'Acompte fournisseur enregistré avec succès'
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error("❌ Erreur enregistrement acompte fournisseur", [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * ========================================
     * IMPUTATION DES ACOMPTES
     * ========================================
     */
    
    /**
     * Imputer un acompte sur une facture
     * 
     * @param int $acompteId ID du paiement (type_paiement = 'acompte')
     * @param int $factureId ID de la facture
     * @param float|null $montantAMputer Montant à imputer (null = tout le solde)
     */
    public function imputerAcompte(int $acompteId, int $factureId, ?float $montantAMputer = null): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer acompte et facture
            $acompte = Paiement::with('tiers')->find($acompteId);
            $facture = Facture::with('tiers')->find($factureId);
            
            // 2. Validations
            if (!$acompte) {
                throw new Exception("Acompte #{$acompteId} introuvable");
            }
            
            if (!$facture) {
                throw new Exception("Facture #{$factureId} introuvable");
            }
            
            if (!in_array($acompte->type_paiement, ['acompte', 'avance'])) {
                throw new Exception("Le paiement #{$acompteId} n'est pas un acompte");
            }
            
            if ($acompte->tiers_id != $facture->tiers_id) {
                throw new Exception("L'acompte et la facture ne concernent pas le même tiers");
            }
            
            // Vérifier que le type correspond (client vs fournisseur)
            $tiers = $acompte->tiers;
            
            if ($acompte->type === 'entrant' && !in_array($tiers->type, ['CLIENT', 'PROSPECT'])) {
                throw new Exception("Acompte client ne peut être imputé sur facture fournisseur");
            }
            
            if ($acompte->type === 'sortant' && $tiers->type !== 'FOURNISSEUR') {
                throw new Exception("Acompte fournisseur ne peut être imputé sur facture client");
            }
            
            // Vérifier que la facture est du bon type
            if ($acompte->type === 'entrant' && !in_array($facture->tiers->type, ['CLIENT', 'PROSPECT'])) {
                throw new Exception("Acompte client ne peut être imputé sur facture fournisseur");
            }
            
            if ($acompte->type === 'sortant' && $facture->tiers->type !== 'FOURNISSEUR') {
                throw new Exception("Acompte fournisseur ne peut être imputé sur facture client");
            }
            
            // Vérifier qu'il n'existe pas déjà une imputation identique
            $existe = AcompteImputation::where('paiement_id', $acompteId)
                ->where('facture_id', $factureId)
                ->exists();
            
            if ($existe) {
                throw new Exception("Cet acompte a déjà été imputé sur cette facture");
            }
            
            // 3. Déterminer montant à imputer
            if ($montantAMputer === null) {
                // Imputer le minimum entre solde acompte et solde facture
                $montantAMputer = min(
                    (float)$acompte->montant_restant,
                    (float)$facture->montant_restant
                );
            }
            
            // 4. Vérifications montant
            if ($montantAMputer <= 0) {
                throw new Exception("Le montant à imputer doit être supérieur à 0");
            }
            
            if ($montantAMputer > (float)$acompte->montant_restant) {
                throw new Exception(
                    "Montant à imputer (" . number_format($montantAMputer, 2) . 
                    ") supérieur au solde de l'acompte (" . 
                    number_format($acompte->montant_restant, 2) . ")"
                );
            }
            
            if ($montantAMputer > (float)$facture->montant_restant) {
                throw new Exception(
                    "Montant à imputer (" . number_format($montantAMputer, 2) . 
                    ") supérieur au solde de la facture (" . 
                    number_format($facture->montant_restant, 2) . ")"
                );
            }
            
            // 5. Créer l'écriture d'imputation
            $ecriture = $this->creerEcritureImputation($acompte, $facture, $montantAMputer);
            
            // 6. Enregistrer l'imputation
            $imputation = AcompteImputation::create([
                'paiement_id' => $acompteId,
                'facture_id' => $factureId,
                'montant_impute' => $montantAMputer,
                'date_imputation' => now(),
                'ecriture_comptable_id' => $ecriture->id,
                'impute_par' => Auth::id(),
            ]);
            
            // 7. Mettre à jour l'acompte
            $nouveauMontantImpute = (float)$acompte->montant_impute + $montantAMputer;
            $nouveauMontantRestant = (float)$acompte->montant - $nouveauMontantImpute;
            
            // Déterminer le nouveau statut selon le montant restant
            $nouvelEtat = 'actif';
            if ($nouveauMontantRestant <= 0.01) {
                $nouvelEtat = 'impute'; // Totalement imputé
            } elseif ($nouveauMontantImpute > 0) {
                $nouvelEtat = 'partiel'; // Partiellement imputé
            }
            
            $acompte->update([
                'montant_impute' => $nouveauMontantImpute,
                'montant_restant' => $nouveauMontantRestant,
                'etat' => $nouvelEtat,
            ]);
            
            // 8. Mettre à jour la facture
            $nouveauMontantPayeFacture = (float)$facture->montant_paye + $montantAMputer;
            $nouveauMontantRestantFacture = (float)$facture->montant_ttc - $nouveauMontantPayeFacture;
            
            $nouvelEtatPaiement = 'non_paye';
            if ($nouveauMontantRestantFacture <= 0.01) {
                $nouvelEtatPaiement = 'paye';
            } elseif ($nouveauMontantPayeFacture > 0) {
                $nouvelEtatPaiement = 'partiel';
            }
            
            $facture->update([
                'montant_paye' => $nouveauMontantPayeFacture,
                'montant_restant' => $nouveauMontantRestantFacture,
                'etat_paiement' => $nouvelEtatPaiement,
            ]);
            
            DB::commit();
            
            Log::info("✅ Acompte imputé", [
                'acompte_id' => $acompteId,
                'facture_id' => $factureId,
                'montant_impute' => $montantAMputer,
                'solde_acompte_restant' => $nouveauMontantRestant,
                'solde_facture_restant' => $nouveauMontantRestantFacture,
                'ecriture_id' => $ecriture->id
            ]);
            
            return [
                'success' => true,
                'montant_impute' => $montantAMputer,
                'solde_acompte' => $nouveauMontantRestant,
                'solde_facture' => $nouveauMontantRestantFacture,
                'ecriture_id' => $ecriture->id,
                'message' => 'Acompte imputé avec succès sur la facture'
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error("❌ Erreur imputation acompte", [
                'acompte_id' => $acompteId,
                'facture_id' => $factureId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Annuler une imputation d'acompte
     */
    public function annulerImputation(int $imputationId): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer l'imputation
            $imputation = AcompteImputation::with(['paiement', 'facture'])->find($imputationId);
            
            if (!$imputation) {
                throw new Exception("Imputation #{$imputationId} introuvable");
            }
            
            $acompte = $imputation->paiement;
            $facture = $imputation->facture;
            
            // 2. Annuler l'écriture comptable
            if ($imputation->ecriture_comptable_id) {
                EcritureComptable::where('id', $imputation->ecriture_comptable_id)
                    ->update(['statut' => 'annulee']);
            }
            
            // 3. Remettre les montants
            $nouveauMontantRestant = (float)$acompte->montant_restant + (float)$imputation->montant_impute;
            $nouveauMontantImpute = (float)$acompte->montant_impute - (float)$imputation->montant_impute;
            
            // Déterminer le nouveau statut
            $nouvelEtat = 'actif';
            if ($nouveauMontantImpute > 0 && $nouveauMontantRestant > 0.01) {
                $nouvelEtat = 'partiel'; // Encore partiellement imputé
            } elseif ($nouveauMontantImpute <= 0.01) {
                $nouvelEtat = 'actif'; // Plus rien d'imputé, retour à actif
            }
            
            $acompte->update([
                'montant_impute' => $nouveauMontantImpute,
                'montant_restant' => $nouveauMontantRestant,
                'etat' => $nouvelEtat,
            ]);
            
            $facture->update([
                'montant_paye' => (float)$facture->montant_paye - (float)$imputation->montant_impute,
                'montant_restant' => (float)$facture->montant_restant + (float)$imputation->montant_impute,
                'etat_paiement' => ((float)$facture->montant_restant + (float)$imputation->montant_impute) >= (float)$facture->montant_ttc 
                    ? 'non_paye' 
                    : 'partiel',
            ]);
            
            // 4. Supprimer l'imputation
            $imputation->delete();
            
            DB::commit();
            
            Log::info("✅ Imputation annulée", ['imputation_id' => $imputationId]);
            
            return [
                'success' => true,
                'message' => 'Imputation annulée avec succès'
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error("❌ Erreur annulation imputation", [
                'imputation_id' => $imputationId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * ========================================
     * CONSULTATION
     * ========================================
     */
    
    /**
     * Liste des acomptes disponibles pour un tiers
     */
    public function getAcomptesDisponibles(int $tiersId, string $type = 'client'): array
    {
        $typePaiement = $type === 'client' ? 'entrant' : 'sortant';
        
        $acomptes = Paiement::where('tiers_id', $tiersId)
            ->where('type', $typePaiement)
            ->whereIn('type_paiement', ['acompte', 'avance'])
            ->where('montant_restant', '>', 0.01)
            ->where('etat', '!=', 'annule')
            ->orderBy('date_paiement', 'desc')
            ->get();
        
        return $acomptes->map(function($acompte) {
            return [
                'id' => $acompte->id,
                'reference' => $acompte->ref,
                'date_paiement' => $acompte->date_paiement,
                'montant_initial' => $acompte->montant,
                'montant_impute' => $acompte->montant_impute,
                'montant_disponible' => $acompte->montant_restant,
                'type' => $acompte->type_paiement
            ];
        })->toArray();
    }
    
    /**
     * Historique des imputations d'un acompte
     */
    public function getHistoriqueImputations(int $acompteId): array
    {
        return AcompteImputation::with('facture')
            ->where('paiement_id', $acompteId)
            ->orderBy('date_imputation', 'desc')
            ->get()
            ->map(function($imputation) {
                return [
                    'id' => $imputation->id,
                    'montant_impute' => $imputation->montant_impute,
                    'date_imputation' => $imputation->date_imputation,
                    'facture_numero' => $imputation->facture->numero_facture ?? null,
                    'facture_date' => $imputation->facture->date_facture ?? null,
                    'montant_facture' => $imputation->facture->montant_ttc ?? null,
                ];
            })
            ->toArray();
    }
    
    /**
     * Enregistrer une avance ET l'imputer immédiatement sur une facture existante.
     *
     * Génère 2 écritures :
     *   1. D 521 Banque / C 419 Clients créditeurs  (réception avance)
     *   2. D 419 Clients créditeurs / C 411 Client  (imputation sur facture)
     *
     * @param int   $factureId
     * @param array $data [entreprise_id, montant?, date_paiement, moyen_paiement_id, notes?]
     */
    public function payerFactureParAcompte(int $factureId, array $data): array
    {
        DB::beginTransaction();

        try {
            // 1. Charger et valider la facture
            $facture = Facture::with('tiers')->findOrFail($factureId);

            if ($facture->type !== 'facture') {
                throw new Exception("La facture doit être de type 'facture' (pas proforma)");
            }

            if ((float)($facture->montant_restant ?? 0) <= 0) {
                throw new Exception("Cette facture est déjà complètement payée");
            }

            // 2. Montant à payer (montant_restant par défaut)
            $montant = isset($data['montant']) && $data['montant'] > 0
                ? (float)$data['montant']
                : (float)($facture->montant_restant ?? $facture->montant_ttc ?? 0);

            if ($montant <= 0) {
                throw new Exception("Montant invalide");
            }

            $montantRestant = (float)($facture->montant_restant ?? $facture->montant_ttc ?? 0);
            if ($montant > $montantRestant + 0.01) {
                throw new Exception(
                    "Le montant (" . number_format($montant, 2) .
                    ") dépasse le solde restant de la facture (" . number_format($montantRestant, 2) . ")"
                );
            }

            // 3. Créer l'avance SANS facture_id pour éviter le double-comptage de montant_paye.
            //    L'imputation (étape 4) se chargera de mettre à jour montant_paye sur la facture.
            $acompteData = array_merge($data, [
                'tiers_id'       => $facture->tiers_id,
                'type_paiement'  => 'avance',
                'type_montant'   => 'fixe',
                'montant'        => $montant,
                'facture_id'     => null,
            ]);

            $isFournisseur = ($facture->tag ?? 'client') === 'fournisseur';
            $resultAcompte = $isFournisseur
                ? $this->enregistrerAcompteFournisseur($acompteData)
                : $this->enregistrerAcompteClient($acompteData);

            if (!$resultAcompte['success']) {
                throw new Exception($resultAcompte['message'] ?? "Erreur lors de la création de l'avance");
            }

            // 4. Imputer immédiatement sur la facture (D 419 / C 411 + maj montant_paye)
            $resultImputation = $this->imputerAcompte($resultAcompte['acompte_id'], $factureId, $montant);

            if (!$resultImputation['success']) {
                throw new Exception($resultImputation['message'] ?? "Erreur lors de l'imputation");
            }

            DB::commit();

            Log::info("✅ Facture payée par avance+imputation", [
                'facture_id'            => $factureId,
                'acompte_id'            => $resultAcompte['acompte_id'],
                'montant'               => $montant,
                'ecriture_avance_id'    => $resultAcompte['ecriture_id'],
                'ecriture_imputation_id'=> $resultImputation['ecriture_id'],
            ]);

            return [
                'success'                => true,
                'acompte_id'             => $resultAcompte['acompte_id'],
                'reference'              => $resultAcompte['reference'],
                'ecriture_acompte_id'    => $resultAcompte['ecriture_id'],
                'ecriture_imputation_id' => $resultImputation['ecriture_id'],
                'solde_facture'          => $resultImputation['solde_facture'],
                'message'                => 'Paiement enregistré et imputé avec succès',
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error("❌ Erreur payerFactureParAcompte", [
                'facture_id' => $factureId,
                'error'      => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage(),
            ];
        }
    }

    /**
     * ========================================
     * MÉTHODES PRIVÉES - ÉCRITURES COMPTABLES
     * ========================================
     */
    
    /**
     * Créer écriture comptable acompte CLIENT reçu
     * D 521 Banque / C 419 Clients créditeurs
     */
    private function creerEcritureAcompteClient(Paiement $acompte, array $data): EcritureComptable
    {
        // Récupérer les comptes depuis plan_comptable
        $journal = \Asnec\Comptabilite\App\Models\JournalComptable::findOrFail($acompte->journal_id);
        $compteBanqueId = $this->compteJournalService->resoudreCompteTresorerie($journal);
        $compte419Id = $this->getCompteParCode('419'); // Clients créditeurs
        
        $tiers = $acompte->tiers;
        
        // Créer l'écriture
        $ecriture = EcritureComptable::create([
            'identifiant' => 'EC-ACC-CLI-' . uniqid(),
            'numero' => 'ACC-CLI-' . $acompte->id,
            'numero_piece' => $acompte->ref ?? 'ACC-CLI-' . $acompte->id,
            'entreprise_id' => $data['entreprise_id'],
            'journal_id' => $data['journal_id'],
            'tiers_id' => $data['tiers_id'],
            'paiement_id' => $acompte->id,
            'type_ecriture' => 'paiement',
            'date_comptable' => $data['date_paiement'],
            'libelle' => "Acompte reçu - Client {$tiers->raison_sociale}",
            'total_debit' => $data['montant'],
            'total_credit' => $data['montant'],
            'ecart' => 0,
            'est_equilibree' => true,
            'statut' => 'validee',
            'montant_non_lettre' => $data['montant'], // Acompte peut être lettré avec l'imputation
            'statut_lettrage' => 'non_lettre',
        ]);
        
        // Ligne DÉBIT : Banque
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compteBanqueId,
            'numero_compte' => $this->getNumeroCompte($compteBanqueId),
            'debit' => $data['montant'],
            'credit' => 0,
            'libelle' => 'Acompte client reçu',
            'date_ecriture' => $data['date_paiement'],
            'ordre' => 1,
        ]);
        
        // Ligne CRÉDIT : 419 Clients créditeurs
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compte419Id,
            'numero_compte' => $this->getNumeroCompte($compte419Id),
            'debit' => 0,
            'credit' => $data['montant'],
            'libelle' => 'Acompte client reçu',
            'date_ecriture' => $data['date_paiement'],
            'ordre' => 2,
        ]);
        
        return $ecriture;
    }
    
    /**
     * Créer écriture comptable acompte FOURNISSEUR versé
     * D 409 Fournisseurs débiteurs / C 521 Banque
     */
    private function creerEcritureAcompteFournisseur(Paiement $acompte, array $data): EcritureComptable
    {
        $journal = \Asnec\Comptabilite\App\Models\JournalComptable::findOrFail($acompte->journal_id);
        $compteBanqueId = $this->compteJournalService->resoudreCompteTresorerie($journal);
        $compte409Id = $this->getCompteParCode('409'); // Fournisseurs débiteurs
        
        $tiers = $acompte->tiers;
        
        $ecriture = EcritureComptable::create([
            'identifiant' => 'EC-ACC-FOUR-' . uniqid(),
            'numero' => 'ACC-FOUR-' . $acompte->id,
            'numero_piece' => $acompte->ref ?? 'ACC-FOUR-' . $acompte->id,
            'entreprise_id' => $data['entreprise_id'],
            'journal_id' => $data['journal_id'],
            'tiers_id' => $data['tiers_id'],
            'paiement_id' => $acompte->id,
            'type_ecriture' => 'paiement',
            'date_comptable' => $data['date_paiement'],
            'libelle' => "Acompte versé - Fournisseur {$tiers->raison_sociale}",
            'total_debit' => $data['montant'],
            'total_credit' => $data['montant'],
            'ecart' => 0,
            'est_equilibree' => true,
            'statut' => 'validee',
            'montant_non_lettre' => $data['montant'],
            'statut_lettrage' => 'non_lettre',
        ]);
        
        // Ligne DÉBIT : 409 Fournisseurs débiteurs
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compte409Id,
            'numero_compte' => $this->getNumeroCompte($compte409Id),
            'debit' => $data['montant'],
            'credit' => 0,
            'libelle' => 'Acompte fournisseur versé',
            'date_ecriture' => $data['date_paiement'],
            'ordre' => 1,
        ]);
        
        // Ligne CRÉDIT : Banque
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compteBanqueId,
            'numero_compte' => $this->getNumeroCompte($compteBanqueId),
            'debit' => 0,
            'credit' => $data['montant'],
            'libelle' => 'Acompte fournisseur versé',
            'date_ecriture' => $data['date_paiement'],
            'ordre' => 2,
        ]);
        
        return $ecriture;
    }
    
    /**
     * Créer écriture d'imputation
     * CLIENT : D 419 Clients créditeurs / C 411 Clients
     * FOURNISSEUR : D 401 Fournisseurs / C 409 Fournisseurs débiteurs
     * 
     * Cette écriture peut être lettrée avec :
     * - L'écriture d'acompte (419/409)
     * - L'écriture de facture (411/401)
     */
    private function creerEcritureImputation(Paiement $acompte, Facture $facture, float $montant): EcritureComptable
    {
        // Journal OD (Opérations Diverses)
        $journalOd = \Asnec\Comptabilite\App\Models\JournalComptable::where('entreprise_id', $acompte->entreprise_id)
            ->where('type_journal', 'operations_diverses')
            ->where('actif', true)
            ->first();
        
        if (!$journalOd) {
            throw new Exception("Journal des opérations diverses introuvable pour l'entreprise");
        }
        
        $tiers = $acompte->tiers;
        $entreprise = \Asnec\Comptabilite\App\Models\Entreprise::findOrFail($acompte->entreprise_id);
        
        if ($acompte->type === 'entrant') {
            // CLIENT : D 419 / C 411
            $compteAcompteId = $this->getCompteParCode('419'); // Clients créditeurs (DÉBIT)
            // Résolution du compte client via le service centralisé
            try {
                $compteTiersId = $this->compteTiersService->resoudreCompteClient($tiers, $entreprise);
            } catch (Exception $e) {
                // Fallback sur compte par défaut 411 si le service échoue
                $compteTiersId = $this->getCompteParCode('411');
            }
            $libelle = "Imputation acompte {$acompte->ref} sur facture {$facture->numero_facture}";
        } else {
            // FOURNISSEUR : D 401 / C 409
            // Résolution du compte fournisseur via le service centralisé
            try {
                $compteTiersId = $this->compteTiersService->resoudreCompteFournisseur($tiers, $entreprise);
            } catch (Exception $e) {
                // Fallback sur compte par défaut 401 si le service échoue
                $compteTiersId = $this->getCompteParCode('401');
            }
            $compteAcompteId = $this->getCompteParCode('409'); // Fournisseurs débiteurs (CRÉDIT)
            $libelle = "Imputation acompte {$acompte->ref} sur facture {$facture->numero_facture}";
        }
        
        // Créer l'écriture
        $ecriture = EcritureComptable::create([
            'identifiant' => 'EC-IMP-' . uniqid(),
            'numero' => 'IMP-' . $acompte->ref,
            'numero_piece' => $acompte->ref ?? 'IMP-' . $acompte->id,
            'entreprise_id' => $acompte->entreprise_id,
            'journal_id' => $journalOd->id,
            'tiers_id' => $acompte->tiers_id,
            'facture_id' => $facture->id,
            'paiement_id' => $acompte->id,
            'type_ecriture' => 'paiement',
            'date_comptable' => now(),
            'libelle' => $libelle,
            'total_debit' => $montant,
            'total_credit' => $montant,
            'ecart' => 0,
            'est_equilibree' => true,
            'statut' => 'validee',
            'montant_non_lettre' => $montant, // Peut être lettrée avec acompte et facture
            'statut_lettrage' => 'non_lettre',
        ]);
        
        if ($acompte->type === 'entrant') {
            // CLIENT : D 419 / C 411
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteAcompteId,
                'numero_compte' => $this->getNumeroCompte($compteAcompteId),
                'debit' => $montant,
                'credit' => 0,
                'libelle' => 'Imputation acompte client',
                'date_ecriture' => now(),
                'ordre' => 1,
            ]);
            
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTiersId,
                'numero_compte' => $this->getNumeroCompte($compteTiersId),
                'debit' => 0,
                'credit' => $montant,
                'libelle' => 'Imputation acompte client',
                'date_ecriture' => now(),
                'ordre' => 2,
            ]);
        } else {
            // FOURNISSEUR : D 401 / C 409
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTiersId,
                'numero_compte' => $this->getNumeroCompte($compteTiersId),
                'debit' => $montant,
                'credit' => 0,
                'libelle' => 'Imputation acompte fournisseur',
                'date_ecriture' => now(),
                'ordre' => 1,
            ]);
            
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteAcompteId,
                'numero_compte' => $this->getNumeroCompte($compteAcompteId),
                'debit' => 0,
                'credit' => $montant,
                'libelle' => 'Imputation acompte fournisseur',
                'date_ecriture' => now(),
                'ordre' => 2,
            ]);
        }
        
        return $ecriture;
    }
    
    /**
     * ========================================
     * MÉTHODES UTILITAIRES
     * ========================================
     */
    
    /**
     * Générer référence unique
     */
    private function genererReference(string $prefixe): string
    {
        $annee = date('Y');
        
        $dernier = Paiement::where('ref', 'LIKE', "{$prefixe}-{$annee}-%")
            ->orderBy('id', 'desc')
            ->value('ref');
        
        if (!$dernier) {
            $numero = 1;
        } else {
            preg_match('/-(\d+)$/', $dernier, $matches);
            $numero = isset($matches[1]) ? (int)$matches[1] + 1 : 1;
        }
        
        return sprintf('%s-%s-%04d', $prefixe, $annee, $numero);
    }
    
    /**
     * Récupérer un compte comptable par son code depuis plan_comptable
     * Cherche d'abord le code exact, sinon le premier qui commence par le code
     */
    private function getCompteParCode(string $code): int
    {
        // Chercher d'abord le compte avec le code exact
        $compte = PlanComptableInstance::where('code', $code)->first();
        
        // Si pas trouvé, chercher le premier compte qui commence par ce code
        if (!$compte) {
            $compte = PlanComptableInstance::where('code', 'LIKE', $code . '%')
                ->orderBy('code')
                ->first();
        }
        
        if (!$compte) {
            throw new Exception("Compte comptable {$code} introuvable dans plan_comptable");
        }
        
        return $compte->id;
    }
    
    /**
     * Récupérer numéro de compte
     */
    private function getNumeroCompte(int $compteId): string
    {
        $compte = PlanComptableInstance::find($compteId);
        return $compte ? ($compte->code ?? '') : '';
    }
    
    
    /**
     * Valider données acompte
     */
    private function validerDonneesAcompte(array $data, string $type): void
    {
        if (!isset($data['entreprise_id']) || !$data['entreprise_id']) {
            throw new Exception("entreprise_id requis");
        }
        
        if (!isset($data['tiers_id']) || !$data['tiers_id']) {
            throw new Exception("tiers_id requis");
        }
        
        // Validation du montant selon le type
        $typeMontant = $data['type_montant'] ?? 'fixe';
        
        if ($typeMontant === 'pourcentage') {
            // Pour pourcentage, vérifier que pourcentage et montant_reference sont présents
            if (!isset($data['pourcentage']) || $data['pourcentage'] <= 0 || $data['pourcentage'] > 100) {
                throw new Exception("Pourcentage invalide. Doit être entre 0 et 100");
            }
            if (!isset($data['montant_reference']) || $data['montant_reference'] <= 0) {
                throw new Exception("Montant de référence requis pour calculer le pourcentage");
            }
        } else {
            // Pour montant fixe, vérifier que montant est présent
            if (!isset($data['montant']) || $data['montant'] <= 0) {
                throw new Exception("Montant invalide");
            }
        }
        
        if (!isset($data['date_paiement'])) {
            throw new Exception("date_paiement requise");
        }
        
        // Note: journal_id n'est pas validé ici car il peut être récupéré depuis le moyen de paiement
        // La vérification du journal_id se fait après la récupération depuis le moyen de paiement
        
        // Vérifier que le tiers est du bon type
        $tiers = Tiers::find($data['tiers_id']);
        
        if (!$tiers) {
            throw new Exception("Tiers introuvable");
        }
        
        if ($type === 'client' && !in_array($tiers->type, ['CLIENT', 'PROSPECT'])) {
            throw new Exception("Le tiers doit être un CLIENT ou PROSPECT");
        }
        
        if ($type === 'fournisseur' && $tiers->type !== 'FOURNISSEUR') {
            throw new Exception("Le tiers doit être un FOURNISSEUR");
        }
    }
    
    /**
     * Calculer le montant de l'acompte selon le type (fixe ou pourcentage)
     * 
     * @param array $data
     * @return float
     */
    private function calculerMontantAcompte(array $data): float
    {
        $typeMontant = $data['type_montant'] ?? 'fixe';
        
        if ($typeMontant === 'pourcentage') {
            // Calculer depuis pourcentage et montant_reference
            if (!isset($data['pourcentage']) || !isset($data['montant_reference'])) {
                throw new Exception("Pourcentage et montant de référence requis pour calculer le montant");
            }
            
            $pourcentage = (float) $data['pourcentage'];
            $montantReference = (float) $data['montant_reference'];
            
            if ($pourcentage <= 0 || $pourcentage > 100) {
                throw new Exception("Pourcentage invalide. Doit être entre 0 et 100");
            }
            
            if ($montantReference <= 0) {
                throw new Exception("Montant de référence invalide");
            }
            
            return ($montantReference * $pourcentage) / 100;
        } else {
            // Montant fixe
            if (!isset($data['montant'])) {
                throw new Exception("Montant requis pour type fixe");
            }
            
            $montant = (float) $data['montant'];
            
            if ($montant <= 0) {
                throw new Exception("Montant invalide. Doit être supérieur à 0");
            }
            
            return $montant;
        }
    }
}
