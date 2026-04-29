<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\FacturePrestation;
use Asnec\Comptabilite\App\Models\FacturePrestationTaxe;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\AvoirImputation;
use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Settings\App\Models\Entreprise;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Comptabilite\App\Services\CompteJournalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Service unifié pour la gestion des avoirs
 * 
 * Un AVOIR = Une facture avec montants NÉGATIFS
 * Le champ tag (client/fournisseur) gère automatiquement les écritures comptables
 */
class AvoirService
{
    protected FactureEcritureComptableService $ecritureService;
    protected CompteTiersService $compteTiersService;
    protected CompteJournalService $compteJournalService;

    public function __construct(
        FactureEcritureComptableService $ecritureService,
        CompteTiersService $compteTiersService,
        CompteJournalService $compteJournalService
    ) {
        $this->ecritureService = $ecritureService;
        $this->compteTiersService = $compteTiersService;
        $this->compteJournalService = $compteJournalService;
    }

    /**
     * ========================================
     * CRÉATION AVOIR TOTAL
     * ========================================
     */

    /**
     * Créer un avoir total (annulation complète d'une facture)
     * 
     * @param int $facture_origine_id ID de la facture d'origine
     * @param string $motif Motif de l'avoir
     * @param string|null $description Description détaillée
     * @return array ['success' => true, 'avoir_id' => int, 'numero_avoir' => string, 'montant_ttc' => float]
     */
    public function creerAvoirTotal(int $facture_origine_id, string $motif, ?string $description = null): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer facture origine
            $factureOrigine = Facture::with(['tiers', 'facture_prestations.taxes'])->findOrFail($facture_origine_id);
            
            // 2. Validations
            $this->validerCreationAvoir($factureOrigine, 'avoir_total');
            
            // 3. Générer numéro avoir
            $numeroAvoir = $this->genererNumeroAvoir();
            
            // 4. Dupliquer facture avec montants NÉGATIFS
            $avoirData = [
                'type' => 'avoir',
                'type_avoir' => 'avoir_total',
                'facture_origine_id' => $facture_origine_id,
                'tag' => $factureOrigine->tag, // ← CLIENT ou FOURNISSEUR
                'tiers_id' => $factureOrigine->tiers_id,
                'numero_facture' => $numeroAvoir,
                'numero_devis' => null,
                'date_facture' => now()->format('Y-m-d'),
                'date_echeance' => $factureOrigine->date_echeance,
                'motif_avoir' => $motif,
                'description_motif' => $description,
                
                // Montants NÉGATIFS (forcer conversion en float)
                'montant_ht' => -abs((float)($factureOrigine->montant_ht ?? 0)),
                'montant_tva' => -abs((float)($factureOrigine->montant_tva ?? 0)),
                'montant_ttc' => -abs((float)($factureOrigine->montant_ttc ?? 0)),
                'montant_a_payer' => -abs((float)($factureOrigine->montant_ttc ?? 0)),
                'montant_restant' => -abs((float)($factureOrigine->montant_ttc ?? 0)),
                'montant_paye' => 0,
                
                'etat_validation_interne' => 'brouillon',
                'statut_avoir' => 'non_traite',
                'created_by' => Auth::id()
            ];
            
            $avoir = Facture::create($avoirData);
            
            // 5. Dupliquer lignes (facture_prestations) avec quantités/montants NÉGATIFS
            foreach ($factureOrigine->facture_prestations as $ligneOrigine) {
                $nouvelleLigne = FacturePrestation::create([
                    'facture_id' => $avoir->id,
                    'prestation_id' => $ligneOrigine->prestation_id,
                    'quantity' => -abs((int)$ligneOrigine->quantity), // ← NÉGATIF
                    'montant_prestation' => -abs((float)$ligneOrigine->montant_prestation), // ← NÉGATIF
                    'taux_applicable' => $ligneOrigine->taux_applicable,
                    'contenu' => $ligneOrigine->contenu,
                    'compte_comptable_id' => $ligneOrigine->compte_comptable_id,
                    'created_by' => Auth::id()
                ]);
                
                // 6. Dupliquer taxes avec montants NÉGATIFS
                foreach ($ligneOrigine->taxes as $taxe) {
                    FacturePrestationTaxe::create([
                        'facture_prestation_id' => $nouvelleLigne->id,
                        'taxe_id' => $taxe->taxe_id,
                        'montant_taxe' => -abs($taxe->montant_taxe), // ← NÉGATIF
                        'taux' => $taxe->taux,
                        'is_parent' => $taxe->is_parent,
                        'parent_taxe_id' => $taxe->parent_taxe_id,
                        'position_fiscale_id' => $taxe->position_fiscale_id,
                        'created_by' => Auth::id()
                    ]);
                }
            }
            
            // Pas d'écriture comptable ni d'imputation à la création : uniquement à la validation de l'avoir.
            
            DB::commit();
            
            Log::info("Avoir total créé (brouillon)", [
                'avoir_id' => $avoir->id,
                'facture_origine_id' => $facture_origine_id,
                'numero_avoir' => $numeroAvoir,
                'montant_ttc' => $avoir->montant_ttc
            ]);
            
            return [
                'success' => true,
                'avoir_id' => $avoir->id,
                'numero_avoir' => $numeroAvoir,
                'montant_ttc' => $avoir->montant_ttc
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Erreur création avoir total", [
                'facture_origine_id' => $facture_origine_id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * ========================================
     * CRÉATION AVOIR PARTIEL
     * ========================================
     */

    /**
     * Créer un avoir partiel (annulation de lignes spécifiques)
     * 
     * @param int $facture_origine_id ID de la facture d'origine
     * @param array $lignes_a_avoir [['facture_prestation_id' => int, 'quantite_avoir' => int], ...]
     * @param string $motif Motif de l'avoir
     * @param string|null $description Description détaillée
     * @return array
     */
    public function creerAvoirPartiel(int $facture_origine_id, array $lignes_a_avoir, string $motif, ?string $description = null): array
    {
        // ✅ Valider AVANT transaction
        $this->validerLignesAvoirPartiel($facture_origine_id, $lignes_a_avoir);
        
        DB::beginTransaction();
        
        try {
            // 1. Récupérer facture origine
            $factureOrigine = Facture::with(['tiers', 'facture_prestations.taxes'])->findOrFail($facture_origine_id);
            
            // 2. Validations générales seulement
            $this->validerCreationAvoir($factureOrigine, 'avoir_partiel');
            
            // 4. Générer numéro avoir
            $numeroAvoir = $this->genererNumeroAvoir();
            
            // 5. Créer avoir
            $avoir = Facture::create([
                'type' => 'avoir',
                'type_avoir' => 'avoir_partiel',
                'facture_origine_id' => $facture_origine_id,
                'tag' => $factureOrigine->tag,
                'tiers_id' => $factureOrigine->tiers_id,
                'numero_facture' => $numeroAvoir,
                'numero_devis' => null,
                'date_facture' => now()->format('Y-m-d'),
                'date_echeance' => $factureOrigine->date_echeance,
                'motif_avoir' => $motif,
                'description_motif' => $description,
                'etat_validation_interne' => 'brouillon',
                'statut_avoir' => 'non_traite',
                'created_by' => Auth::id()
            ]);
            
            // 6. Créer lignes avec quantités partielles
            $montantHTTotal = 0.0;
            $montantTVATotal = 0.0;
            
            foreach ($lignes_a_avoir as $ligneAvoir) {
                $ligneOrigine = FacturePrestation::with('taxes')->findOrFail($ligneAvoir['facture_prestation_id']);
                
                // Calculer montant ligne (forcer conversion en float)
                $quantiteOrigine = abs((float)$ligneOrigine->quantity);
                if ($quantiteOrigine == 0) {
                    throw new Exception(
                        "La ligne de prestation ID {$ligneOrigine->id} a une quantité égale à zéro. " .
                        "Impossible de calculer le prix unitaire pour l'avoir partiel."
                    );
                }
                $prixUnitaire = abs((float)$ligneOrigine->montant_prestation) / $quantiteOrigine;
                $montantLigne = $prixUnitaire * (float)$ligneAvoir['quantite_avoir'];
                
                // Créer ligne avoir
                $nouvelleLigne = FacturePrestation::create([
                    'facture_id' => $avoir->id,
                    'prestation_id' => $ligneOrigine->prestation_id,
                    'quantity' => -(int)$ligneAvoir['quantite_avoir'], // NÉGATIF
                    'montant_prestation' => -$montantLigne, // NÉGATIF
                    'taux_applicable' => $ligneOrigine->taux_applicable,
                    'contenu' => $ligneOrigine->contenu,
                    'compte_comptable_id' => $ligneOrigine->compte_comptable_id,
                    'created_by' => Auth::id()
                ]);
                
                $montantHTTotal += $montantLigne;
                
                // Dupliquer taxes proportionnellement
                foreach ($ligneOrigine->taxes as $taxe) {
                    $montantTaxeProportionnel = (abs((float)$taxe->montant_taxe) / abs((float)$ligneOrigine->quantity)) * (float)$ligneAvoir['quantite_avoir'];
                    
                    FacturePrestationTaxe::create([
                        'facture_prestation_id' => $nouvelleLigne->id,
                        'taxe_id' => $taxe->taxe_id,
                        'montant_taxe' => -$montantTaxeProportionnel, // NÉGATIF
                        'taux' => $taxe->taux,
                        'is_parent' => $taxe->is_parent,
                        'parent_taxe_id' => $taxe->parent_taxe_id,
                        'position_fiscale_id' => $taxe->position_fiscale_id,
                        'created_by' => Auth::id()
                    ]);
                    
                    $montantTVATotal += $montantTaxeProportionnel;
                }
            }
            
            // 7. Mettre à jour montants avoir
            $avoir->update([
                'montant_ht' => -$montantHTTotal,
                'montant_tva' => -$montantTVATotal,
                'montant_ttc' => -($montantHTTotal + $montantTVATotal),
                'montant_a_payer' => -($montantHTTotal + $montantTVATotal),
                'montant_restant' => -($montantHTTotal + $montantTVATotal),
                'montant_paye' => 0
            ]);
            
            // Pas d'écriture comptable ni d'imputation à la création : uniquement à la validation de l'avoir.
            
            DB::commit();
            
            Log::info("Avoir partiel créé (brouillon)", [
                'avoir_id' => $avoir->id,
                'numero_avoir' => $numeroAvoir,
                'facture_origine_id' => $facture_origine_id,
                'nombre_lignes' => count($lignes_a_avoir),
                'montant_ttc' => $avoir->montant_ttc,
                'created_by' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'avoir_id' => $avoir->id,
                'numero_avoir' => $numeroAvoir,
                'montant_ttc' => $avoir->montant_ttc
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * ========================================
     * CRÉATION NOTE DE CRÉDIT
     * ========================================
     */

    /**
     * Créer une note de crédit (avoir sans facture origine)
     * 
     * @param int $tiers_id ID du tiers
     * @param string $tag 'client' ou 'fournisseur'
     * @param float $montant Montant de la note de crédit
     * @param string $motif Motif
     * @param string|null $description Description
     * @param float $tauxTVA Taux de TVA (par défaut 18%)
     * @return array
     */
    public function creerNoteCredit(int $tiers_id, string $tag, float $montant, string $motif, ?string $description = null, float $tauxTVA = 18.0): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Valider tiers
            $tiers = \Asnec\Crm\App\Models\Tiers::findOrFail($tiers_id);
            
            // ✅ Vérifier cohérence tag vs type_tiers
            if ($tag === 'client' && $tiers->type_tiers !== 'CLIENT') {
                throw new Exception(
                    "Le tiers \"{$tiers->raison_sociale}\" est un {$tiers->type_tiers}, " .
                    "pas un CLIENT. Impossible de créer une note de crédit client."
                );
            }
            
            if ($tag === 'fournisseur' && $tiers->type_tiers !== 'FOURNISSEUR') {
                throw new Exception(
                    "Le tiers \"{$tiers->raison_sociale}\" est un {$tiers->type_tiers}, " .
                    "pas un FOURNISSEUR. Impossible de créer une note de crédit fournisseur."
                );
            }
            
            // 2. Générer numéro note de crédit
            $numeroNoteCredit = $this->genererNumeroNoteCredit();
            
            // 3. Calculer montants avec taux TVA paramétrable (forcer conversion en float)
            $montant = (float)$montant;
            $tauxTVA = (float)$tauxTVA;
            $diviseur = 1 + ($tauxTVA / 100);
            $montantHT = $montant / $diviseur;
            $montantTVA = $montant - $montantHT;
            
            // 4. Créer avoir SANS facture origine
            $avoir = Facture::create([
                'type' => 'avoir',
                'type_avoir' => 'note_credit',
                'facture_origine_id' => null, // ← AUCUNE facture origine
                'tag' => $tag,
                'tiers_id' => $tiers_id,
                'numero_facture' => $numeroNoteCredit,
                'numero_devis' => null,
                'date_facture' => now()->format('Y-m-d'),
                'motif_avoir' => $motif,
                'description_motif' => $description,
                
                // Montants NÉGATIFS
                'montant_ht' => -$montantHT,
                'montant_tva' => -$montantTVA,
                'montant_ttc' => -$montant,
                'montant_a_payer' => -$montant,
                'montant_restant' => -$montant,
                'montant_paye' => 0,
                
                'etat_validation_interne' => 'brouillon',
                'statut_avoir' => 'non_traite',
                'created_by' => Auth::id()
            ]);
            
            // 5. Créer ligne unique (sans prestation_id car note de crédit)
            FacturePrestation::create([
                'facture_id' => $avoir->id,
                'prestation_id' => null, // Note de crédit sans prestation spécifique
                'quantity' => 1,
                'montant_prestation' => -$montantHT,
                'contenu' => $description ?? 'Note de crédit - Geste commercial',
                'created_by' => Auth::id()
            ]);
            
            // Pas d'écriture comptable à la création : uniquement à la validation de l'avoir.
            
            DB::commit();
            
            Log::info("Note de crédit créée (brouillon)", [
                'avoir_id' => $avoir->id,
                'numero_avoir' => $numeroNoteCredit,
                'tiers_id' => $tiers_id,
                'tag' => $tag,
                'montant_ttc' => $avoir->montant_ttc,
                'motif' => $motif,
                'created_by' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'avoir_id' => $avoir->id,
                'numero_avoir' => $numeroNoteCredit,
                'montant_ttc' => $avoir->montant_ttc
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * ========================================
     * VALIDATION AVOIR
     * ========================================
     */

    /**
     * Valider un avoir (brouillon → validé).
     * À la validation : création de l'écriture comptable puis imputation sur la facture d'origine si présente.
     *
     * @param int $avoir_id ID de l'avoir
     * @param int|null $userId ID de l'utilisateur validant (null = Auth::id())
     * @return array ['success' => true, 'avoir_id' => int, 'numero_avoir' => string]
     */
    public function validerAvoir(int $avoir_id, ?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();
        if (!$userId) {
            throw new Exception("Utilisateur non authentifié pour valider l'avoir.");
        }

        DB::beginTransaction();
        try {
            $avoir = Facture::findOrFail($avoir_id);

            if ($avoir->type !== 'avoir') {
                throw new Exception("Le document n'est pas un avoir.");
            }

            if ($avoir->etat_validation_interne !== 'brouillon') {
                throw new Exception("L'avoir est déjà validé ou n'est pas en brouillon.");
            }

            $tag = $avoir->tag ?? 'client';

            // 1. Mettre à jour l'état de validation
            $avoir->update([
                'etat_validation_interne' => 'valide_par_hierarchie',
                'date_validation_interne' => now(),
                'validated_by' => $userId,
            ]);

            // 2. Créer l'écriture comptable de l'avoir (toujours exécuté en premier)
            $this->creerEcritureAvoir($avoir->id, $tag);

            // 3. Si avoir lié à une facture d'origine, imputer automatiquement (ne pas faire échouer la validation si l'imputation échoue)
            if ($avoir->facture_origine_id) {
                try {
                    $this->imputerAvoir($avoir->id, (int) $avoir->facture_origine_id, null);
                } catch (\Throwable $e) {
                    Log::warning("Imputation automatique avoir échouée (avoir déjà créé)", [
                        'avoir_id' => $avoir->id,
                        'facture_id' => $avoir->facture_origine_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            DB::commit();

            Log::info("Avoir validé", [
                'avoir_id' => $avoir->id,
                'numero_avoir' => $avoir->numero_facture,
                'validated_by' => $userId,
            ]);

            return [
                'success' => true,
                'avoir_id' => $avoir->id,
                'numero_avoir' => $avoir->numero_facture,
                'montant_ttc' => $avoir->montant_ttc,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Erreur validation avoir", ['avoir_id' => $avoir_id, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * ========================================
     * REMBOURSEMENT AVOIR
     * ========================================
     */

    /**
     * Rembourser un avoir
     * 
     * @param int $avoir_id ID de l'avoir
     * @param int $moyen_paiement_id ID du moyen de paiement
     * @param int|null $journal_id ID du journal (optionnel, récupéré depuis moyen paiement)
     * @return array
     */
    public function rembourserAvoir(int $avoir_id, int $moyen_paiement_id, ?int $journal_id = null): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer avoir
            $avoir = Facture::findOrFail($avoir_id);
            
            // 2. Validations
            if ($avoir->type !== 'avoir') {
                throw new Exception("Le document n'est pas un avoir");
            }
            
            if ($avoir->etat_validation_interne !== 'valide_par_hierarchie') {
                throw new Exception("L'avoir doit être validé avant d'être remboursé.");
            }
            
            if ($avoir->statut_avoir === 'rembourse') {
                throw new Exception("L'avoir est déjà remboursé");
            }
            
            if ((float)($avoir->montant_impute_avoir ?? 0) > 0) {
                throw new Exception("L'avoir est déjà partiellement imputé. Impossible de rembourser.");
            }
            
            // 3. Montant à rembourser
            $montantRembourser = abs((float)$avoir->montant_ttc);
            
            // 4. Récupérer journal depuis moyen paiement si non fourni
            if (!$journal_id) {
                $moyenPaiement = \Asnec\Comptabilite\App\Models\MoyenPaiement::find($moyen_paiement_id);
                if ($moyenPaiement && $moyenPaiement->journal_id) {
                    $journal_id = $moyenPaiement->journal_id;
                } else {
                    throw new Exception("Le moyen de paiement n'a pas de journal configuré");
                }
            }
            
            // 5. Créer paiement
            $paiement = Paiement::create([
                'ref' => 'RBT-' . date('Ymd') . '-' . $avoir_id,
                'facture_id' => $avoir_id,
                'tiers_id' => $avoir->tiers_id,
                'moyen_paiement_id' => $moyen_paiement_id,
                'journal_id' => $journal_id,
                'type' => $avoir->tag === 'client' ? 'sortant' : 'entrant',
                'montant' => $montantRembourser,
                'date_paiement' => now(),
                'etat' => 'valide',
                'note' => "Remboursement avoir {$avoir->numero_facture}",
                'created_by' => Auth::id()
            ]);
            
            // 6. Créer écriture comptable remboursement
            $this->creerEcritureRemboursement($avoir_id, $paiement->id, $journal_id);
            
            // 7. Mettre à jour avoir
            $avoir->update([
                'statut_avoir' => 'rembourse',
                'montant_rembourse' => $montantRembourser,
                'date_remboursement' => now(),
                'rembourse_par' => Auth::id()
            ]);
            
            DB::commit();
            
            Log::info("Avoir remboursé", [
                'avoir_id' => $avoir_id,
                'numero_avoir' => $avoir->numero_facture,
                'paiement_id' => $paiement->id,
                'montant_rembourse' => $montantRembourser,
                'moyen_paiement_id' => $moyen_paiement_id,
                'rembourse_par' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'paiement_id' => $paiement->id,
                'montant_rembourse' => $montantRembourser
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * ========================================
     * IMPUTATION AVOIR
     * ========================================
     */

    /**
     * Imputer un avoir sur une facture
     * 
     * @param int $avoir_id ID de l'avoir
     * @param int $facture_id ID de la facture
     * @param float|null $montant Montant à imputer (optionnel, prend le minimum des soldes)
     * @return array
     */
    public function imputerAvoir(int $avoir_id, int $facture_id, ?float $montant = null): array
    {
        DB::beginTransaction();
        
        try {
            // 1. Récupérer avoir et facture
            $avoir = Facture::findOrFail($avoir_id);
            $facture = Facture::findOrFail($facture_id);
            
            // 2. Validations
            if ($avoir->type !== 'avoir') {
                throw new Exception("Le document n'est pas un avoir");
            }
            
            if ($avoir->etat_validation_interne !== 'valide_par_hierarchie') {
                throw new Exception("L'avoir doit être validé avant d'être imputé.");
            }
            
            if ($facture->type !== 'facture') {
                throw new Exception("Le document cible n'est pas une facture");
            }
            
            if ($avoir->tiers_id !== $facture->tiers_id) {
                throw new Exception("Les tiers sont différents");
            }
            
            if ($avoir->tag !== $facture->tag) {
                throw new Exception("Les types sont incompatibles (client vs fournisseur)");
            }

            if ($avoir->statut_avoir === 'rembourse') {
                throw new Exception("L'avoir est déjà remboursé. Il ne peut pas être imputé.");
            }

            // Vérifier si déjà imputé
            $imputationExistante = DB::table('avoir_imputations')
                ->where('avoir_id', $avoir_id)
                ->where('facture_id', $facture_id)
                ->first();
            
            if ($imputationExistante) {
                throw new Exception("Cet avoir est déjà imputé sur cette facture");
            }
            
            // 3. Calculer montant à imputer (forcer conversion en float)
            $montantImputeActuel = abs((float)($avoir->montant_impute_avoir ?? 0));
            $soldeAvoir = abs((float)$avoir->montant_ttc) - $montantImputeActuel;
            $soldeFacture = abs((float)($facture->montant_restant ?? 0));
            
            // Si montant non fourni, prendre le minimum des deux soldes
            $montantImputer = $montant !== null ? (float)$montant : min($soldeAvoir, $soldeFacture);
            
            if ($montantImputer > $soldeAvoir) {
                throw new Exception("Montant supérieur au solde avoir");
            }
            
            if ($montantImputer > $soldeFacture) {
                throw new Exception("Montant supérieur au solde facture");
            }
            
            // Ne pas créer d'écriture ni d'imputation si montant à 0 (ex. facture déjà payée)
            if ($montantImputer <= 0) {
                return [
                    'success' => true,
                    'message' => 'Rien à imputer (solde facture nul ou montant 0).',
                    'ecriture_id' => null,
                    'montant_impute' => 0,
                ];
            }
            
            // 4. Créer écriture comptable imputation
            $ecritureId = $this->creerEcritureImputation($avoir_id, $facture_id, $montantImputer);
            
            // 5. Enregistrer imputation
            AvoirImputation::create([
                'avoir_id' => $avoir_id,
                'facture_id' => $facture_id,
                'montant_impute' => $montantImputer,
                'date_imputation' => now(),
                'impute_par' => Auth::id(),
                'ecriture_comptable_id' => $ecritureId
            ]);
            
            // 6. Mettre à jour avoir
            $nouveauMontantImpute = $montantImputeActuel + $montantImputer;
            $nouveauSoldeAvoir = abs((float)$avoir->montant_ttc) - $nouveauMontantImpute;
            
            // Déterminer statut selon solde restant
            if ($nouveauMontantImpute <= 0.01) {
                $nouveauStatut = 'non_traite';
            } elseif ($nouveauSoldeAvoir <= 0.01) {
                $nouveauStatut = 'impute'; // Tout utilisé
            } else {
                $nouveauStatut = 'partiellement_impute'; // Encore du solde
            }
            
            $avoir->update([
                'montant_impute_avoir' => $nouveauMontantImpute, // POSITIF (montant cumulé imputé)
                'statut_avoir' => $nouveauStatut
            ]);
            
            // 7. Mettre à jour facture
            $montantPayeActuel = abs((float)($facture->montant_paye ?? 0));
            $nouveauMontantPaye = $montantPayeActuel + $montantImputer;
            $nouveauMontantRestant = $soldeFacture - $montantImputer;
            $nouvelEtatPaiement = ($nouveauMontantRestant <= 0.01) ? 'paye' : (($nouveauMontantPaye > 0) ? 'partiel' : 'non_paye');
            
            $facture->update([
                'montant_paye' => $nouveauMontantPaye,
                'montant_restant' => $nouveauMontantRestant,
                'etat_paiement' => $nouvelEtatPaiement
            ]);
            
            DB::commit();
            
            Log::info("Avoir imputé", [
                'avoir_id' => $avoir_id,
                'numero_avoir' => $avoir->numero_facture,
                'facture_id' => $facture_id,
                'numero_facture' => $facture->numero_facture,
                'montant_impute' => $montantImputer,
                'solde_avoir_restant' => $soldeAvoir - $montantImputer,
                'impute_par' => Auth::id()
            ]);
            
            return [
                'success' => true,
                'montant_impute' => $montantImputer,
                'solde_avoir_restant' => $soldeAvoir - $montantImputer,
                'solde_facture_restant' => $nouveauMontantRestant
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * ========================================
     * ÉCRITURES COMPTABLES
     * ========================================
     */

    /**
     * Créer écriture comptable pour avoir
     *
     * Stratégie en 3 niveaux :
     * 1. Reprendre les lignes de la facture d'origine avec D/C inversés (le plus fidèle)
     * 2. Résolution dynamique via catégories de prestations (si l'avoir a des prestations)
     * 3. Fallback montant global pour les notes de crédit sans prestations
     */
    private function creerEcritureAvoir(int $avoir_id, string $tag): int
    {
        $avoir = Facture::with(['tiers.entreprise', 'facture_prestations'])->findOrFail($avoir_id);
        $tiers = $avoir->tiers;

        if (!$tiers) {
            throw new Exception("Tiers introuvable pour l'avoir");
        }

        // ── Niveau 1 : lignes issues de la facture d'origine (D/C inversés) ──────────────
        $lignesData = $this->extraireLignesFactureOrigine($avoir);

        if (!empty($lignesData)) {
            $entreprise = ($tiers->entreprise_id && $tiers->entreprise)
                ? $tiers->entreprise
                : (Entreprise::where('actif', true)->first() ?? Entreprise::first());

            if (!$entreprise) {
                throw new Exception("Entreprise introuvable");
            }

            $journal  = $this->getJournal($entreprise->id, $tag);
            $ecriture = EcritureComptable::create([
                'identifiant'         => $this->genererIdentifiantEcriture($journal->code),
                'numero'              => $this->genererNumeroEcriture($journal->id),
                'numero_piece'        => $avoir->numero_facture,
                'date_comptable'      => $avoir->date_facture,
                'date_piece'          => $avoir->date_facture,
                'libelle'             => "Avoir {$avoir->numero_facture}",
                'journal_id'          => $journal->id,
                'exercice_id'         => null,
                'entreprise_id'       => $entreprise->id,
                'facture_id'          => $avoir->id,
                'tiers_id'            => $avoir->tiers_id,
                'type_ecriture'       => 'avoir',
                'type_piece'          => $tag === 'client' ? 'avoir_client' : 'avoir_fournisseur',
                'piece_justificative' => $avoir->numero_facture,
                'statut'              => 'validee',
                'cree_par'            => Auth::id(),
            ]);

            foreach ($lignesData as $ligneData) {
                LigneEcritureComptable::create(array_merge($ligneData, [
                    'ecriture_comptable_id' => $ecriture->id,
                ]));
            }

            $ecriture->refresh();
            $ecriture->verifierEquilibre();
            $ecriture->save();

            return $ecriture->id;
        }

        // ── Niveau 2 : résolution dynamique via catégories/taxes ─────────────────────────
        if ($avoir->facture_prestations->isNotEmpty()) {
            try {
                return $this->ecritureService->genererEcritureAvoir($avoir)->id;
            } catch (\Throwable $e) {
                Log::warning("Écriture avoir niveau 2 (dynamique) échouée, passage au niveau 3 (montants globaux)", [
                    'avoir_id' => $avoir->id,
                    'error'    => $e->getMessage(),
                ]);
                // Fall through to Level 3 (global amounts)
            }
        }

        // ── Niveau 3 (fallback) : note de crédit sans prestations — montants globaux ─────
        $entreprise = ($tiers->entreprise_id && $tiers->entreprise)
            ? $tiers->entreprise
            : (Entreprise::where('actif', true)->first() ?? Entreprise::first());

        if (!$entreprise) {
            throw new Exception("Entreprise introuvable");
        }

        $journal  = $this->getJournal($entreprise->id, $tag);
        $ecriture = EcritureComptable::create([
            'identifiant'         => $this->genererIdentifiantEcriture($journal->code),
            'numero'              => $this->genererNumeroEcriture($journal->id),
            'numero_piece'        => $avoir->numero_facture,
            'date_comptable'      => $avoir->date_facture,
            'date_piece'          => $avoir->date_facture,
            'libelle'             => "Avoir {$avoir->numero_facture}",
            'journal_id'          => $journal->id,
            'exercice_id'         => null,
            'entreprise_id'       => $entreprise->id,
            'facture_id'          => $avoir->id,
            'tiers_id'            => $avoir->tiers_id,
            'type_ecriture'       => 'avoir',
            'type_piece'          => $tag === 'client' ? 'avoir_client' : 'avoir_fournisseur',
            'piece_justificative' => $avoir->numero_facture,
            'statut'              => 'validee',
            'cree_par'            => Auth::id(),
        ]);

        $lignes       = [];
        $montantHT    = abs((float) $avoir->montant_ht);
        $montantTVA   = abs((float) $avoir->montant_tva);
        $montantTTC   = abs((float) $avoir->montant_ttc);
        $dateEcriture = $avoir->date_facture ?? now();
        $userId       = Auth::id();

        if ($tag === 'client') {
            $compteVente = $this->getCompteOrFallback(['701000', '701'], $entreprise->id);
            $compteTVA   = $this->getCompteOrFallback(['4431', '443100', '443000', '443'], $entreprise->id);
            if (!$compteVente || !$compteTVA) {
                throw new Exception(
                    "Impossible de générer l'écriture d'avoir : comptes de vente (701) ou TVA (443/4455) introuvables dans le plan comptable. " .
                    "Veuillez créer au moins un compte 701 et un compte 443 ou 4455."
                );
            }
            $compteClientId = $this->compteTiersService->resoudreCompteClient($tiers, $entreprise);
            $compteClient   = PlanComptableInstance::findOrFail($compteClientId);

            $lignes = [
                ['compte_id' => $compteVente->id,  'debit' => $montantHT,  'credit' => 0,
                 'libelle' => "Annulation vente - Avoir {$avoir->numero_facture}",
                 'numero_compte' => $compteVente->code ?? '701000', 'date_ecriture' => $dateEcriture, 'ordre' => 1, 'created_by' => $userId],
                ['compte_id' => $compteTVA->id,    'debit' => $montantTVA, 'credit' => 0,
                 'libelle' => "TVA collectée - avoir",
                 'numero_compte' => $compteTVA->code ?? '443000',  'date_ecriture' => $dateEcriture, 'ordre' => 2, 'created_by' => $userId],
                ['compte_id' => $compteClient->id, 'debit' => 0, 'credit' => $montantTTC,
                 'libelle' => "Avoir client {$avoir->numero_facture}",
                 'numero_compte' => $compteClient->code ?? '411000', 'date_ecriture' => $dateEcriture, 'ordre' => 3, 'created_by' => $userId],
            ];
        } else {
            $compteFournisseurId = $this->compteTiersService->resoudreCompteFournisseur($tiers, $entreprise);
            $compteFournisseur   = PlanComptableInstance::findOrFail($compteFournisseurId);
            $compteAchat         = $this->getCompteOrFallback(['601000', '601', '607000', '607'], $entreprise->id);
            $compteTVA           = $this->getCompteOrFallback(['4452', '445200', '445000', '44566'], $entreprise->id);
            if (!$compteAchat || !$compteTVA) {
                throw new Exception(
                    "Impossible de générer l'écriture d'avoir fournisseur : comptes d'achat (601) ou TVA (445) introuvables dans le plan comptable."
                );
            }

            $lignes = [
                ['compte_id' => $compteFournisseur->id, 'debit' => $montantTTC, 'credit' => 0,
                 'libelle' => "Avoir fournisseur {$avoir->numero_facture}",
                 'numero_compte' => $compteFournisseur->code ?? '401000', 'date_ecriture' => $dateEcriture, 'ordre' => 1],
                ['compte_id' => $compteAchat->id, 'debit' => 0, 'credit' => $montantHT,
                 'libelle' => "Retour achat",
                 'numero_compte' => $compteAchat->code ?? '601000', 'date_ecriture' => $dateEcriture, 'ordre' => 2],
                ['compte_id' => $compteTVA->id, 'debit' => 0, 'credit' => $montantTVA,
                 'libelle' => "TVA retour",
                 'numero_compte' => $compteTVA->code ?? '445000', 'date_ecriture' => $dateEcriture, 'ordre' => 3],
            ];
        }

        foreach ($lignes as $ligne) {
            LigneEcritureComptable::create(array_merge($ligne, ['ecriture_comptable_id' => $ecriture->id]));
        }

        $ecriture->refresh();
        $ecriture->verifierEquilibre();
        $ecriture->save();

        return $ecriture->id;
    }

    /**
     * Extraire les lignes comptables de la facture d'origine et inverser D/C.
     *
     * Retourne un tableau prêt à insérer (sans ecriture_comptable_id).
     * Retourne [] si aucune facture d'origine ou si elle n'a pas encore d'écritures.
     */
    private function extraireLignesFactureOrigine(Facture $avoir): array
    {
        if (!$avoir->facture_origine_id) {
            return [];
        }

        $factureOrigine = Facture::with(['ecrituresComptables' => fn($q) => $q->with('lignes')])
            ->find($avoir->facture_origine_id);

        if (!$factureOrigine || $factureOrigine->ecrituresComptables->isEmpty()) {
            return [];
        }

        // Chercher l'écriture principale (type facture_client ou facture_fournisseur)
        $ecritureFacture = null;
        foreach ($factureOrigine->ecrituresComptables as $ec) {
            if (in_array($ec->type_piece, ['facture_client', 'facture_fournisseur']) && $ec->lignes->isNotEmpty()) {
                $ecritureFacture = $ec;
                break;
            }
        }
        // Fallback : première écriture avec des lignes
        if (!$ecritureFacture) {
            $ecritureFacture = $factureOrigine->ecrituresComptables->first(fn($ec) => $ec->lignes->isNotEmpty());
        }

        if (!$ecritureFacture || $ecritureFacture->lignes->isEmpty()) {
            return [];
        }

        $lignes = [];
        $ordre  = 1;
        foreach ($ecritureFacture->lignes as $ligne) {
            if (empty($ligne->compte_id)) {
                continue;
            }
            $lignes[] = [
                'compte_id'     => $ligne->compte_id,
                'debit'         => (float) $ligne->credit, // D/C inversé
                'credit'        => (float) $ligne->debit,  // D/C inversé
                'libelle'       => "Avoir {$avoir->numero_facture}" . ($ligne->libelle ? ' - ' . $ligne->libelle : ''),
                'numero_compte' => $ligne->numero_compte ?? '',
                'date_ecriture' => $avoir->date_facture ?? now(),
                'ordre'         => $ordre++,
                'created_by'    => Auth::id(),
            ];
        }

        return $lignes;
    }

    /**
     * Génère l'écriture comptable pour un avoir existant (exposé pour VenteAvoirClientService).
     *
     * @param Facture $avoir Facture de type avoir
     * @return EcritureComptable
     */
    public function genererEcritureAvoirPourFacture(Facture $avoir): EcritureComptable
    {
        $existant = EcritureComptable::where('facture_id', $avoir->id)->where('type_ecriture', 'avoir')->first();
        if ($existant) {
            return $existant;
        }
        $tag = $avoir->tag ?? 'client';
        $ecritureId = $this->creerEcritureAvoir($avoir->id, $tag);
        return EcritureComptable::findOrFail($ecritureId);
    }

    /**
     * Créer écriture comptable pour remboursement
     */
    private function creerEcritureRemboursement(int $avoir_id, int $paiement_id, int $journal_id): int
    {
        $avoir = Facture::with('tiers.entreprise')->findOrFail($avoir_id);
        $paiement = Paiement::findOrFail($paiement_id);
        $montant = abs((float)$avoir->montant_ttc);
        
        // Récupérer entreprise
        $entreprise = null;
        if ($avoir->tiers && $avoir->tiers->entreprise) {
            $entreprise = $avoir->tiers->entreprise;
        } else {
            $entreprise = Entreprise::where('actif', true)->first();
            if (!$entreprise) {
                $entreprise = Entreprise::first();
            }
        }
        
        if (!$entreprise) {
            throw new Exception("Entreprise introuvable");
        }
        
        $journal = JournalComptable::findOrFail($journal_id);
        
        // Créer écriture
        $numeroPiece = $paiement->ref ?? 'RBT-' . $avoir->numero_facture;
        $ecriture = EcritureComptable::create([
            'identifiant' => $this->genererIdentifiantEcriture($journal->code),
            'numero' => $this->genererNumeroEcriture($journal->id),
            'numero_piece' => $numeroPiece,
            'date_comptable' => $paiement->date_paiement,
            'date_piece' => $paiement->date_paiement,
            'libelle' => "Remboursement avoir {$avoir->numero_facture}",
            'journal_id' => $journal->id,
            'exercice_id' => null,
            'entreprise_id' => $entreprise->id,
            'facture_id' => $avoir->id,
            'paiement_id' => $paiement->id,
            'tiers_id' => $avoir->tiers_id,
            'type_ecriture' => 'paiement',
            'type_piece' => $avoir->tag === 'client' ? 'paiement_client' : 'paiement_fournisseur',
            'piece_justificative' => $numeroPiece,
            'statut' => 'validee',
            'created_by' => Auth::id()
        ]);
        
        $lignes = [];
        
        if ($avoir->tag === 'client') {
            // CLIENT : On rembourse au client
            // D 411 Clients / C 521 Banque
            
            $compteClientId = $this->compteTiersService->resoudreCompteClient($avoir->tiers, $entreprise);
            $compteClient = PlanComptableInstance::findOrFail($compteClientId);
            $journal = JournalComptable::findOrFail($journal_id);
            $compteTresorerieId = $this->compteJournalService->resoudreCompteTresorerie($journal);
            $compteTresorerie = PlanComptableInstance::findOrFail($compteTresorerieId);
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteClient->id,
                'debit' => $montant,
                'credit' => 0,
                'libelle' => "Remboursement avoir {$avoir->numero_facture}",
                'numero_compte' => $compteClient->code ?? '411000',
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 1
            ];
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTresorerie->id,
                'debit' => 0,
                'credit' => $montant,
                'libelle' => "Remboursement avoir",
                'numero_compte' => $compteTresorerie->code ?? '521000',
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 2
            ];
            
        } else {
            // FOURNISSEUR : Il nous rembourse
            // D 521 Banque / C 401 Fournisseurs
            
            $journal = JournalComptable::findOrFail($journal_id);
            $compteTresorerieId = $this->compteJournalService->resoudreCompteTresorerie($journal);
            $compteTresorerie = PlanComptableInstance::findOrFail($compteTresorerieId);
            $compteFournisseurId = $this->compteTiersService->resoudreCompteFournisseur($avoir->tiers, $entreprise);
            $compteFournisseur = PlanComptableInstance::findOrFail($compteFournisseurId);
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTresorerie->id,
                'debit' => $montant,
                'credit' => 0,
                'libelle' => "Remboursement avoir fournisseur",
                'numero_compte' => $compteTresorerie->code ?? '521000',
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 1
            ];
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteFournisseur->id,
                'debit' => 0,
                'credit' => $montant,
                'libelle' => "Avoir fournisseur remboursé",
                'numero_compte' => $compteFournisseur->code ?? '401000',
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 2
            ];
        }
        
        foreach ($lignes as $ligne) {
            LigneEcritureComptable::create($ligne);
        }
        
        $ecriture->refresh();
        $ecriture->verifierEquilibre();
        
        // Mettre à jour montant_non_lettre
        if ($avoir->tag === 'client') {
            $ecriture->montant_non_lettre = $ecriture->total_debit;
        } else {
            $ecriture->montant_non_lettre = $ecriture->total_credit;
        }
        $ecriture->save();
        
        return $ecriture->id;
    }

    /**
     * Créer écriture comptable pour imputation
     */
    private function creerEcritureImputation(int $avoir_id, int $facture_id, float $montant): int
    {
        $avoir = Facture::findOrFail($avoir_id);
        $facture = Facture::findOrFail($facture_id);
        
        // Récupérer entreprise
        $entreprise = Entreprise::where('actif', true)->first();
        if (!$entreprise) {
            $entreprise = Entreprise::first();
        }
        
        if (!$entreprise) {
            throw new Exception("Entreprise introuvable");
        }
        
        $journal = $this->getJournal($entreprise->id, $avoir->tag);
        
        // Créer écriture
        $numeroPiece = 'IMP-' . $avoir->numero_facture . '-' . $facture->numero_facture;
        $ecriture = EcritureComptable::create([
            'identifiant' => $this->genererIdentifiantEcriture($journal->code),
            'numero' => $this->genererNumeroEcriture($journal->id),
            'numero_piece' => $numeroPiece,
            'date_comptable' => now()->format('Y-m-d'),
            'date_piece' => now()->format('Y-m-d'),
            'libelle' => "Imputation avoir {$avoir->numero_facture} sur facture {$facture->numero_facture}",
            'journal_id' => $journal->id,
            'exercice_id' => null,
            'entreprise_id' => $entreprise->id,
            'facture_id' => $facture->id,
            'tiers_id' => $avoir->tiers_id,
            'type_ecriture' => 'avoir',
            'type_piece' => $avoir->tag === 'client' ? 'imputation_avoir_client' : 'imputation_avoir_fournisseur',
            'piece_justificative' => $numeroPiece,
            'statut' => 'validee',
            'cree_par' => Auth::id(),
        ]);
        
        $lignes = [];
        
        if ($avoir->tag === 'client') {
            // CLIENT : D 411 (facture origine) / C 411 (facture cible)
            
            $compteClientId = $this->compteTiersService->resoudreCompteClient($avoir->tiers, $entreprise);
            $compteClient = PlanComptableInstance::findOrFail($compteClientId);
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteClient->id,
                'debit' => $montant,
                'credit' => 0,
                'libelle' => "Imputation avoir {$avoir->numero_facture}",
                'numero_compte' => $compteClient->code ?? '411000',
                'date_ecriture' => now(),
                'ordre' => 1,
                'reference' => "Facture origine"
            ];
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteClient->id,
                'debit' => 0,
                'credit' => $montant,
                'libelle' => "Imputation avoir",
                'numero_compte' => $compteClient->code ?? '411000',
                'date_ecriture' => now(),
                'ordre' => 2,
                'reference' => "Facture cible"
            ];
            
        } else {
            // FOURNISSEUR : D 401 (facture cible) / C 401 (facture origine)
            
            $compteFournisseurId = $this->compteTiersService->resoudreCompteFournisseur($avoir->tiers, $entreprise);
            $compteFournisseur = PlanComptableInstance::findOrFail($compteFournisseurId);
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteFournisseur->id,
                'debit' => $montant,
                'credit' => 0,
                'libelle' => "Imputation avoir fournisseur",
                'numero_compte' => $compteFournisseur->code ?? '401000',
                'date_ecriture' => now(),
                'ordre' => 1
            ];
            
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteFournisseur->id,
                'debit' => 0,
                'credit' => $montant,
                'libelle' => "Avoir imputé",
                'numero_compte' => $compteFournisseur->code ?? '401000',
                'date_ecriture' => now(),
                'ordre' => 2
            ];
        }
        
        foreach ($lignes as $ligne) {
            LigneEcritureComptable::create($ligne);
        }
        
        $ecriture->refresh();
        $ecriture->verifierEquilibre();
        
        // Mettre à jour montant_non_lettre
        if ($avoir->tag === 'client') {
            $ecriture->montant_non_lettre = $ecriture->total_debit;
        } else {
            $ecriture->montant_non_lettre = $ecriture->total_credit;
        }
        $ecriture->save();
        
        return $ecriture->id;
    }

    /**
     * ========================================
     * VALIDATIONS MÉTIER
     * ========================================
     */

    /**
     * Valider les lignes d'avoir partiel AVANT transaction
     */
    private function validerLignesAvoirPartiel(int $facture_id, array $lignes_a_avoir): void
    {
        if (empty($lignes_a_avoir)) {
            throw new Exception("Aucune ligne à avoir spécifiée");
        }
        
        foreach ($lignes_a_avoir as $index => $ligneAvoir) {
            // Vérifier structure données
            if (!isset($ligneAvoir['facture_prestation_id'])) {
                throw new Exception("Ligne #{$index} : facture_prestation_id manquant");
            }
            
            if (!isset($ligneAvoir['quantite_avoir']) || $ligneAvoir['quantite_avoir'] <= 0) {
                throw new Exception("Ligne #{$index} : quantite_avoir invalide");
            }
            
            // Vérifier existence ligne
            $ligneOrigine = FacturePrestation::find($ligneAvoir['facture_prestation_id']);
            
            if (!$ligneOrigine) {
                throw new Exception(
                    "Ligne de facture introuvable (ID: {$ligneAvoir['facture_prestation_id']})"
                );
            }
            
            // Vérifier appartenance à facture
            if ($ligneOrigine->facture_id !== $facture_id) {
                throw new Exception(
                    "La ligne #{$index} n'appartient pas à la facture d'origine"
                );
            }
            
            // Vérifier quantité (forcer conversion en int)
            if ((int)$ligneAvoir['quantite_avoir'] > abs((int)$ligneOrigine->quantity)) {
                throw new Exception(
                    "Ligne #{$index} : quantité à avoir ({$ligneAvoir['quantite_avoir']}) " .
                    "dépasse quantité facturée (" . abs((int)$ligneOrigine->quantity) . ")"
                );
            }
        }
    }

    /**
     * Valider création avoir
     */
    private function validerCreationAvoir(Facture $factureOrigine, string $typeAvoir): void
    {
        // Règle 1 : Pas d'avoir sur avoir
        if ($factureOrigine->type === 'avoir') {
            throw new Exception("Impossible de créer un avoir sur un avoir");
        }
        
        // Règle 2 : Facture doit être validée
        if ($factureOrigine->etat_validation_interne !== 'valide_par_hierarchie') {
            throw new Exception("La facture doit être validée pour créer un avoir");
        }
        
        // Règle 3 : Pas de double avoir total
        if ($typeAvoir === 'avoir_total') {
            $avoirTotalExiste = Facture::where('facture_origine_id', $factureOrigine->id)
                ->where('type_avoir', 'avoir_total')
                ->exists();
            
            if ($avoirTotalExiste) {
                throw new Exception("Un avoir total existe déjà pour cette facture");
            }
        }
        
        // Règle 4 : Total avoirs ne doit pas dépasser facture origine
        $totalAvoirs = Facture::where('facture_origine_id', $factureOrigine->id)
            ->where('type', 'avoir')
            ->sum('montant_ttc'); // Négatif
        
        $montantTotalAvoirs = abs((float)$totalAvoirs);
        $montantFactureOrigine = abs((float)$factureOrigine->montant_ttc);
        
        if ($montantTotalAvoirs > $montantFactureOrigine) {
            throw new Exception(
                "Le total des avoirs existants (" . number_format($montantTotalAvoirs, 0, ',', ' ') . " FCFA) " .
                "dépasse déjà le montant de la facture (" . number_format($montantFactureOrigine, 0, ',', ' ') . " FCFA). " .
                "Impossible de créer un nouvel avoir."
            );
        }
    }

    /**
     * ========================================
     * GÉNÉRATION NUMÉROS
     * ========================================
     */

    /**
     * Générer numéro avoir (AVR-YYYY-XXXX)
     */
    private function genererNumeroAvoir(): string
    {
        $annee = date('Y');
        $dernierAvoir = Facture::where('type', 'avoir')
            ->where('type_avoir', '!=', 'note_credit')
            ->where('numero_facture', 'like', "AVR-{$annee}-%")
            ->orderBy('id', 'desc')
            ->first();
        
        if ($dernierAvoir) {
            $numero = (int) substr($dernierAvoir->numero_facture, -4);
            $nouveauNumero = $numero + 1;
        } else {
            $nouveauNumero = 1;
        }
        
        return "AVR-{$annee}-" . str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Générer numéro note de crédit (NC-YYYY-XXXX)
     */
    private function genererNumeroNoteCredit(): string
    {
        $annee = date('Y');
        $derniereNC = Facture::where('type', 'avoir')
            ->where('type_avoir', 'note_credit')
            ->where('numero_facture', 'like', "NC-{$annee}-%")
            ->orderBy('id', 'desc')
            ->first();
        
        if ($derniereNC) {
            $numero = (int) substr($derniereNC->numero_facture, -4);
            $nouveauNumero = $numero + 1;
        } else {
            $nouveauNumero = 1;
        }
        
        return "NC-{$annee}-" . str_pad((string)$nouveauNumero, 4, '0', STR_PAD_LEFT);
    }

    /**
     * ========================================
     * HELPERS COMPTABILITÉ
     * ========================================
     */

    private function getJournal(int $entrepriseId, string $tag): JournalComptable
    {
        $codeJournal = $tag === 'client' ? 'VE' : 'AC';
        
        $journal = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', $codeJournal)
            ->where('actif', true)
            ->first();
            
        if (!$journal) {
            throw new Exception(
                "Le journal comptable \"{$codeJournal}\" n'existe pas ou n'est pas actif pour cette entreprise. " .
                "Veuillez créer ce journal dans la configuration comptable."
            );
        }
        
        return $journal;
    }

    private function getCompte(string $numeroCompte, int $entrepriseId): PlanComptableInstance
    {
        $compte = $this->getCompteOrFallback([$numeroCompte], $entrepriseId);
        if (!$compte) {
            throw new Exception("Compte comptable {$numeroCompte} introuvable et aucun compte par défaut trouvé");
        }
        return $compte;
    }

    /**
     * Cherche un compte par une liste de codes possibles (ex: ['701000', '701']).
     * Filtre par entreprise_id si la colonne existe, sinon recherche globale.
     * Retourne null si aucun code ne correspond.
     */
    private function getCompteOrFallback(array $codes, int $entrepriseId): ?PlanComptableInstance
    {
        foreach ($codes as $code) {
            $compte = PlanComptableInstance::where('code', $code)
                ->where('entreprise_id', $entrepriseId)
                ->first();
            if ($compte) {
                return $compte;
            }
        }
        // Deuxième passage sans filtre entreprise (plan comptable partagé)
        foreach ($codes as $code) {
            $compte = PlanComptableInstance::where('code', $code)->first();
            if ($compte) {
                return $compte;
            }
        }
        return null;
    }

    private function genererIdentifiantEcriture(string $codeJournal): string
    {
        $date = date('Ymd');
        $sequence = (int)DB::table('ecritures_comptables')
            ->where('identifiant', 'like', "{$codeJournal}-{$date}-%")
            ->count() + 1;
        
        return "{$codeJournal}-{$date}-" . str_pad((string)$sequence, 4, '0', STR_PAD_LEFT);
    }

    private function genererNumeroEcriture(int $journalId): int
    {
        $derniereEcriture = EcritureComptable::where('journal_id', $journalId)
            ->orderBy('numero', 'desc')
            ->first();
        
        $dernierNumero = $derniereEcriture ? (int)$derniereEcriture->numero : 0;
        return $dernierNumero + 1;
    }
}
