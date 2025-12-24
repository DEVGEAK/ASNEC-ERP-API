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
use Asnec\Comptabilite\App\Models\Entreprise;
use Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService;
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

    public function __construct(FactureEcritureComptableService $ecritureService)
    {
        $this->ecritureService = $ecritureService;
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
                
                'etat_validation_interne' => 'valide_par_hierarchie',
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
            
            // 7. Créer écriture comptable
            $this->creerEcritureAvoir($avoir->id, $factureOrigine->tag);
            
            DB::commit();
            
            Log::info("Avoir total créé", [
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
                'etat_validation_interne' => 'valide_par_hierarchie',
                'statut_avoir' => 'non_traite',
                'created_by' => Auth::id()
            ]);
            
            // 6. Créer lignes avec quantités partielles
            $montantHTTotal = 0.0;
            $montantTVATotal = 0.0;
            
            foreach ($lignes_a_avoir as $ligneAvoir) {
                $ligneOrigine = FacturePrestation::with('taxes')->findOrFail($ligneAvoir['facture_prestation_id']);
                
                // Calculer montant ligne (forcer conversion en float)
                $prixUnitaire = abs((float)$ligneOrigine->montant_prestation) / abs((float)$ligneOrigine->quantity);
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
            
            // 8. Créer écriture comptable
            $this->creerEcritureAvoir($avoir->id, $factureOrigine->tag);
            
            DB::commit();
            
            Log::info("Avoir partiel créé", [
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
                
                'etat_validation_interne' => 'valide_par_hierarchie',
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
            
            // 6. Créer écriture comptable
            $this->creerEcritureAvoir($avoir->id, $tag);
            
            DB::commit();
            
            Log::info("Note de crédit créée", [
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
            
            if ($facture->type !== 'facture') {
                throw new Exception("Le document cible n'est pas une facture");
            }
            
            if ($avoir->tiers_id !== $facture->tiers_id) {
                throw new Exception("Les tiers sont différents");
            }
            
            if ($avoir->tag !== $facture->tag) {
                throw new Exception("Les types sont incompatibles (client vs fournisseur)");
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
     */
    private function creerEcritureAvoir(int $avoir_id, string $tag): int
    {
        $avoir = Facture::with(['tiers.entreprise', 'facture_prestations'])->findOrFail($avoir_id);
        $tiers = $avoir->tiers;
        
        if (!$tiers) {
            throw new Exception("Tiers introuvable pour l'avoir");
        }
        
        // Récupérer entreprise (comme dans FactureEcritureComptableService)
        $entreprise = null;
        if ($tiers->entreprise_id && $tiers->entreprise) {
            $entreprise = $tiers->entreprise;
        } else {
            $entreprise = Entreprise::where('actif', true)->first();
            if (!$entreprise) {
                $entreprise = Entreprise::first();
            }
        }
        
        if (!$entreprise) {
            throw new Exception("Entreprise introuvable");
        }
        
        $journal = $this->getJournal($entreprise->id, $tag);
        
        // Créer écriture
        $ecriture = EcritureComptable::create([
            'identifiant' => $this->genererIdentifiantEcriture($journal->code),
            'numero' => $this->genererNumeroEcriture($journal->id),
            'numero_piece' => $avoir->numero_facture,
            'date_comptable' => $avoir->date_facture,
            'date_piece' => $avoir->date_facture,
            'libelle' => "Avoir {$avoir->numero_facture}",
            'journal_id' => $journal->id,
            'exercice_comptable_id' => null, // Pas d'exercice
            'entreprise_id' => $entreprise->id,
            'facture_id' => $avoir->id,
            'tiers_id' => $avoir->tiers_id,
            'type_ecriture' => 'avoir',
            'type_piece' => $tag === 'client' ? 'avoir_client' : 'avoir_fournisseur',
            'piece_justificative' => $avoir->numero_facture,
            'statut' => 'validee',
            'created_by' => Auth::id()
        ]);
        
        $lignes = [];
        
        if ($tag === 'client') {
            // AVOIR CLIENT : Annulation vente
            // D 701 Ventes (-) → CRÉDIT
            // D 443 TVA collectée (-) → CRÉDIT
            //    C 411 Clients → DÉBIT
            
            $compteVente = $this->getCompte('701000', $entreprise->id);
            $compteTVA = $this->getCompte('443000', $entreprise->id);
            $compteClientId = $this->resoudreCompteClient($tiers, $entreprise);
            $compteClient = PlanComptableInstance::findOrFail($compteClientId);
            
            $montantHT = abs((float)$avoir->montant_ht);
            $montantTVA = abs((float)$avoir->montant_tva);
            $montantTTC = abs((float)$avoir->montant_ttc);
            
            // Ligne 1 : CRÉDIT 701 (annulation vente)
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteVente->id,
                'debit' => 0,
                'credit' => $montantHT,
                'libelle' => "Avoir {$avoir->numero_facture}",
                'numero_compte' => $compteVente->code ?? '701000',
                'date_ecriture' => $avoir->date_facture,
                'ordre' => 1
            ];
            
            // Ligne 2 : CRÉDIT 443 (annulation TVA)
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTVA->id,
                'debit' => 0,
                'credit' => $montantTVA,
                'libelle' => "TVA avoir",
                'numero_compte' => $compteTVA->code ?? '443000',
                'date_ecriture' => $avoir->date_facture,
                'ordre' => 2
            ];
            
            // Ligne 3 : DÉBIT 411
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteClient->id,
                'debit' => $montantTTC,
                'credit' => 0,
                'libelle' => "Avoir client",
                'numero_compte' => $compteClient->code ?? '411000',
                'date_ecriture' => $avoir->date_facture,
                'ordre' => 3
            ];
            
        } else {
            // AVOIR FOURNISSEUR : Retour achat
            // D 401 Fournisseurs → DÉBIT
            //    C 601 Achats (-) → CRÉDIT
            //    C 445 TVA récupérable (-) → CRÉDIT
            
            $compteFournisseurId = $this->resoudreCompteFournisseur($tiers, $entreprise);
            $compteFournisseur = PlanComptableInstance::findOrFail($compteFournisseurId);
            $compteAchat = $this->getCompte('601000', $entreprise->id);
            $compteTVA = $this->getCompte('445000', $entreprise->id);
            
            $montantHT = abs((float)$avoir->montant_ht);
            $montantTVA = abs((float)$avoir->montant_tva);
            $montantTTC = abs((float)$avoir->montant_ttc);
            
            // Ligne 1 : DÉBIT 401
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteFournisseur->id,
                'debit' => $montantTTC,
                'credit' => 0,
                'libelle' => "Avoir fournisseur",
                'numero_compte' => $compteFournisseur->code ?? '401000',
                'date_ecriture' => $avoir->date_facture,
                'ordre' => 1
            ];
            
            // Ligne 2 : CRÉDIT 601 (annulation achat)
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteAchat->id,
                'debit' => 0,
                'credit' => $montantHT,
                'libelle' => "Retour achat",
                'numero_compte' => $compteAchat->code ?? '601000',
                'date_ecriture' => $avoir->date_facture,
                'ordre' => 2
            ];
            
            // Ligne 3 : CRÉDIT 445 (annulation TVA)
            $lignes[] = [
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTVA->id,
                'debit' => 0,
                'credit' => $montantTVA,
                'libelle' => "TVA retour",
                'numero_compte' => $compteTVA->code ?? '445000',
                'date_ecriture' => $avoir->date_facture,
                'ordre' => 3
            ];
        }
        
        // Créer toutes les lignes
        foreach ($lignes as $ligne) {
            LigneEcritureComptable::create($ligne);
        }
        
        // Mettre à jour équilibre
        $ecriture->refresh();
        $ecriture->verifierEquilibre();
        
        return $ecriture->id;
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
            'exercice_comptable_id' => null, // Pas d'exercice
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
            
            $compteClientId = $this->resoudreCompteClient($avoir->tiers, $entreprise);
            $compteClient = PlanComptableInstance::findOrFail($compteClientId);
            $compteTresorerieId = $this->getCompteTresorerie($journal_id);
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
            
            $compteTresorerieId = $this->getCompteTresorerie($journal_id);
            $compteTresorerie = PlanComptableInstance::findOrFail($compteTresorerieId);
            $compteFournisseurId = $this->resoudreCompteFournisseur($avoir->tiers, $entreprise);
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
            'exercice_comptable_id' => null, // Pas d'exercice
            'entreprise_id' => $entreprise->id,
            'facture_id' => $facture->id,
            'tiers_id' => $avoir->tiers_id,
            'type_ecriture' => 'avoir',
            'type_piece' => $avoir->tag === 'client' ? 'imputation_avoir_client' : 'imputation_avoir_fournisseur',
            'piece_justificative' => $numeroPiece,
            'statut' => 'validee',
            'created_by' => Auth::id()
        ]);
        
        $lignes = [];
        
        if ($avoir->tag === 'client') {
            // CLIENT : D 411 (facture origine) / C 411 (facture cible)
            
            $compteClientId = $this->resoudreCompteClient($avoir->tiers, $entreprise);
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
            
            $compteFournisseurId = $this->resoudreCompteFournisseur($avoir->tiers, $entreprise);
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
     * Générer numéro avoir (AV-YYYY-XXXX)
     */
    private function genererNumeroAvoir(): string
    {
        $annee = date('Y');
        $dernierAvoir = Facture::where('type', 'avoir')
            ->where('type_avoir', '!=', 'note_credit')
            ->where('numero_facture', 'like', "AV-{$annee}-%")
            ->orderBy('id', 'desc')
            ->first();
        
        if ($dernierAvoir) {
            $numero = (int) substr($dernierAvoir->numero_facture, -4);
            $nouveauNumero = $numero + 1;
        } else {
            $nouveauNumero = 1;
        }
        
        return "AV-{$annee}-" . str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);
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
        // Chercher par code (numero_compte correspond au code dans plan_comptable)
        $compte = PlanComptableInstance::where('code', $numeroCompte)->first();
        
        // Si pas trouvé, utiliser l'ID 1 par défaut
        if (!$compte) {
            $compte = PlanComptableInstance::find(1);
            if (!$compte) {
                throw new Exception("Compte comptable {$numeroCompte} introuvable et aucun compte par défaut (ID 1) trouvé");
            }
        }
        
        return $compte;
    }

    private function resoudreCompteClient($tiers, $entreprise): int
    {
        // 1. Cherche sur le tiers
        if ($tiers->compte_client_id) {
            return $tiers->compte_client_id;
        }
        
        // 2. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_client_par_defaut_id) {
            return $entreprise->compte_client_par_defaut_id;
        }
        
        // 3. Si toujours pas trouvé, utiliser compte par défaut 411000
        $compte = PlanComptableInstance::where('code', '411000')->first();
        
        if ($compte) {
            return $compte->id;
        }
        
        // 4. Si toujours pas trouvé, utiliser l'ID 1 par défaut
        $compteDefaut = PlanComptableInstance::find(1);
        if ($compteDefaut) {
            return $compteDefaut->id;
        }
        
        throw new Exception(
            'Le compte client n\'est pas défini. ' .
            'Veuillez configurer le compte client sur le tiers "' . $tiers->raison_sociale . '" ' .
            'ou définir un compte client par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
    }

    private function resoudreCompteFournisseur($tiers, $entreprise): int
    {
        // 1. Cherche sur le tiers
        if ($tiers->compte_fournisseur_id) {
            return $tiers->compte_fournisseur_id;
        }
        
        // 2. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_fournisseur_par_defaut_id) {
            return $entreprise->compte_fournisseur_par_defaut_id;
        }
        
        // 3. Si toujours pas trouvé, utiliser compte par défaut 401000
        $compte = PlanComptableInstance::where('code', '401000')->first();
        
        if ($compte) {
            return $compte->id;
        }
        
        // 4. Si toujours pas trouvé, utiliser l'ID 1 par défaut
        $compteDefaut = PlanComptableInstance::find(1);
        if ($compteDefaut) {
            return $compteDefaut->id;
        }
        
        throw new Exception(
            'Le compte fournisseur n\'est pas défini. ' .
            'Veuillez configurer le compte fournisseur sur le tiers "' . $tiers->raison_sociale . '" ' .
            'ou définir un compte fournisseur par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
    }

    /**
     * Récupérer compte trésorerie selon journal
     */
    private function getCompteTresorerie(int $journalId): int
    {
        $journal = JournalComptable::findOrFail($journalId);
        
        // 1. Vérifier si journal a compte trésorerie configuré directement
        if ($journal->compte_tresorerie_id) {
            return $journal->compte_tresorerie_id;
        }
        
        // 2. Sinon, déterminer compte selon type de journal
        $numeroCompteDefaut = match($journal->type_journal ?? 'banque') {
            'banque' => '521000',           // Banques locales
            'caisse' => '571000',           // Caisse
            'mobile_money' => '523000',     // CCP / Mobile Money
            default => '521000'             // Par défaut : Banque
        };
        
        // 3. Chercher compte dans plan comptable par code
        $compte = PlanComptableInstance::where('code', $numeroCompteDefaut)->first();
        
        if ($compte) {
            return $compte->id;
        }
        
        // 4. Si pas trouvé, utiliser l'ID 1 par défaut
        $compteDefaut = PlanComptableInstance::find(1);
        if ($compteDefaut) {
            return $compteDefaut->id;
        }
        
        // 5. Erreur si compte introuvable
        throw new Exception(
            "Compte trésorerie ({$numeroCompteDefaut}) introuvable. " .
            "Veuillez configurer le compte trésorerie sur le journal \"{$journal->libelle}\" " .
            "ou créer le compte {$numeroCompteDefaut} dans le plan comptable."
        );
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
