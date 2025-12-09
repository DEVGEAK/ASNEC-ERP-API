<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service de génération automatique des écritures comptables
 * 
 * Ce service génère une écriture comptable complète lors de la validation
 * interne d'une facture fournisseur. Il résout automatiquement les comptes
 * comptables selon la hiérarchie (Tiers → Catégorie → Entreprise) et crée
 * toutes les lignes d'écriture nécessaires (Fournisseur, Charges, TVA).
 * 
 * @see DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md pour la documentation complète
 * 
 * @package Asnec\Comptabilite\App\Services\Facture
 */
class FactureEcritureComptableService
{
    /**
     * Générer l'écriture comptable pour une facture fournisseur
     * 
     * Cette méthode crée automatiquement une écriture comptable dans le journal
     * "AC" (Achats) avec toutes ses lignes :
     * - Ligne débit : Compte fournisseur (montant TTC)
     * - Lignes crédit : Comptes charges (par prestation/catégorie)
     * - Lignes crédit : Comptes TVA déductible (regroupées par compte)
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
                'facture_prestations.prestation.categorie_prestation',
                'facture_prestations.taxes.taxe',
            ]);
            
            // Récupération des données nécessaires
            $tiers = $facture->tiers;
            if (!$tiers) {
                throw new \Exception('Le tiers associé à la facture est introuvable');
            }
            
            $entreprise = $this->getEntreprise($tiers);
            $journal = $this->getJournalAchat($entreprise->id);
            $exercice = $this->getExerciceComptable($entreprise->id, $facture->date_facture);
            
            // Résolution des comptes
            $compteFournisseur = $this->resoudreCompteFournisseur($tiers, $entreprise);
            $lignesCharge = $this->resoudreLignesCharge($facture, $entreprise);
            $lignesTVA = $this->resoudreLignesTVA($facture, $entreprise);
            
            // Vérification de l'équilibre
            $this->verifierEquilibre($facture, $lignesCharge, $lignesTVA);
            
            // Création de l'écriture
            $ecriture = $this->creerEcriture($facture, $entreprise, $journal, $exercice);
            
            // Création des lignes
            $this->creerLignesEcriture($ecriture, $compteFournisseur, $lignesCharge, $lignesTVA, $facture);
            
            // Mise à jour de l'équilibre
            $ecriture->verifierEquilibre();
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
     * Vérifier que la facture peut être comptabilisée
     * 
     * Vérifie que la facture respecte toutes les conditions nécessaires
     * pour la génération d'une écriture comptable :
     * - Type doit être 'facture' (pas 'proforma')
     * - Tiers doit exister et être de type 'FOURNISSEUR'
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
        
        if ($facture->tiers->type_tiers !== 'FOURNISSEUR') {
            throw new \Exception('Seules les factures fournisseurs peuvent être comptabilisées');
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
     * Résoudre le compte fournisseur selon la hiérarchie
     * 
     * Ordre de priorité :
     * 1. tiers.compte_fournisseur_id (compte spécifique au tiers)
     * 2. entreprise.compte_fournisseur_par_defaut_id (compte par défaut)
     * 
     * Si aucun compte n'est trouvé, lève une exception avec un message
     * explicite indiquant où configurer le compte.
     * 
     * @param mixed $tiers Le tiers associé à la facture
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte fournisseur
     * @throws \Exception Si le compte n'est pas défini
     */
    private function resoudreCompteFournisseur($tiers, Entreprise $entreprise): int
    {
        // 1. Cherche sur le tiers
        if ($tiers->compte_fournisseur_id) {
            return $tiers->compte_fournisseur_id;
        }
        
        // 2. Cherche sur l'entreprise (compte par défaut)
        if ($entreprise->compte_fournisseur_par_defaut_id) {
            return $entreprise->compte_fournisseur_par_defaut_id;
        }
        
        // 3. Si toujours pas trouvé, erreur
        throw new \Exception(
            'Le compte fournisseur n\'est pas défini. ' .
            'Veuillez configurer le compte fournisseur sur le tiers "' . $tiers->raison_sociale . '" ' .
            'ou définir un compte fournisseur par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
        );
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
            
            $categorie = $prestation->categorie_prestation ?? null;
            
            if (!$categorie) {
                throw new \Exception(
                    'La prestation "' . ($prestation->nom ?? 'ID: ' . $prestation->id) . '" n\'a pas de catégorie associée. ' .
                    'Impossible de déterminer le compte comptable. Veuillez associer une catégorie à cette prestation.'
                );
            }
            
            // Résoudre le compte achat
            $compteAchatId = $categorie->compte_plan_comptable_achat_id;
            
            // Si pas défini sur la catégorie, cherche sur l'entreprise
            if (!$compteAchatId) {
                $compteAchatId = $entreprise->compte_achat_par_defaut_id;
            }
            
            if (!$compteAchatId) {
                throw new \Exception(
                    'Le compte d\'achat n\'est pas défini pour la catégorie "' . $categorie->name . '". ' .
                    'Veuillez configurer le compte d\'achat sur la catégorie de prestation ' .
                    'ou définir un compte d\'achat par défaut sur l\'entreprise.'
                );
            }
            
            $lignes[] = [
                'compte_id' => $compteAchatId,
                'montant_ht' => $facturePrestation->montant_ht ?? 0,
                'prestation_id' => $prestation->id,
                'libelle' => $prestation->nom ?? 'Prestation ' . $prestation->id,
                'ordre' => count($lignes) + 2, // +2 car ligne 1 = débit fournisseur
            ];
        }
        
        return $lignes;
    }
    
    /**
     * Résoudre les lignes TVA (regroupées par compte TVA)
     * 
     * Pour chaque taxe appliquée sur les prestations, vérifie que le code_taxe
     * contient "TVA", puis résout le compte TVA selon :
     * 1. taxe.compte_deduction_id (si code_taxe contient "TVA")
     * 2. entreprise.compte_tva_deductible_par_defaut_id
     * 
     * Seules les taxes dont le code_taxe contient "TVA" sont prises en compte.
     * Les taxes sont regroupées par compte TVA (plusieurs taxes peuvent utiliser
     * le même compte). Le montant total est additionné pour chaque compte.
     * 
     * Retourne un tableau de lignes avec :
     * - compte_id : ID du compte TVA déductible
     * - montant : Montant total de la TVA (regroupé)
     * - taxe_id : ID de la taxe (première trouvée)
     * - taxe_nom : Nom de la taxe
     * - taux : Taux de la taxe
     * 
     * @param Facture $facture La facture avec ses prestations et taxes
     * @param Entreprise $entreprise L'entreprise
     * @return array Tableau de lignes TVA regroupées par compte
     * @throws \Exception Si une taxe TVA n'a pas de compte de déduction
     */
    private function resoudreLignesTVA(Facture $facture, Entreprise $entreprise): array
    {
        $tvaParCompte = [];
        
        foreach ($facture->facture_prestations as $facturePrestation) {
            $taxes = $facturePrestation->taxes ?? collect();
            
            foreach ($taxes as $factureTaxe) {
                $taxe = $factureTaxe->taxe ?? null;
                
                if (!$taxe) {
                    continue; // Ignorer si la taxe n'existe pas
                }
                
                // Vérifier que le code_taxe contient "TVA" (insensible à la casse)
                if (!isset($taxe->code_taxe) || stripos($taxe->code_taxe, 'TVA') === false) {
                    continue; // Ignorer les taxes qui ne sont pas des TVA
                }
                
                // Résoudre le compte TVA déductible
                $compteTVAId = $taxe->compte_deduction_id;
                
                // Si pas défini sur la taxe, cherche sur l'entreprise
                if (!$compteTVAId) {
                    $compteTVAId = $entreprise->compte_tva_deductible_par_defaut_id;
                }
                
                if (!$compteTVAId) {
                    throw new \Exception(
                        'Le compte TVA déductible n\'est pas défini pour la taxe "' . $taxe->nom_taxe . '" (code: ' . $taxe->code_taxe . '). ' .
                        'Veuillez configurer le compte de déduction sur la taxe ' .
                        'ou définir un compte TVA déductible par défaut sur l\'entreprise.'
                    );
                }
                
                // Regrouper par compte TVA (plusieurs taxes peuvent utiliser le même compte)
                if (!isset($tvaParCompte[$compteTVAId])) {
                    $tvaParCompte[$compteTVAId] = [
                        'compte_id' => $compteTVAId,
                        'montant' => 0,
                        'taxe_id' => $taxe->id,
                        'taxe_nom' => $taxe->nom_taxe,
                        'taux' => $taxe->taux,
                    ];
                }
                
                $tvaParCompte[$compteTVAId]['montant'] += $factureTaxe->montant_taxe ?? 0;
            }
        }
        
        return array_values($tvaParCompte);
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
    private function verifierEquilibre(Facture $facture, array $lignesCharge, array $lignesTVA): void
    {
        $totalDebit = $facture->montant_ttc ?? 0;
        $totalCredit = 0;
        
        foreach ($lignesCharge as $ligne) {
            $totalCredit += $ligne['montant_ht'];
        }
        
        foreach ($lignesTVA as $ligne) {
            $totalCredit += $ligne['montant'];
        }
        
        $ecart = abs($totalDebit - $totalCredit);
        
        // Tolérance de 0.01€ pour les arrondis
        if ($ecart > 0.01) {
            throw new \Exception(
                "L'écriture n'est pas équilibrée. " .
                "Débit: " . number_format($totalDebit, 2, ',', ' ') . "€, " .
                "Crédit: " . number_format($totalCredit, 2, ',', ' ') . "€, " .
                "Écart: " . number_format($ecart, 2, ',', ' ') . "€. " .
                "Veuillez vérifier les montants de la facture."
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
     * @param JournalComptable $journal Le journal "AC" (Achats)
     * @param ExerciceComptable|null $exercice L'exercice comptable (peut être null)
     * @return EcritureComptable L'écriture créée
     */
    private function creerEcriture(
        Facture $facture,
        Entreprise $entreprise,
        JournalComptable $journal,
        ?ExerciceComptable $exercice
    ): EcritureComptable {
        // Générer l'identifiant unique
        $identifiant = $this->genererIdentifiant();
        
        // Utiliser le numéro de facture fournisseur comme numéro de pièce
        $numeroPiece = $facture->numero_facture;
        
        $ecriture = EcritureComptable::create([
            'identifiant' => $identifiant,
            'entreprise_id' => $entreprise->id,
            'journal_id' => $journal->id,
            'exercice_id' => $exercice?->id,
            'facture_id' => $facture->id,
            'numero_piece' => $numeroPiece,
            'date_comptable' => $facture->date_facture,
            'date_piece' => $facture->date_facture,
            'libelle' => 'Facture ' . ($facture->tiers->raison_sociale ?? '') . ' - ' . $facture->numero_facture,
            'statut' => 'validee',
            'est_equilibree' => false, // Sera mis à jour après création des lignes
            'piece_justificative' => $facture->numero_facture,
            'type_piece' => 'facture_fournisseur',
            'total_debit' => 0, // Sera calculé
            'total_credit' => 0, // Sera calculé
            'ecart' => 0,
            'validee_par' => auth()->id(),
            'date_validation' => now(),
            'cree_par' => auth()->id(),
        ]);
        
        return $ecriture;
    }
    
    /**
     * Créer toutes les lignes d'écriture comptable
     * 
     * Crée les lignes dans l'ordre suivant :
     * 1. Ligne débit : Compte fournisseur (montant TTC)
     * 2. Lignes crédit : Comptes charges (une par prestation)
     * 3. Lignes crédit : Comptes TVA (regroupées par compte)
     * 
     * Chaque ligne contient :
     * - Le compte comptable
     * - Le montant débit ou crédit
     * - Le libellé descriptif
     * - La référence (numéro de facture)
     * - La date d'écriture
     * - Les références optionnelles (prestation_id, taxe_id)
     * 
     * @param EcritureComptable $ecriture L'écriture parente
     * @param int $compteFournisseurId ID du compte fournisseur
     * @param array $lignesCharge Lignes de charge à créer
     * @param array $lignesTVA Lignes TVA à créer
     * @param Facture $facture La facture source
     * @return void
     */
    private function creerLignesEcriture(
        EcritureComptable $ecriture,
        int $compteFournisseurId,
        array $lignesCharge,
        array $lignesTVA,
        Facture $facture
    ): void {
        $ordre = 1;
        
        // LIGNE 1: Débit Fournisseur
        LigneEcritureComptable::create([
            'ecriture_comptable_id' => $ecriture->id,
            'compte_id' => $compteFournisseurId,
            'debit' => $facture->montant_ttc ?? 0,
            'credit' => 0,
            'libelle' => 'Facture ' . $facture->numero_facture,
            'reference' => $facture->numero_facture,
            'date_ecriture' => $facture->date_facture,
            'ordre' => $ordre++,
            'created_by' => auth()->id(),
        ]);
        
        // LIGNES 2-N: Crédit Charges (par prestation)
        foreach ($lignesCharge as $ligne) {
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $ligne['compte_id'],
                'debit' => 0,
                'credit' => $ligne['montant_ht'],
                'libelle' => $ligne['libelle'],
                'reference' => $facture->numero_facture,
                'date_ecriture' => $facture->date_facture,
                'prestation_id' => $ligne['prestation_id'],
                'ordre' => $ligne['ordre'],
                'created_by' => auth()->id(),
            ]);
        }
        
        // LIGNES TVA: Crédit TVA (regroupées par compte)
        foreach ($lignesTVA as $ligne) {
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $ligne['compte_id'],
                'debit' => 0,
                'credit' => $ligne['montant'],
                'libelle' => 'TVA ' . $ligne['taxe_nom'] . ' ' . number_format($ligne['taux'], 2) . '%',
                'reference' => $facture->numero_facture,
                'date_ecriture' => $facture->date_facture,
                'taxe_id' => $ligne['taxe_id'],
                'ordre' => $ordre++,
                'created_by' => auth()->id(),
            ]);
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
