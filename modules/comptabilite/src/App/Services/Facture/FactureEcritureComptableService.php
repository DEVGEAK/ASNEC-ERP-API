<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Settings\App\Models\Entreprise;
use Asnec\Comptabilite\App\Services\CompteTiersService;
use Asnec\Comptabilite\App\Services\CompteCategoriePrestationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service de génération automatique des écritures comptables
 * 
 * Ce service génère une écriture comptable complète lors de la validation
 * interne d'une facture (fournisseur ou client). Il résout automatiquement les comptes
 * comptables selon la hiérarchie (Tiers → Catégorie → Entreprise) et crée
 * toutes les lignes d'écriture nécessaires :
 * 
 * **Pour les FACTURES FOURNISSEURS (Achats)** :
 * - Fournisseur en CRÉDIT
 * - Charges en DÉBIT
 * - Taxes récupérables en DÉBIT
 * - Journal "AC" (Achats)
 * 
 * **Pour les FACTURES CLIENTS (Ventes)** :
 * - Client en DÉBIT
 * - Produits/Ventes en CRÉDIT
 * - Taxes collectées en CRÉDIT
 * - Journal "VE" (Ventes)
 * 
 * @see DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md pour la documentation complète
 * 
 * @package Asnec\Comptabilite\App\Services\Facture
 */
class FactureEcritureComptableService
{
    protected CompteTiersService $compteTiersService;
    protected CompteCategoriePrestationService $compteCategoriePrestationService;

    public function __construct(
        CompteTiersService $compteTiersService,
        CompteCategoriePrestationService $compteCategoriePrestationService
    ) {
        $this->compteTiersService = $compteTiersService;
        $this->compteCategoriePrestationService = $compteCategoriePrestationService;
    }

    /**
     * Générer l'écriture comptable pour une facture (fournisseur ou client)
     * 
     * Cette méthode crée automatiquement une écriture comptable dans le journal approprié
     * ("AC" pour achats, "VE" pour ventes) avec toutes ses lignes selon la logique :
     * 
     * **Achats** :
     * - Ligne crédit : Compte fournisseur (montant TTC calculé)
     * - Lignes débit : Comptes charges (groupées par compte)
     * - Lignes débit : Comptes taxes récupérables (groupées par taxe + compte)
     * 
     * **Ventes** :
     * - Ligne débit : Compte client (montant TTC calculé)
     * - Lignes crédit : Comptes produits/ventes (groupées par compte)
     * - Lignes crédit : Comptes taxes collectées (groupées par taxe + compte)
     * 
     * La méthode vérifie :
     * - Que la facture peut être comptabilisée (type, tiers, dates)
     * - Que tous les comptes nécessaires sont configurés
     * - Que l'écriture est équilibrée (Débit = Crédit)
     * 
     * En cas d'erreur, une exception est levée avec un message explicite indiquant
     * quel compte est manquant et où le configurer.
     * 
     * @param Facture $facture La facture à comptabiliser
     * @return EcritureComptable L'écriture comptable créée
     * @throws \Exception Si la facture ne peut pas être comptabilisée ou si un compte est manquant
     * 
     * @example
     * ```php
     * $service = app(FactureEcritureComptableService::class);
     * $ecriture = $service->genererEcritureComptable($facture);
     * ```
     */
    public function genererEcritureComptable(Facture $facture): EcritureComptable
    {
        DB::beginTransaction();
        try {
            // Vérifications préalables
            $this->verifierFacture($facture);
            
            // Charger les relations nécessaires
            $facture->load([
                'tiers.entreprise',
                'facture_prestations.prestation.categoriePrestation',
                'facture_prestations.taxes.taxe',
                'facture_prestations.taxes.enfantsTaxes.taxe', // Charger aussi les taxes enfants
            ]);
            
            // Récupération des données nécessaires
            $tiers = $facture->tiers;
            if (!$tiers) {
                throw new \Exception('Le tiers associé à la facture est introuvable');
            }
            
            // Déterminer le type de facture (achat ou vente)
            $isAchat = $tiers->type === 'FOURNISSEUR';
            $isVente = in_array($tiers->type, ['CLIENT', 'PROSPECT']);

            if (!$isAchat && !$isVente) {
                throw new \Exception('Le tiers doit être de type FOURNISSEUR, CLIENT ou PROSPECT pour être comptabilisé');
            }
            
            $entreprise = $this->getEntreprise($tiers);
            $exercice = $this->getExerciceComptable($entreprise->id, $facture->date_facture);
            
            // Résolution des comptes et journal selon le type
            if ($isAchat) {
                // Logique ACHAT
                $journal = $this->getJournalAchat($entreprise->id);
                $compteTiers = $this->compteTiersService->resoudreCompteFournisseur($tiers, $entreprise);
                $lignesProduits = $this->resoudreLignesCharge($facture, $entreprise); // Charges pour achats
                $lignesTaxes = $this->resoudreLignesTaxes($facture, $entreprise, 'achat');
            } else {
                // Logique VENTE
                $journal = $this->getJournalVente($entreprise->id);
                $compteTiers = $this->compteTiersService->resoudreCompteClient($tiers, $entreprise);
                $lignesProduits = $this->resoudreLignesVente($facture, $entreprise); // Produits pour ventes
                $lignesTaxes = $this->resoudreLignesTaxes($facture, $entreprise, 'vente');
            }
            
            // Vérification de l'équilibre
            $this->verifierEquilibre($facture, $lignesProduits, $lignesTaxes, $isAchat);
            
            // Création de l'écriture
            $ecriture = $this->creerEcriture($facture, $entreprise, $journal, $exercice, $isAchat);
            
            // Création des lignes (logique différente selon achat/vente)
            $this->creerLignesEcriture($ecriture, $compteTiers, $lignesProduits, $lignesTaxes, $facture, $isAchat);
            
            // Mise à jour de l'équilibre
            $ecriture->verifierEquilibre();
            
            // Mise à jour du montant non lettré selon le type de facture
            // Pour factures clients (vente) : montant_non_lettre = total_debit (client en débit)
            // Pour factures fournisseurs (achat) : montant_non_lettre = total_credit (fournisseur en crédit)
            if ($isAchat) {
                $ecriture->montant_non_lettre = $ecriture->total_credit; // Fournisseur en crédit
            } else {
                $ecriture->montant_non_lettre = $ecriture->total_debit; // Client en débit
            }
            
            $ecriture->save();
            
            Log::info("Écriture comptable créée pour la facture {$facture->id}", [
                'facture_id' => $facture->id,
                'ecriture_id' => $ecriture->id,
                'identifiant' => $ecriture->identifiant,
            ]);
            
            DB::commit();
            return $ecriture;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur lors de la création de l'écriture comptable", [
                'facture_id' => $facture->id ?? null,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Générer l'écriture comptable pour un avoir (résolution dynamique des comptes)
     *
     * Résout les comptes via les catégories de prestations et la configuration des taxes,
     * de manière identique à la facture d'origine, mais avec Débit/Crédit inversés.
     *
     * CLIENT      : C 411 (client TTC), D produit HT (701...), D taxe (44571...)
     * FOURNISSEUR : D 401 (fournisseur TTC), C charge HT (601...), C taxe (44566...)
     *
     * @param Facture $avoir La facture de type "avoir" avec ses prestations
     * @return EcritureComptable L'écriture comptable créée
     * @throws \Exception Si les comptes ne peuvent pas être résolus ou si l'avoir n'a pas de prestations
     */
    public function genererEcritureAvoir(Facture $avoir): EcritureComptable
    {
        DB::beginTransaction();
        try {
            $avoir->load([
                'tiers.entreprise',
                'facture_prestations.prestation.categoriePrestation',
                'facture_prestations.taxes.taxe',
                'facture_prestations.taxes.enfantsTaxes.taxe',
            ]);

            $tiers = $avoir->tiers;
            if (!$tiers) {
                throw new \Exception("Le tiers associé à l'avoir est introuvable.");
            }
            if (!in_array($tiers->type, ['CLIENT', 'PROSPECT', 'FOURNISSEUR'])) {
                throw new \Exception("Le tiers doit être de type CLIENT, PROSPECT ou FOURNISSEUR.");
            }
            if ($avoir->facture_prestations->isEmpty()) {
                throw new \Exception("L'avoir doit contenir au moins une prestation pour générer une écriture dynamique.");
            }

            $isAchat       = $tiers->type === 'FOURNISSEUR';
            $entreprise    = $this->getEntreprise($tiers);
            $exercice      = $this->getExerciceComptable($entreprise->id, $avoir->date_facture);
            $journal       = $isAchat ? $this->getJournalAchat($entreprise->id) : $this->getJournalVente($entreprise->id);
            $compteTiersId = $isAchat
                ? $this->compteTiersService->resoudreCompteFournisseur($tiers, $entreprise)
                : $this->compteTiersService->resoudreCompteClient($tiers, $entreprise);

            // Résolution dynamique via catégories/taxes (même logique que la facture)
            $lignesProduits = $isAchat
                ? $this->resoudreLignesCharge($avoir, $entreprise)
                : $this->resoudreLignesVente($avoir, $entreprise);
            $lignesTaxes = $this->resoudreLignesTaxes($avoir, $entreprise, $isAchat ? 'achat' : 'vente');

            // Normaliser les montants : les avoirs stockent des valeurs négatives.
            // resoudreLignesVente/Charge → montant_ht = montant_unitaire × quantite, peut être négatif.
            // resoudreLignesTaxes        → montant = montant_taxe stocké directement, négatif sur avoir.
            foreach ($lignesProduits as &$lp) {
                $lp['montant_ht'] = abs($lp['montant_ht']);
            }
            unset($lp);
            foreach ($lignesTaxes as &$lt) {
                $lt['montant'] = abs($lt['montant']);
            }
            unset($lt);

            $typePiece     = $isAchat ? 'avoir_fournisseur' : 'avoir_client';
            $raisonSociale = $tiers->raison_sociale ?? '';

            $ecriture = EcritureComptable::create([
                'identifiant'         => $this->genererIdentifiant(),
                'numero'              => $avoir->numero_facture,
                'entreprise_id'       => $entreprise->id,
                'journal_id'          => $journal->id,
                'exercice_id'         => $exercice?->id,
                'facture_id'          => $avoir->id,
                'tiers_id'            => $avoir->tiers_id,
                'type_ecriture'       => 'avoir',
                'type_piece'          => $typePiece,
                'numero_piece'        => $avoir->numero_facture,
                'date_comptable'      => $avoir->date_facture,
                'date_piece'          => $avoir->date_facture,
                'libelle'             => 'Avoir ' . $raisonSociale . ' - ' . $avoir->numero_facture,
                'statut'              => 'validee',
                'est_equilibree'      => false,
                'piece_justificative' => $avoir->numero_facture,
                'total_debit'         => 0,
                'total_credit'        => 0,
                'ecart'               => 0,
                'montant_lettre'      => 0,
                'montant_non_lettre'  => 0,
                'statut_lettrage'     => 'non_lettre',
                'date_lettrage'       => null,
                'validee_par'         => auth()->id(),
                'date_validation'     => now(),
                'cree_par'            => auth()->id(),
            ]);

            $this->creerLignesAvoir($ecriture, $compteTiersId, $lignesProduits, $lignesTaxes, $avoir, $isAchat);

            // Utiliser la méthode du modèle (somme des lignes réelles) et non la méthode privée du service
            // (qui comparerait avec montant_ttc négatif de l'avoir et ferait échouer la vérification)
            $ecriture->verifierEquilibre();

            // Montant non lettré = côté tiers
            $ecriture->montant_non_lettre = $isAchat
                ? $ecriture->total_debit   // Fournisseur en débit sur l'avoir
                : $ecriture->total_credit; // Client en crédit sur l'avoir

            $ecriture->save();

            Log::info("Écriture avoir générée dynamiquement", [
                'avoir_id'    => $avoir->id,
                'ecriture_id' => $ecriture->id,
                'type'        => $isAchat ? 'fournisseur' : 'client',
            ]);

            DB::commit();
            return $ecriture;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur génération écriture avoir", [
                'avoir_id' => $avoir->id ?? null,
                'erreur'   => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Créer les lignes d'écriture pour un avoir (Débit/Crédit inversé par rapport à la facture)
     *
     * CLIENT      : C 411, D produits HT, D taxes
     * FOURNISSEUR : D 401, C charges HT, C taxes
     */
    private function creerLignesAvoir(
        EcritureComptable $ecriture,
        int $compteTiersId,
        array $lignesProduits,
        array $lignesTaxes,
        Facture $avoir,
        bool $isAchat
    ): void {
        $ordre = 1;

        $totalProduitsHT = array_sum(array_column($lignesProduits, 'montant_ht'));
        $totalTaxes      = array_sum(array_column($lignesTaxes, 'montant'));
        $montantTTC      = abs($totalProduitsHT + $totalTaxes);

        // Charger les codes de comptes en une seule requête
        $compteIds = array_unique(array_merge(
            [$compteTiersId],
            array_column($lignesProduits, 'compte_id'),
            array_column($lignesTaxes, 'compte_id')
        ));
        $comptes = \Asnec\Comptabilite\App\Models\PlanComptableInstance::whereIn('id', $compteIds)
            ->pluck('code', 'id')
            ->toArray();

        $raisonSociale = $avoir->tiers->raison_sociale ?? ($isAchat ? 'Fournisseur' : 'Client');
        $libelleTiers  = $raisonSociale . ' - Avoir ' . $avoir->numero_facture;

        // LIGNE 1 : Tiers (inversé par rapport à la facture)
        if ($isAchat) {
            // Facture achat = C Fournisseur → Avoir achat = D Fournisseur
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id'             => $compteTiersId,
                'numero_compte'         => $comptes[$compteTiersId] ?? null,
                'debit'                 => $montantTTC,
                'credit'                => 0,
                'libelle'               => $libelleTiers,
                'reference'             => $avoir->numero_facture,
                'date_ecriture'         => $avoir->date_facture,
                'ordre'                 => $ordre++,
                'created_by'            => auth()->id(),
            ]);
        } else {
            // Facture vente = D Client → Avoir vente = C Client
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id'             => $compteTiersId,
                'numero_compte'         => $comptes[$compteTiersId] ?? null,
                'debit'                 => 0,
                'credit'                => $montantTTC,
                'libelle'               => $libelleTiers,
                'reference'             => $avoir->numero_facture,
                'date_ecriture'         => $avoir->date_facture,
                'ordre'                 => $ordre++,
                'created_by'            => auth()->id(),
            ]);
        }

        // LIGNES PRODUITS : inversées
        foreach ($lignesProduits as $ligne) {
            $montantHT = abs($ligne['montant_ht']);
            if ($isAchat) {
                // Facture achat = D Charges → Avoir achat = C Charges
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id'             => $ligne['compte_id'],
                    'numero_compte'         => $comptes[$ligne['compte_id']] ?? null,
                    'debit'                 => 0,
                    'credit'                => $montantHT,
                    'libelle'               => $ligne['libelle'],
                    'reference'             => $avoir->numero_facture,
                    'date_ecriture'         => $avoir->date_facture,
                    'ordre'                 => $ordre++,
                    'created_by'            => auth()->id(),
                ]);
            } else {
                // Facture vente = C Produits → Avoir vente = D Produits
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id'             => $ligne['compte_id'],
                    'numero_compte'         => $comptes[$ligne['compte_id']] ?? null,
                    'debit'                 => $montantHT,
                    'credit'                => 0,
                    'libelle'               => $ligne['libelle'],
                    'reference'             => $avoir->numero_facture,
                    'date_ecriture'         => $avoir->date_facture,
                    'ordre'                 => $ordre++,
                    'created_by'            => auth()->id(),
                ]);
            }
        }

        // LIGNES TAXES : inversées
        foreach ($lignesTaxes as $ligne) {
            $montantTaxe = abs($ligne['montant']);
            $libelleTaxe = ($ligne['taxe_nom'] ?? '') . ' (' . ($ligne['taxe_code'] ?? '') . ')';
            if ($isAchat) {
                // Facture achat = D TVA déductible → Avoir achat = C TVA déductible
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id'             => $ligne['compte_id'],
                    'numero_compte'         => $comptes[$ligne['compte_id']] ?? null,
                    'debit'                 => 0,
                    'credit'                => $montantTaxe,
                    'libelle'               => $libelleTaxe,
                    'reference'             => $avoir->numero_facture,
                    'date_ecriture'         => $avoir->date_facture,
                    'taxe_id'               => $ligne['taxe_id'],
                    'ordre'                 => $ordre++,
                    'created_by'            => auth()->id(),
                ]);
            } else {
                // Facture vente = C TVA collectée → Avoir vente = D TVA collectée
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id'             => $ligne['compte_id'],
                    'numero_compte'         => $comptes[$ligne['compte_id']] ?? null,
                    'debit'                 => $montantTaxe,
                    'credit'                => 0,
                    'libelle'               => $libelleTaxe,
                    'reference'             => $avoir->numero_facture,
                    'date_ecriture'         => $avoir->date_facture,
                    'taxe_id'               => $ligne['taxe_id'],
                    'ordre'                 => $ordre++,
                    'created_by'            => auth()->id(),
                ]);
            }
        }
    }

    /**
     * Vérifier que la facture peut être comptabilisée
     * 
     * Vérifie que la facture respecte toutes les conditions nécessaires
     * pour la génération d'une écriture comptable :
     * - Type doit être 'facture' (pas 'proforma')
     * - Tiers doit exister et être de type 'FOURNISSEUR' ou 'CLIENT'
     * - Date de facture obligatoire
     * - Numéro de facture obligatoire
     * - Au moins une prestation requise
     * 
     * @param Facture $facture La facture à vérifier
     * @return void
     * @throws \Exception Si une condition n'est pas respectée
     */
    private function verifierFacture(Facture $facture): void
    {
        if ($facture->type !== 'facture') {
            throw new \Exception('Seules les factures peuvent être comptabilisées (pas les devis)');
        }
        
        if (!$facture->tiers) {
            throw new \Exception('La facture doit être associée à un tiers');
        }
        
        // Utiliser la colonne 'type' (utilisée dans les scopes du modèle Tiers)
        if (!in_array($facture->tiers->type, ['FOURNISSEUR', 'CLIENT', 'PROSPECT'])) {
            throw new \Exception('Le tiers doit être de type FOURNISSEUR, CLIENT ou PROSPECT pour être comptabilisé');
        }
        
        if (!$facture->date_facture) {
            throw new \Exception('La date de facture est obligatoire pour la comptabilisation');
        }
        
        if (!$facture->numero_facture) {
            throw new \Exception('Le numéro de facture est obligatoire pour la comptabilisation');
        }
        
        if ($facture->facture_prestations->isEmpty()) {
            throw new \Exception('La facture doit contenir au moins une prestation');
        }
    }
    
    /**
     * Récupérer l'entreprise (depuis le tiers ou entreprise principale)
     * 
     * Cherche l'entreprise dans l'ordre suivant :
     * 1. Entreprise associée au tiers (tiers->entreprise_id)
     * 2. Entreprise active (actif = true)
     * 3. Première entreprise disponible
     * 
     * @param mixed $tiers Le tiers associé à la facture
     * @return Entreprise L'entreprise trouvée
     * @throws \Exception Si aucune entreprise n'est trouvée
     */
    private function getEntreprise($tiers): Entreprise
    {
        // 1. Cherche sur le tiers
        if ($tiers->entreprise_id && $tiers->entreprise) {
            return $tiers->entreprise;
        }
        
        // 2. Utilise l'entreprise principale/active
        $entreprise = Entreprise::where('actif', true)->first();
        
        if (!$entreprise) {
            $entreprise = Entreprise::first();
        }
        
        if (!$entreprise) {
            throw new \Exception('Aucune entreprise trouvée. Veuillez créer une entreprise.');
        }
        
        return $entreprise;
    }
    
    /**
     * Récupérer le journal "Achats" (code "AC")
     * 
     * Récupère le journal comptable "AC" (Achats) pour l'entreprise donnée.
     * Le journal doit être actif pour être utilisé.
     * 
     * @param int $entrepriseId ID de l'entreprise
     * @return JournalComptable Le journal "AC" (Achats)
     * @throws \Exception Si le journal n'existe pas ou n'est pas actif
     */
    private function getJournalAchat(int $entrepriseId): JournalComptable
    {
        $journal = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'AC')
            ->where('actif', true)
            ->first();
            
        if (!$journal) {
            throw new \Exception(
                'Le journal comptable "AC" (Achats) n\'existe pas ou n\'est pas actif pour cette entreprise. ' .
                'Veuillez créer ce journal dans la configuration comptable.'
            );
        }
        
        return $journal;
    }
    
    /**
     * Récupérer le journal "Ventes" (code "VE")
     * 
     * Récupère le journal comptable "VE" (Ventes) pour l'entreprise donnée.
     * Le journal doit être actif pour être utilisé.
     * 
     * @param int $entrepriseId ID de l'entreprise
     * @return JournalComptable Le journal "VE" (Ventes)
     * @throws \Exception Si le journal n'existe pas ou n'est pas actif
     */
    private function getJournalVente(int $entrepriseId): JournalComptable
    {
        $journal = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'VE')
            ->where('actif', true)
            ->first();
            
        if (!$journal) {
            throw new \Exception(
                'Le journal comptable "VE" (Ventes) n\'existe pas ou n\'est pas actif pour cette entreprise. ' .
                'Veuillez créer ce journal dans la configuration comptable.'
            );
        }
        
        return $journal;
    }
    
    /**
     * Déterminer l'exercice comptable depuis une date
     * 
     * Cherche l'exercice comptable dans l'ordre suivant :
     * 1. Exercice qui contient la date de facture (date_debut <= date <= date_fin)
     * 2. Exercice courant de l'entreprise (est_exercice_courant = true)
     * 
     * Si aucun exercice n'est trouvé, retourne null (l'écriture peut être créée
     * sans exercice, mais un warning sera loggé).
     * 
     * @param int $entrepriseId ID de l'entreprise
     * @param string|\DateTime $dateFacture Date de la facture
     * @return ExerciceComptable|null L'exercice trouvé ou null
     */
    private function getExerciceComptable(int $entrepriseId, $dateFacture): ?ExerciceComptable
    {
        $date = \Carbon\Carbon::parse($dateFacture);
        
        // Cherche l'exercice qui contient la date de facture
        $exercice = ExerciceComptable::where('entreprise_id', $entrepriseId)
            ->where('date_debut', '<=', $date)
            ->where('date_fin', '>=', $date)
            ->where('statut', 'ouvert')
            ->first();
            
        if (!$exercice) {
            // Si pas d'exercice trouvé, utiliser l'exercice courant
            $exercice = ExerciceComptable::where('entreprise_id', $entrepriseId)
                ->where('est_exercice_courant', true)
                ->where('statut', 'ouvert')
                ->first();
        }
        
        // Si toujours pas trouvé, on peut continuer sans exercice (nullable)
        // Un warning sera loggé mais ne bloquera pas la création
        if (!$exercice) {
            Log::warning("Aucun exercice comptable trouvé pour la date {$dateFacture}", [
                'entreprise_id' => $entrepriseId,
                'date_facture' => $dateFacture,
            ]);
        }
        
        return $exercice;
    }
    
    
    /**
     * Résoudre les lignes de charge (par prestation)
     * 
     * Pour chaque prestation de la facture, résout le compte d'achat selon :
     * 1. categorie_prestation.compte_plan_comptable_achat_id
     * 2. entreprise.compte_achat_par_defaut_id
     * 
     * Retourne un tableau de lignes avec :
     * - compte_id : ID du compte d'achat
     * - montant_ht : Montant HT de la prestation
     * - prestation_id : ID de la prestation
     * - libelle : Nom de la prestation
     * - ordre : Ordre d'affichage dans l'écriture
     * 
     * @param Facture $facture La facture avec ses prestations
     * @param Entreprise $entreprise L'entreprise
     * @return array Tableau de lignes de charge
     * @throws \Exception Si une catégorie n'a pas de compte ou si une prestation n'a pas de catégorie
     */
    private function resoudreLignesCharge(Facture $facture, Entreprise $entreprise): array
    {
        $lignes = [];
        
        foreach ($facture->facture_prestations as $facturePrestation) {
            $prestation = $facturePrestation->prestation;
            
            if (!$prestation) {
                throw new \Exception(
                    'La prestation associée à la ligne de facture est introuvable (ID: ' . 
                    $facturePrestation->prestation_id . ')'
                );
            }
            
            $categorie = $prestation->categoriePrestation ?? null;
            
            if (!$categorie) {
                throw new \Exception(
                    'La prestation "' . ($prestation->nom ?? 'ID: ' . $prestation->id) . '" n\'a pas de catégorie associée. ' .
                    'Impossible de déterminer le compte comptable. Veuillez associer une catégorie à cette prestation.'
                );
            }
            
            // Résoudre le compte achat via le service centralisé
            $compteAchatId = $this->compteCategoriePrestationService->resoudreCompteAchat($categorie, $entreprise);
            
            // Calculer le montant HT : montant_prestation (unitaire) × quantity
            $montantUnitaire = $facturePrestation->montant_prestation ?? 0;
            $quantity = $facturePrestation->quantity ?? 1;
            $montantHT = $montantUnitaire * $quantity;
            
            // Log pour debug
            Log::debug('Résolution ligne charge', [
                'facture_prestation_id' => $facturePrestation->id,
                'prestation_id' => $prestation->id,
                'prestation_nom' => $prestation->nom,
                'montant_prestation' => $montantUnitaire,
                'quantity' => $quantity,
                'montant_ht_calcule' => $montantHT,
                'compte_achat_id' => $compteAchatId,
            ]);
            
            // Regrouper par compte_id : si le compte existe déjà, additionner le montant
            $cleCompte = $compteAchatId;
            
            if (isset($lignes[$cleCompte])) {
                // Compte déjà présent : additionner le montant
                $lignes[$cleCompte]['montant_ht'] += $montantHT;
            } else {
                // Nouveau compte : créer une nouvelle ligne
                $ordre = count($lignes) + 2; // +2 car ligne 1 = crédit fournisseur
                $lignes[$cleCompte] = [
                    'compte_id' => $compteAchatId,
                    'montant_ht' => $montantHT,
                    'libelle' => 'Achats', // Libellé générique pour les charges groupées
                    'ordre' => $ordre,
                ];
            }
        }
        
        // Retourner les valeurs du tableau (indexé par compte_id)
        return array_values($lignes);
    }
    
    /**
     * Résoudre les lignes de vente (par prestation)
     * 
     * Pour chaque prestation de la facture, résout le compte de vente selon :
     * 1. categorie_prestation.compte_plan_comptable_vente_id
     * 2. entreprise.compte_vente_par_defaut_id
     * 
     * Retourne un tableau de lignes avec :
     * - compte_id : ID du compte de vente
     * - montant_ht : Montant HT de la prestation
     * - prestation_id : ID de la prestation
     * - libelle : Nom de la prestation
     * - ordre : Ordre d'affichage dans l'écriture
     * 
     * @param Facture $facture La facture avec ses prestations
     * @param Entreprise $entreprise L'entreprise
     * @return array Tableau de lignes de vente
     * @throws \Exception Si une catégorie n'a pas de compte ou si une prestation n'a pas de catégorie
     */
    private function resoudreLignesVente(Facture $facture, Entreprise $entreprise): array
    {
        $lignes = [];
        
        foreach ($facture->facture_prestations as $facturePrestation) {
            $prestation = $facturePrestation->prestation;
            
            if (!$prestation) {
                throw new \Exception(
                    'La prestation associée à la ligne de facture est introuvable (ID: ' . 
                    $facturePrestation->prestation_id . ')'
                );
            }
            
            $categorie = $prestation->categoriePrestation ?? null;
            
            if (!$categorie) {
                throw new \Exception(
                    'La prestation "' . ($prestation->nom ?? 'ID: ' . $prestation->id) . '" n\'a pas de catégorie associée. ' .
                    'Impossible de déterminer le compte comptable. Veuillez associer une catégorie à cette prestation.'
                );
            }
            
            // Résoudre le compte vente via le service centralisé
            $compteVenteId = $this->compteCategoriePrestationService->resoudreCompteVente($categorie, $entreprise);
            
            // Calculer le montant HT : montant_prestation (unitaire) × quantity
            $montantUnitaire = $facturePrestation->montant_prestation ?? 0;
            $quantity = $facturePrestation->quantity ?? 1;
            $montantHT = $montantUnitaire * $quantity;
            
            // Log pour debug
            Log::debug('Résolution ligne vente', [
                'facture_prestation_id' => $facturePrestation->id,
                'prestation_id' => $prestation->id,
                'prestation_nom' => $prestation->nom,
                'montant_prestation' => $montantUnitaire,
                'quantity' => $quantity,
                'montant_ht_calcule' => $montantHT,
                'compte_vente_id' => $compteVenteId,
            ]);
            
            // Regrouper par compte_id : si le compte existe déjà, additionner le montant
            $cleCompte = $compteVenteId;
            
            if (isset($lignes[$cleCompte])) {
                // Compte déjà présent : additionner le montant
                $lignes[$cleCompte]['montant_ht'] += $montantHT;
            } else {
                // Nouveau compte : créer une nouvelle ligne
                $ordre = count($lignes) + 2; // +2 car ligne 1 = débit client
                $lignes[$cleCompte] = [
                    'compte_id' => $compteVenteId,
                    'montant_ht' => $montantHT,
                    'libelle' => 'Ventes', // Libellé générique pour les ventes groupées
                    'ordre' => $ordre,
                ];
            }
        }
        
        // Retourner les valeurs du tableau (indexé par compte_id)
        return array_values($lignes);
    }
    
    /**
     * Résoudre les lignes de taxes (une ligne par taxe)
     * 
     * Pour chaque taxe appliquée sur les prestations, résout le compte selon :
     * 
     * **Pour ACHAT** :
     * - TOUTES les taxes récupérables (TVA, CA, etc.) → utilise taxe.compte_deduction_id
     * - Logique : En achat, toutes les taxes récupérables sont des créances sur l'État → elles vont en DÉBIT
     * 
     * **Pour VENTE** :
     * - TOUTES les taxes (TVA, CA, etc.) → utilise taxe.compte_collecte_id
     * - Logique : En vente, toutes les taxes collectées sont des dettes envers l'État → elles vont en CRÉDIT
     * 
     * Seules les taxes qui ont un compte défini et est_comptabilisable = true
     * sont prises en compte. Une ligne d'écriture est créée pour chaque taxe.
     * 
     * Retourne un tableau de lignes avec :
     * - compte_id : ID du compte (déduction ou collecte selon le type et achat/vente)
     * - montant : Montant de la taxe
     * - taxe_id : ID de la taxe
     * - taxe_nom : Nom de la taxe
     * - taxe_code : Code de la taxe
     * - taux : Taux de la taxe
     * 
     * @param Facture $facture La facture avec ses prestations et taxes
     * @param Entreprise $entreprise L'entreprise
     * @param string $type Type : 'achat' ou 'vente'
     * @return array Tableau de lignes taxes (une par taxe)
     * @throws \Exception Si une taxe n'a pas de compte défini
     */
    private function resoudreLignesTaxes(Facture $facture, Entreprise $entreprise, string $type = 'achat'): array
    {
        $lignesTaxes = [];
        $totalTaxesFacture = 0;
        $totalTaxesCalcule = 0;
        
        foreach ($facture->facture_prestations as $facturePrestation) {
            // Charger toutes les taxes (parentes et enfants) directement depuis la table
            $toutesTaxes = \Asnec\Comptabilite\App\Models\FacturePrestationTaxe::where('facture_prestation_id', $facturePrestation->id)
                ->with('taxe')
                ->get();
            
            Log::debug('Résolution taxes - Prestation', [
                'facture_prestation_id' => $facturePrestation->id,
                'nombre_taxes' => $toutesTaxes->count(),
            ]);
            
            foreach ($toutesTaxes as $factureTaxe) {
                $taxe = $factureTaxe->taxe ?? null;
                
                if (!$taxe) {
                    Log::debug('Taxe ignorée - Taxe non trouvée', [
                        'facture_taxe_id' => $factureTaxe->id,
                    ]);
                    continue; // Ignorer si la taxe n'existe pas
                }
                
                $montantTaxe = $factureTaxe->montant_taxe ?? 0;
                $totalTaxesFacture += $montantTaxe;
                
                $isParent = $factureTaxe->is_parent ?? false;
                $parentTaxeId = $factureTaxe->parent_taxe_id ?? null;
                
                // Si c'est une taxe enfant, récupérer la taxe parente pour utiliser son compte si nécessaire
                $taxeParente = null;
                if (!$isParent && $parentTaxeId) {
                    $factureTaxeParente = \Asnec\Comptabilite\App\Models\FacturePrestationTaxe::with('taxe')
                        ->find($parentTaxeId);
                    $taxeParente = $factureTaxeParente?->taxe;
                    
                    // Si la taxe parente n'est pas comptabilisable, ignorer aussi les enfants
                    if ($taxeParente && !($taxeParente->est_comptabilisable ?? true)) {
                        Log::debug('Taxe ignorée - Taxe parente non comptabilisable', [
                            'facture_taxe_id' => $factureTaxe->id,
                            'taxe_id' => $taxe->id,
                            'taxe_code' => $taxe->code_taxe,
                            'parent_taxe_id' => $parentTaxeId,
                            'parent_taxe_code' => $taxeParente->code_taxe,
                        ]);
                        continue;
                    }
                }
                
                // Vérifier si la taxe elle-même est comptabilisable
                if (!($taxe->est_comptabilisable ?? true)) {
                    Log::debug('Taxe ignorée - Taxe non comptabilisable', [
                        'facture_taxe_id' => $factureTaxe->id,
                        'taxe_id' => $taxe->id,
                        'taxe_code' => $taxe->code_taxe,
                        'montant_ignore' => $montantTaxe,
                    ]);
                    continue; // Ignorer les taxes non comptabilisables
                }
                
                // Déterminer si c'est une TVA (code contient "TVA")
                $isTVA = isset($taxe->code_taxe) && stripos($taxe->code_taxe, 'TVA') !== false;
                
                // Si taxe enfant, vérifier si le parent est une TVA (utiliser le compte du parent)
                if (!$isParent && $taxeParente) {
                    $isTVA = stripos($taxeParente->code_taxe ?? '', 'TVA') !== false;
                }
                
                Log::debug('Résolution taxes - Taxe trouvée', [
                    'facture_taxe_id' => $factureTaxe->id,
                    'taxe_id' => $taxe->id,
                    'taxe_code' => $taxe->code_taxe,
                    'taxe_nom' => $taxe->nom_taxe,
                    'montant_taxe' => $montantTaxe,
                    'is_parent' => $isParent,
                    'parent_taxe_id' => $parentTaxeId,
                    'taxe_parent_code' => $taxeParente?->code_taxe ?? null,
                    'is_tva' => $isTVA,
                    'type' => $type,
                ]);
                
                // Résoudre le compte selon le type (achat ou vente) et le type de taxe
                if ($type === 'achat') {
                    // LOGIQUE ACHAT
                    // Pour les ACHATS, TOUTES les taxes récupérables (TVA, CA, etc.) utilisent compte_deduction_id
                    // Car ce sont des créances sur l'État (actif) → elles vont en DÉBIT
                    $compteId = $taxe->compte_deduction_id;
                    
                    // Si taxe enfant sans compte, utiliser le compte du parent
                    if (!$compteId && !$isParent && $taxeParente) {
                        $compteId = $taxeParente->compte_deduction_id;
                    }
                    
                    // Si pas défini sur la taxe, cherche sur l'entreprise (pour TVA uniquement)
                    if (!$compteId && $isTVA) {
                        $compteId = $entreprise->compte_tva_deductible_par_defaut_id;
                    }
                    
                    if (!$compteId) {
                        // Pour TVA, erreur explicite
                        if ($isTVA) {
                            throw new \Exception(
                                'Le compte TVA déductible n\'est pas défini pour la taxe "' . $taxe->nom_taxe . '" (code: ' . $taxe->code_taxe . '). ' .
                                'Veuillez configurer le compte de déduction sur la taxe ' .
                                'ou définir un compte TVA déductible par défaut sur l\'entreprise.'
                            );
                        } else {
                            // Pour autres taxes récupérables (CA, etc.), erreur aussi car elles doivent avoir compte_deduction_id
                            throw new \Exception(
                                'Le compte de déduction n\'est pas défini pour la taxe récupérable "' . $taxe->nom_taxe . '" (code: ' . $taxe->code_taxe . '). ' .
                                'Veuillez configurer le compte de déduction sur la taxe. ' .
                                'En achat, toutes les taxes récupérables (TVA, CA, etc.) doivent utiliser compte_deduction_id.'
                            );
                        }
                    }
                } else {
                    // LOGIQUE VENTE
                    // Pour les ventes, toutes les taxes utilisent compte_collecte_id (TVA collectée, etc.)
                    $compteId = $taxe->compte_collecte_id;
                    
                    // Si taxe enfant sans compte, utiliser le compte du parent
                    if (!$compteId && !$isParent && $taxeParente) {
                        $compteId = $taxeParente->compte_collecte_id;
                    }
                    
                    // Si TVA et pas défini, utiliser le compte par défaut de l'entreprise
                    if (!$compteId && $isTVA) {
                        $compteId = $entreprise->compte_tva_collectee_par_defaut_id;
                    }
                    
                    if (!$compteId) {
                        if ($isTVA) {
                            throw new \Exception(
                                'Le compte TVA collectée n\'est pas défini pour la taxe "' . $taxe->nom_taxe . '" (code: ' . $taxe->code_taxe . '). ' .
                                'Veuillez configurer le compte de collecte sur la taxe ' .
                                'ou définir un compte TVA collectée par défaut sur l\'entreprise.'
                            );
                        } else {
                            throw new \Exception(
                                'Le compte de collecte n\'est pas défini pour la taxe "' . $taxe->nom_taxe . '" (code: ' . $taxe->code_taxe . '). ' .
                                'Veuillez configurer le compte de collecte sur la taxe. ' .
                                'En vente, toutes les taxes comptabilisables doivent avoir un compte_collecte_id.'
                            );
                        }
                    }
                }
                
                // Regrouper par taxe_id + compte_id : créer une clé unique
                $cleTaxe = $taxe->id . '_' . $compteId;
                
                if (isset($lignesTaxes[$cleTaxe])) {
                    // Taxe déjà présente : additionner le montant
                    $lignesTaxes[$cleTaxe]['montant'] += $montantTaxe;
                } else {
                    // Nouvelle taxe : créer une nouvelle ligne
                    $lignesTaxes[$cleTaxe] = [
                        'compte_id' => $compteId,
                        'montant' => $montantTaxe,
                        'taxe_id' => $taxe->id,
                        'taxe_nom' => $taxe->nom_taxe,
                        'taxe_code' => $taxe->code_taxe,
                        'taux' => $taxe->taux,
                        'is_tva' => $isTVA,
                        'is_parent' => $isParent,
                    ];
                }
                
                $totalTaxesCalcule += $montantTaxe;
                
                Log::debug('Taxe ajoutée à l\'écriture', [
                    'compte_id' => $compteId,
                    'montant' => $montantTaxe,
                    'taxe_code' => $taxe->code_taxe,
                    'is_tva' => $isTVA,
                    'is_parent' => $isParent,
                ]);
            }
        }
        
        Log::info('Résolution taxes - Résumé', [
            'facture_id' => $facture->id,
            'total_taxes_facture' => $facture->montant_tva ?? 0,
            'total_taxes_toutes_taxes' => $totalTaxesFacture,
            'total_taxes_calcule' => $totalTaxesCalcule,
            'nombre_lignes_taxes' => count($lignesTaxes),
        ]);
        
        // Retourner les valeurs du tableau (indexé par taxe_id + compte_id)
        return array_values($lignesTaxes);
    }
    
    /**
     * Vérifier l'équilibre comptable avant création
     * 
     * Vérifie que le total débit (montant TTC) est égal au total crédit
     * (charges HT + TVA). Une tolérance de 0.01€ est acceptée pour les
     * arrondis de calcul.
     * 
     * @param Facture $facture La facture
     * @param array $lignesCharge Lignes de charge (crédit)
     * @param array $lignesTVA Lignes TVA (crédit)
     * @return void
     * @throws \Exception Si l'écriture n'est pas équilibrée
     */
    private function verifierEquilibre(Facture $facture, array $lignesProduits, array $lignesTaxes, bool $isAchat = true): void
    {
        // Calculer le TTC depuis les lignes résolues (HT + taxes comptabilisées uniquement)
        $totalProduitsHT = 0;
        foreach ($lignesProduits as $ligne) {
            $totalProduitsHT += $ligne['montant_ht'];
        }

        $totalTaxes = 0;
        foreach ($lignesTaxes as $ligne) {
            $totalTaxes += $ligne['montant'];
        }

        $montantTTCCalcule = $totalProduitsHT + $totalTaxes;

        // Vérification 1 : cohérence interne des lignes (Débit = Crédit)
        // ACHAT  : Débit = Charges HT + Taxes  |  Crédit = Fournisseur TTC
        // VENTE  : Débit = Client TTC            |  Crédit = Produits HT + Taxes
        // Par construction ces deux membres sont égaux, mais on les calcule séparément
        // pour que la comparaison reste explicite en cas de future évolution.
        $totalDebit  = $isAchat ? ($totalProduitsHT + $totalTaxes) : $montantTTCCalcule;
        $totalCredit = $isAchat ? $montantTTCCalcule : ($totalProduitsHT + $totalTaxes);

        $ecartInterne = abs($totalDebit - $totalCredit);

        // Vérification 2 : cohérence avec le montant_ttc stocké sur la facture
        // Détecte les écarts entre le TTC enregistré et la somme des lignes/taxes résolues.
        $montantTTCFacture = (float) ($facture->montant_ttc ?? 0);
        $ecartAvecFacture  = abs($montantTTCCalcule - $montantTTCFacture);

        Log::info('Vérification équilibre écriture comptable', [
            'facture_id'            => $facture->id,
            'type'                  => $isAchat ? 'achat' : 'vente',
            'facture_montant_ht'    => $facture->montant_ht ?? 0,
            'facture_montant_tva'   => $facture->montant_tva ?? 0,
            'facture_montant_ttc'   => $montantTTCFacture,
            'total_produits_ht'     => $totalProduitsHT,
            'total_taxes'           => $totalTaxes,
            'montant_ttc_calcule'   => $montantTTCCalcule,
            'ecart_interne'         => $ecartInterne,
            'ecart_avec_facture'    => $ecartAvecFacture,
            'nombre_lignes_produits'=> count($lignesProduits),
            'nombre_lignes_taxes'   => count($lignesTaxes),
            'details_lignes_produits' => $lignesProduits,
            'details_lignes_taxes'  => $lignesTaxes,
        ]);

        // Tolérance de 0.01 € pour les arrondis
        if ($ecartInterne > 0.01) {
            throw new \Exception(
                "L'écriture n'est pas équilibrée (déséquilibre interne). " .
                "Débit : " . number_format($totalDebit, 2, ',', ' ') . " €, " .
                "Crédit : " . number_format($totalCredit, 2, ',', ' ') . " €. " .
                "Écart : " . number_format($ecartInterne, 2, ',', ' ') . " €. " .
                "Veuillez vérifier les montants de la facture."
            );
        }

        if ($ecartAvecFacture > 0.01) {
            throw new \Exception(
                "Le total des lignes comptabilisées (" . number_format($montantTTCCalcule, 2, ',', ' ') . " €) " .
                "ne correspond pas au montant TTC de la facture (" . number_format($montantTTCFacture, 2, ',', ' ') . " €). " .
                "Écart : " . number_format($ecartAvecFacture, 2, ',', ' ') . " €. " .
                "Vérifiez que toutes les taxes comptabilisables sont correctement configurées " .
                "et que les montants des lignes de la facture sont cohérents avec le total TTC."
            );
        }
    }
    
    /**
     * Créer l'écriture comptable principale
     * 
     * Crée l'enregistrement principal de l'écriture comptable avec toutes
     * les informations nécessaires. L'écriture est créée avec le statut
     * 'validee' car elle est générée lors de la validation de la facture.
     * 
     * @param Facture $facture La facture source
     * @param Entreprise $entreprise L'entreprise
     * @param JournalComptable $journal Le journal ("AC" pour achats, "VE" pour ventes)
     * @param ExerciceComptable|null $exercice L'exercice comptable (peut être null)
     * @param bool $isAchat true si achat, false si vente
     * @return EcritureComptable L'écriture créée
     */
    private function creerEcriture(
        Facture $facture,
        Entreprise $entreprise,
        JournalComptable $journal,
        ?ExerciceComptable $exercice,
        bool $isAchat = true
    ): EcritureComptable {
        // Générer l'identifiant unique
        $identifiant = $this->genererIdentifiant();
        
        // Utiliser le numéro de facture comme numéro de pièce
        $numeroPiece = $facture->numero_facture;
        
        // Déterminer le type de pièce
        $typePiece = $isAchat ? 'facture_fournisseur' : 'facture_client';
        
        // Calculer le montant non lettré initial
        // Pour les factures clients (vente) : montant_non_lettre = total_debit (client en débit)
        // Pour les factures fournisseurs (achat) : montant_non_lettre = total_credit (fournisseur en crédit)
        // On initialise à 0, sera mis à jour après calcul des totaux
        
        $ecriture = EcritureComptable::create([
            'identifiant' => $identifiant,
            'numero' => $facture->numero_facture, // Numéro de la facture
            'entreprise_id' => $entreprise->id,
            'journal_id' => $journal->id,
            'exercice_id' => $exercice?->id,
            'facture_id' => $facture->id,
            'tiers_id' => $facture->tiers_id, // Tiers associé (client ou fournisseur)
            'type_ecriture' => 'facture', // Type d'écriture : facture
            'numero_piece' => $numeroPiece,
            'date_comptable' => $facture->date_facture,
            'date_piece' => $facture->date_facture,
            'libelle' => 'Facture ' . ($facture->tiers->raison_sociale ?? '') . ' - ' . $facture->numero_facture,
            'statut' => 'validee',
            'est_equilibree' => false, // Sera mis à jour après création des lignes
            'piece_justificative' => $facture->numero_facture,
            'type_piece' => $typePiece,
            'total_debit' => 0, // Sera calculé
            'total_credit' => 0, // Sera calculé
            'ecart' => 0,
            // Champs de lettrage initialisés
            'montant_lettre' => 0, // Aucun montant lettré au départ
            'montant_non_lettre' => 0, // Sera mis à jour après calcul des totaux
            'statut_lettrage' => 'non_lettre', // Statut initial : non lettré
            'date_lettrage' => null, // Pas de date de lettrage au départ
            'validee_par' => auth()->id(),
            'date_validation' => now(),
            'cree_par' => auth()->id(),
        ]);
        
        return $ecriture;
    }
    
    /**
     * Créer toutes les lignes d'écriture comptable
     * 
     * Crée les lignes selon la logique (achat ou vente) :
     * 
     * **ACHAT** :
     * 1. Ligne crédit : Compte fournisseur (montant TTC calculé)
     * 2. Lignes débit : Comptes charges (groupées par compte)
     * 3. Lignes débit : Comptes taxes (groupées par taxe + compte)
     * 
     * **VENTE** :
     * 1. Ligne débit : Compte client (montant TTC calculé)
     * 2. Lignes crédit : Comptes produits/ventes (groupées par compte)
     * 3. Lignes crédit : Comptes taxes (groupées par taxe + compte)
     * 
     * Chaque ligne contient :
     * - Le compte comptable (compte_id)
     * - Le numéro de compte (numero_compte)
     * - Le montant débit ou crédit
     * - Le libellé descriptif
     * - La référence (numéro de facture)
     * - La date d'écriture
     * - Les références optionnelles (prestation_id, taxe_id)
     * 
     * @param EcritureComptable $ecriture L'écriture parente
     * @param int $compteTiersId ID du compte tiers (fournisseur ou client)
     * @param array $lignesProduits Lignes produits (charges pour achat, ventes pour vente)
     * @param array $lignesTaxes Lignes taxes à créer (une par taxe)
     * @param Facture $facture La facture source
     * @param bool $isAchat true si achat, false si vente
     * @return void
     */
    private function creerLignesEcriture(
        EcritureComptable $ecriture,
        int $compteTiersId,
        array $lignesProduits,
        array $lignesTaxes,
        Facture $facture,
        bool $isAchat = true
    ): void {
        $ordre = 1;
        
        // Calculer le montant TTC réel (Produits HT + Taxes comptabilisées)
        // Car montant_ttc de la facture peut inclure d'autres taxes non comptabilisées
        $totalProduitsHT = 0;
        foreach ($lignesProduits as $ligne) {
            $totalProduitsHT += $ligne['montant_ht'];
        }
        
        $totalTaxes = 0;
        foreach ($lignesTaxes as $ligne) {
            $totalTaxes += $ligne['montant'];
        }
        
        $montantTTCCalcule = $totalProduitsHT + $totalTaxes;
        
        // Récupérer les numéros de comptes pour toutes les lignes
        $compteIds = array_merge(
            [$compteTiersId],
            array_column($lignesProduits, 'compte_id'),
            array_column($lignesTaxes, 'compte_id')
        );
        $compteIds = array_unique($compteIds);
        
        // Charger tous les comptes avec leur code
        $comptes = \Asnec\Comptabilite\App\Models\PlanComptableInstance::whereIn('id', $compteIds)
            ->pluck('code', 'id')
            ->toArray();
        
        // LIGNE 1: Tiers (Fournisseur ou Client)
        $raisonSociale = $facture->tiers->raison_sociale ?? ($isAchat ? 'Fournisseur' : 'Client');
        $libelleTiers = $raisonSociale . ' - Facture ' . $facture->numero_facture;
        
        if ($isAchat) {
            // ACHAT : Fournisseur en CRÉDIT
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTiersId,
                'numero_compte' => $comptes[$compteTiersId] ?? null,
                'debit' => 0,
                'credit' => $montantTTCCalcule,
                'libelle' => $libelleTiers,
                'reference' => $facture->numero_facture,
                'date_ecriture' => $facture->date_facture,
                'ordre' => $ordre++,
                'created_by' => auth()->id(),
            ]);
        } else {
            // VENTE : Client en DÉBIT
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTiersId,
                'numero_compte' => $comptes[$compteTiersId] ?? null,
                'debit' => $montantTTCCalcule,
                'credit' => 0,
                'libelle' => $libelleTiers,
                'reference' => $facture->numero_facture,
                'date_ecriture' => $facture->date_facture,
                'ordre' => $ordre++,
                'created_by' => auth()->id(),
            ]);
        }
        
        // LIGNES PRODUITS: Charges (achat) ou Ventes (vente)
        foreach ($lignesProduits as $ligne) {
            if ($isAchat) {
                // ACHAT : Charges en DÉBIT
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id' => $ligne['compte_id'],
                    'numero_compte' => $comptes[$ligne['compte_id']] ?? null,
                    'debit' => $ligne['montant_ht'],
                    'credit' => 0,
                    'libelle' => $ligne['libelle'],
                    'reference' => $facture->numero_facture,
                    'date_ecriture' => $facture->date_facture,
                    'ordre' => $ordre++,
                    'created_by' => auth()->id(),
                ]);
            } else {
                // VENTE : Produits en CRÉDIT
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id' => $ligne['compte_id'],
                    'numero_compte' => $comptes[$ligne['compte_id']] ?? null,
                    'debit' => 0,
                    'credit' => $ligne['montant_ht'],
                    'libelle' => $ligne['libelle'],
                    'reference' => $facture->numero_facture,
                    'date_ecriture' => $facture->date_facture,
                    'ordre' => $ordre++,
                    'created_by' => auth()->id(),
                ]);
            }
        }
        
        // LIGNES TAXES
        foreach ($lignesTaxes as $ligne) {
            // Libellé simplifié : utiliser le nom de la taxe ou le code
            $libelleTaxe = $ligne['taxe_nom'] . ' (' . $ligne['taxe_code'] . ')';
            
            if ($isAchat) {
                // ACHAT : Taxes récupérables en DÉBIT
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id' => $ligne['compte_id'],
                    'numero_compte' => $comptes[$ligne['compte_id']] ?? null,
                    'debit' => $ligne['montant'],
                    'credit' => 0,
                    'libelle' => $libelleTaxe,
                    'reference' => $facture->numero_facture,
                    'date_ecriture' => $facture->date_facture,
                    'taxe_id' => $ligne['taxe_id'],
                    'ordre' => $ordre++,
                    'created_by' => auth()->id(),
                ]);
            } else {
                // VENTE : Taxes collectées en CRÉDIT
                LigneEcritureComptable::create([
                    'ecriture_comptable_id' => $ecriture->id,
                    'compte_id' => $ligne['compte_id'],
                    'numero_compte' => $comptes[$ligne['compte_id']] ?? null,
                    'debit' => 0,
                    'credit' => $ligne['montant'],
                    'libelle' => $libelleTaxe,
                    'reference' => $facture->numero_facture,
                    'date_ecriture' => $facture->date_facture,
                    'taxe_id' => $ligne['taxe_id'],
                    'ordre' => $ordre++,
                    'created_by' => auth()->id(),
                ]);
            }
        }
    }
    
    /**
     * Générer un identifiant unique pour l'écriture
     * 
     * Génère un identifiant au format : EC-YYYY-NNNNNN
     * - EC : Préfixe "Écriture Comptable"
     * - YYYY : Année en cours
     * - NNNNNN : Numéro séquentiel sur 6 chiffres (commence à 000001)
     * 
     * L'identifiant est unique pour l'année en cours. En cas de collision
     * (très rare), le numéro est incrémenté jusqu'à trouver un identifiant libre.
     * 
     * @return string Identifiant unique (ex: EC-2024-000001)
     */
    private function genererIdentifiant(): string
    {
        $prefix = 'EC';
        $annee = date('Y');
        
        // Compter les écritures de l'année en cours
        $count = EcritureComptable::whereYear('created_at', $annee)->count();
        $numero = str_pad($count + 1, 6, '0', STR_PAD_LEFT);
        
        $identifiant = "{$prefix}-{$annee}-{$numero}";
        
        // Vérifier l'unicité (au cas où)
        while (EcritureComptable::where('identifiant', $identifiant)->exists()) {
            $count++;
            $numero = str_pad($count + 1, 6, '0', STR_PAD_LEFT);
            $identifiant = "{$prefix}-{$annee}-{$numero}";
        }
        
        return $identifiant;
    }
}
