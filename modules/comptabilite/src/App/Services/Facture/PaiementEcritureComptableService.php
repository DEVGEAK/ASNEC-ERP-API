<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Models\Paiement;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Models\Entreprise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service de génération automatique des écritures comptables pour les paiements
 * 
 * Ce service génère une écriture comptable complète lors de l'enregistrement
 * d'un paiement (client ou fournisseur). Il résout automatiquement les comptes
 * comptables selon la hiérarchie et crée toutes les lignes d'écriture nécessaires :
 * 
 * **Pour les PAIEMENTS CLIENTS (entrants)** :
 * - Client en CRÉDIT (diminution de la créance - actif diminue)
 * - Trésorerie (banque, caisse) en DÉBIT (augmentation de la trésorerie - actif augmente)
 * - Journal selon le moyen de paiement (BQ, CA, etc.)
 * 
 * **Pour les PAIEMENTS FOURNISSEURS (sortants)** :
 * - Fournisseur en DÉBIT (diminution de la dette - passif diminue)
 * - Trésorerie (banque, caisse) en CRÉDIT (diminution de la trésorerie - actif diminue)
 * - Journal selon le moyen de paiement
 * 
 * @see DOCUMENTATION_LETTRAGE_COMPTABLE.md pour la documentation complète
 * 
 * @package Asnec\Comptabilite\App\Services\Facture
 */
class PaiementEcritureComptableService
{
    /**
     * Générer l'écriture comptable pour un paiement (client ou fournisseur)
     * 
     * Cette méthode crée automatiquement une écriture comptable dans le journal approprié
     * (selon le moyen de paiement) avec toutes ses lignes selon la logique :
     * 
     * **Paiements Clients (entrants)** :
     * - Ligne crédit : Compte client (montant du paiement) - diminution de la créance (actif diminue)
     * - Ligne débit : Compte de trésorerie (banque, caisse, etc.) - augmentation de la trésorerie (actif augmente)
     * 
     * **Paiements Fournisseurs (sortants)** :
     * - Ligne débit : Compte fournisseur (montant du paiement) - diminution de la dette (passif diminue)
     * - Ligne crédit : Compte de trésorerie (banque, caisse, etc.) - diminution de la trésorerie (actif diminue)
     * 
     * La méthode vérifie :
     * - Que le paiement peut être comptabilisé (type, tiers, dates, montant)
     * - Que tous les comptes nécessaires sont configurés
     * - Que l'écriture est équilibrée (Débit = Crédit)
     * 
     * En cas d'erreur, une exception est levée avec un message explicite indiquant
     * quel compte est manquant et où le configurer.
     * 
     * @param Paiement $paiement Le paiement à comptabiliser
     * @return EcritureComptable L'écriture comptable créée
     * @throws \Exception Si le paiement ne peut pas être comptabilisé ou si un compte est manquant
     * 
     * @example
     * ```php
     * $service = app(PaiementEcritureComptableService::class);
     * $ecriture = $service->genererEcritureComptable($paiement);
     * ```
     */
    public function genererEcritureComptable(Paiement $paiement): EcritureComptable
    {
        DB::beginTransaction();
        try {
            // 1. Vérifier que le paiement peut être comptabilisé
            $this->verifierPaiement($paiement);
            
            // 2. Charger les relations nécessaires
            $paiement->load(['tiers', 'moyenPaiement.journal', 'entreprise']);
            
            // 3. Récupérer l'entreprise
            $entreprise = $this->getEntreprise($paiement);
            
            // 4. Récupérer le journal comptable (depuis le moyen de paiement)
            $journal = $this->getJournal($paiement, $entreprise);
            
            // 5. Récupérer le compte de trésorerie (depuis le journal)
            $compteTresorerieId = $this->getCompteTresorerie($journal, $entreprise);
            
            // 6. Récupérer le compte tiers (client ou fournisseur)
            $compteTiersId = $this->getCompteTiers($paiement, $entreprise);
            
            // 7. Déterminer l'exercice comptable
            $exercice = $this->getExercice($paiement->date_paiement ?? now(), $entreprise);
            
            // 8. Créer l'écriture comptable principale
            $ecriture = $this->creerEcriture($paiement, $entreprise, $journal, $exercice);
            
            // 9. Créer les lignes d'écriture
            $this->creerLignesEcriture($ecriture, $compteTiersId, $compteTresorerieId, $paiement);
            
            // 10. Vérifier l'équilibre
            $this->verifierEquilibre($ecriture);
            
            // 11. Calculer le montant non lettré
            $this->calculerMontantNonLettre($ecriture, $paiement);
            
            DB::commit();
            
            Log::info('Écriture comptable de paiement créée avec succès', [
                'paiement_id' => $paiement->id,
                'ecriture_id' => $ecriture->id,
                'type' => $paiement->type,
                'montant' => $paiement->montant,
            ]);
            
            return $ecriture;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la génération de l\'écriture comptable de paiement', [
                'paiement_id' => $paiement->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
    
    /**
     * Vérifier que le paiement peut être comptabilisé
     * 
     * Vérifie :
     * - Que le paiement a un montant > 0
     * - Que le paiement a un tiers associé
     * - Que le paiement a un moyen de paiement
     * - Que le type est valide (entrant ou sortant)
     * 
     * @param Paiement $paiement Le paiement à vérifier
     * @return void
     * @throws \Exception Si le paiement ne peut pas être comptabilisé
     */
    private function verifierPaiement(Paiement $paiement): void
    {
        if (!$paiement->tiers_id) {
            throw new \Exception('Le paiement doit être associé à un tiers (client ou fournisseur)');
        }
        
        if (!$paiement->moyen_paiement_id) {
            throw new \Exception('Le paiement doit être associé à un moyen de paiement');
        }
        
        if (!in_array($paiement->type, ['entrant', 'sortant'])) {
            throw new \Exception('Le type de paiement doit être "entrant" ou "sortant"');
        }
        
        if ($paiement->montant <= 0) {
            throw new \Exception('Le montant du paiement doit être supérieur à 0');
        }
        
        if (!$paiement->date_paiement) {
            throw new \Exception('Le paiement doit avoir une date de paiement');
        }
    }
    
    /**
     * Récupérer l'entreprise (depuis le paiement ou entreprise principale)
     * 
     * Cherche l'entreprise dans l'ordre suivant :
     * 1. Entreprise associée au paiement (paiement->entreprise_id)
     * 2. Entreprise associée au tiers (tiers->entreprise_id)
     * 3. Entreprise active (actif = true)
     * 4. Première entreprise disponible
     * 
     * @param Paiement $paiement Le paiement
     * @return Entreprise L'entreprise trouvée
     * @throws \Exception Si aucune entreprise n'est trouvée
     */
    private function getEntreprise(Paiement $paiement): Entreprise
    {
        // 1. Cherche sur le paiement
        if ($paiement->entreprise_id && $paiement->entreprise) {
            return $paiement->entreprise;
        }
        
        // 2. Cherche sur le tiers
        if ($paiement->tiers && $paiement->tiers->entreprise_id) {
            $entreprise = Entreprise::find($paiement->tiers->entreprise_id);
            if ($entreprise) {
                return $entreprise;
            }
        }
        
        // 3. Utilise l'entreprise principale/active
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
     * Récupérer le journal comptable depuis le moyen de paiement
     * 
     * Le journal est déterminé par le moyen de paiement (moyen_paiement->journal_id).
     * Si le moyen de paiement n'a pas de journal, une exception est levée.
     * 
     * @param Paiement $paiement Le paiement
     * @param Entreprise $entreprise L'entreprise
     * @return JournalComptable Le journal comptable
     * @throws \Exception Si le journal n'existe pas ou n'est pas actif
     */
    private function getJournal(Paiement $paiement, Entreprise $entreprise): JournalComptable
    {
        $moyenPaiement = $paiement->moyenPaiement;
        
        if (!$moyenPaiement) {
            throw new \Exception('Le moyen de paiement associé au paiement est introuvable');
        }
        
        $journal = $moyenPaiement->journal;
        
        if (!$journal) {
            throw new \Exception(
                'Le moyen de paiement "' . $moyenPaiement->name . '" n\'a pas de journal comptable associé. ' .
                'Veuillez configurer un journal sur le moyen de paiement.'
            );
        }
        
        if (!$journal->actif) {
            throw new \Exception(
                'Le journal comptable "' . $journal->libelle . '" (code: ' . $journal->code . ') n\'est pas actif. ' .
                'Veuillez activer ce journal dans la configuration comptable.'
            );
        }
        
        // Vérifier que le journal appartient à la même entreprise
        if ($journal->entreprise_id != $entreprise->id) {
            throw new \Exception(
                'Le journal comptable "' . $journal->libelle . '" n\'appartient pas à l\'entreprise "' . $entreprise->raison_sociale . '".'
            );
        }
        
        return $journal;
    }
    
    /**
     * Récupérer le compte de trésorerie depuis le journal
     * 
     * Le compte de trésorerie est déterminé par le journal (journal->compte_tresorerie_id).
     * Si le journal n'a pas de compte de trésorerie, une exception est levée.
     * 
     * @param JournalComptable $journal Le journal comptable
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte de trésorerie
     * @throws \Exception Si le compte de trésorerie n'existe pas
     */
    private function getCompteTresorerie(JournalComptable $journal, Entreprise $entreprise): int
    {
        $compteTresorerieId = $journal->compte_tresorerie_id;
        
        if (!$compteTresorerieId) {
            throw new \Exception(
                'Le journal comptable "' . $journal->libelle . '" (code: ' . $journal->code . ') n\'a pas de compte de trésorerie associé. ' .
                'Veuillez configurer le compte de trésorerie sur le journal comptable.'
            );
        }
        
        // Vérifier que le compte existe
        $compte = \Asnec\Comptabilite\App\Models\PlanComptableInstance::find($compteTresorerieId);
        
        if (!$compte) {
            throw new \Exception(
                'Le compte de trésorerie (ID: ' . $compteTresorerieId . ') associé au journal "' . $journal->libelle . '" n\'existe pas. ' .
                'Veuillez vérifier la configuration du journal comptable.'
            );
        }
        
        return $compteTresorerieId;
    }
    
    /**
     * Récupérer le compte tiers (client ou fournisseur)
     * 
     * Pour les paiements entrants (clients) : utilise tiers->compte_client_id
     * Pour les paiements sortants (fournisseurs) : utilise tiers->compte_fournisseur_id
     * 
     * Si le compte n'est pas défini sur le tiers, cherche sur l'entreprise.
     * Si toujours pas trouvé, une exception est levée.
     * 
     * @param Paiement $paiement Le paiement
     * @param Entreprise $entreprise L'entreprise
     * @return int ID du compte tiers
     * @throws \Exception Si le compte tiers n'est pas défini
     */
    private function getCompteTiers(Paiement $paiement, Entreprise $entreprise): int
    {
        $tiers = $paiement->tiers;
        
        if (!$tiers) {
            throw new \Exception('Le tiers associé au paiement est introuvable');
        }
        
        if ($paiement->type === 'entrant') {
            // Paiement client : utiliser compte_client_id
            $compteTiersId = $tiers->compte_client_id;
            
            // Si pas défini sur le tiers, cherche sur l'entreprise
            if (!$compteTiersId) {
                $compteTiersId = $entreprise->compte_client_par_defaut_id ?? null;
            }
            
            if (!$compteTiersId) {
                throw new \Exception(
                    'Le compte client n\'est pas défini. ' .
                    'Veuillez configurer le compte client sur le tiers "' . $tiers->raison_sociale . '" ' .
                    'ou définir un compte client par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
                );
            }
        } else {
            // Paiement fournisseur : utiliser compte_fournisseur_id
            $compteTiersId = $tiers->compte_fournisseur_id;
            
            // Si pas défini sur le tiers, cherche sur l'entreprise
            if (!$compteTiersId) {
                $compteTiersId = $entreprise->compte_fournisseur_par_defaut_id ?? null;
            }
            
            if (!$compteTiersId) {
                throw new \Exception(
                    'Le compte fournisseur n\'est pas défini. ' .
                    'Veuillez configurer le compte fournisseur sur le tiers "' . $tiers->raison_sociale . '" ' .
                    'ou définir un compte fournisseur par défaut sur l\'entreprise "' . $entreprise->raison_sociale . '".'
                );
            }
        }
        
        return $compteTiersId;
    }
    
    /**
     * Déterminer l'exercice comptable depuis une date
     * 
     * Cherche l'exercice comptable dans l'ordre suivant :
     * 1. Exercice qui contient la date de paiement (date_debut <= date <= date_fin)
     * 2. Exercice courant de l'entreprise (est_exercice_courant = true)
     * 3. Exercice le plus récent de l'entreprise
     * 
     * @param \DateTime|string $date La date de paiement
     * @param Entreprise $entreprise L'entreprise
     * @return ExerciceComptable|null L'exercice trouvé (peut être null)
     */
    private function getExercice($date, Entreprise $entreprise): ?ExerciceComptable
    {
        if (is_string($date)) {
            $date = new \DateTime($date);
        }
        
        // 1. Cherche l'exercice qui contient la date
        $exercice = ExerciceComptable::where('entreprise_id', $entreprise->id)
            ->where('date_debut', '<=', $date->format('Y-m-d'))
            ->where('date_fin', '>=', $date->format('Y-m-d'))
            ->first();
        
        if ($exercice) {
            return $exercice;
        }
        
        // 2. Cherche l'exercice courant
        $exercice = ExerciceComptable::where('entreprise_id', $entreprise->id)
            ->where('est_exercice_courant', true)
            ->first();
        
        if ($exercice) {
            return $exercice;
        }
        
        // 3. Cherche l'exercice le plus récent
        $exercice = ExerciceComptable::where('entreprise_id', $entreprise->id)
            ->orderBy('date_debut', 'desc')
            ->first();
        
        return $exercice;
    }
    
    /**
     * Créer l'écriture comptable principale
     * 
     * Crée l'enregistrement principal de l'écriture comptable avec toutes
     * les informations nécessaires. L'écriture est créée avec le statut
     * 'validee' car elle est générée lors de l'enregistrement du paiement.
     * 
     * @param Paiement $paiement Le paiement source
     * @param Entreprise $entreprise L'entreprise
     * @param JournalComptable $journal Le journal (selon le moyen de paiement)
     * @param ExerciceComptable|null $exercice L'exercice comptable (peut être null)
     * @return EcritureComptable L'écriture créée
     */
    private function creerEcriture(
        Paiement $paiement,
        Entreprise $entreprise,
        JournalComptable $journal,
        ?ExerciceComptable $exercice
    ): EcritureComptable {
        // Générer l'identifiant unique
        $identifiant = $this->genererIdentifiant();
        
        // Utiliser le numéro de paiement comme numéro de pièce
        $numeroPiece = $paiement->ref ?? 'PAY-' . $paiement->id;
        
        // Déterminer le type de pièce
        $typePiece = $paiement->type === 'entrant' ? 'paiement_client' : 'paiement_fournisseur';
        
        // Libellé de l'écriture
        $raisonSociale = $paiement->tiers->raison_sociale ?? ($paiement->type === 'entrant' ? 'Client' : 'Fournisseur');
        $libelle = 'Paiement ' . $raisonSociale . ' - ' . ($paiement->ref ?? 'N°' . $paiement->id);
        
        $ecriture = EcritureComptable::create([
            'identifiant' => $identifiant,
            'numero' => $paiement->ref ?? 'PAY-' . $paiement->id, // Numéro du paiement
            'entreprise_id' => $entreprise->id,
            'journal_id' => $journal->id,
            'exercice_id' => $exercice?->id,
            'paiement_id' => $paiement->id, // Lien avec le paiement
            'tiers_id' => $paiement->tiers_id, // Tiers associé (client ou fournisseur)
            'type_ecriture' => 'paiement', // Type d'écriture : paiement
            'numero_piece' => $numeroPiece,
            'date_comptable' => $paiement->date_paiement ?? now(),
            'date_piece' => $paiement->date_paiement ?? now(),
            'libelle' => $libelle,
            'statut' => 'validee',
            'est_equilibree' => false, // Sera mis à jour après création des lignes
            'piece_justificative' => $paiement->ref ?? 'PAY-' . $paiement->id,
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
     * Crée les lignes selon la logique :
     * 
     * **PAIEMENTS CLIENTS (entrants)** :
     * 1. Ligne crédit : Compte client (montant du paiement)
     * 2. Ligne débit : Compte de trésorerie (montant du paiement)
     * 
     * **PAIEMENTS FOURNISSEURS (sortants)** :
     * 1. Ligne débit : Compte fournisseur (montant du paiement)
     * 2. Ligne crédit : Compte de trésorerie (montant du paiement)
     * 
     * @param EcritureComptable $ecriture L'écriture parente
     * @param int $compteTiersId ID du compte tiers (client ou fournisseur)
     * @param int $compteTresorerieId ID du compte de trésorerie
     * @param Paiement $paiement Le paiement source
     * @return void
     */
    private function creerLignesEcriture(
        EcritureComptable $ecriture,
        int $compteTiersId,
        int $compteTresorerieId,
        Paiement $paiement
    ): void {
        // Récupérer les numéros de comptes
        $comptes = \Asnec\Comptabilite\App\Models\PlanComptableInstance::whereIn('id', [$compteTiersId, $compteTresorerieId])
            ->pluck('code', 'id')
            ->toArray();
        
        $raisonSociale = $paiement->tiers->raison_sociale ?? ($paiement->type === 'entrant' ? 'Client' : 'Fournisseur');
        $libelleTiers = 'Paiement ' . $raisonSociale . ' - ' . ($paiement->ref ?? 'N°' . $paiement->id);
        $libelleTresorerie = 'Paiement ' . ($paiement->moyenPaiement->name ?? '') . ' - ' . ($paiement->ref ?? 'N°' . $paiement->id);
        
        if ($paiement->type === 'entrant') {
            // PAIEMENT CLIENT (entrant) : Client en CRÉDIT (actif diminue), Trésorerie en DÉBIT (actif augmente)
            // Ligne 1: Compte client en CRÉDIT (diminution de la créance - actif)
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTiersId,
                'numero_compte' => $comptes[$compteTiersId] ?? null,
                'debit' => 0,
                'credit' => $paiement->montant,
                'libelle' => $libelleTiers,
                'reference' => $paiement->ref ?? 'PAY-' . $paiement->id,
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 1,
                'created_by' => auth()->id(),
            ]);
            
            // Ligne 2: Compte de trésorerie en DÉBIT (augmentation de la trésorerie - actif)
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTresorerieId,
                'numero_compte' => $comptes[$compteTresorerieId] ?? null,
                'debit' => $paiement->montant,
                'credit' => 0,
                'libelle' => $libelleTresorerie,
                'reference' => $paiement->ref ?? 'PAY-' . $paiement->id,
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 2,
                'created_by' => auth()->id(),
            ]);
        } else {
            // PAIEMENT FOURNISSEUR (sortant) : Fournisseur en DÉBIT (passif diminue), Trésorerie en CRÉDIT (actif diminue)
            // Ligne 1: Compte fournisseur en DÉBIT (diminution de la dette - passif)
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTiersId,
                'numero_compte' => $comptes[$compteTiersId] ?? null,
                'debit' => $paiement->montant,
                'credit' => 0,
                'libelle' => $libelleTiers,
                'reference' => $paiement->ref ?? 'PAY-' . $paiement->id,
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 1,
                'created_by' => auth()->id(),
            ]);
            
            // Ligne 2: Compte de trésorerie en CRÉDIT (diminution de la trésorerie - actif)
            LigneEcritureComptable::create([
                'ecriture_comptable_id' => $ecriture->id,
                'compte_id' => $compteTresorerieId,
                'numero_compte' => $comptes[$compteTresorerieId] ?? null,
                'debit' => 0,
                'credit' => $paiement->montant,
                'libelle' => $libelleTresorerie,
                'reference' => $paiement->ref ?? 'PAY-' . $paiement->id,
                'date_ecriture' => $paiement->date_paiement ?? now(),
                'ordre' => 2,
                'created_by' => auth()->id(),
            ]);
        }
    }
    
    /**
     * Vérifier l'équilibre comptable
     * 
     * Vérifie que le total débit est égal au total crédit.
     * Une tolérance de 0.01€ est acceptée pour les arrondis de calcul.
     * 
     * @param EcritureComptable $ecriture L'écriture à vérifier
     * @return void
     * @throws \Exception Si l'écriture n'est pas équilibrée
     */
    private function verifierEquilibre(EcritureComptable $ecriture): void
    {
        $totalDebit = $ecriture->lignes()->sum('debit');
        $totalCredit = $ecriture->lignes()->sum('credit');
        
        $ecart = abs($totalDebit - $totalCredit);
        
        // Mettre à jour l'écriture
        $ecriture->total_debit = $totalDebit;
        $ecriture->total_credit = $totalCredit;
        $ecriture->ecart = $ecart;
        $ecriture->est_equilibree = ($ecart <= 0.01); // Tolérance de 0.01€
        $ecriture->save();
        
        // Log détaillé pour debug
        Log::info('Vérification équilibre écriture comptable de paiement', [
            'ecriture_id' => $ecriture->id,
            'paiement_id' => $ecriture->paiement_id,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'ecart' => $ecart,
            'est_equilibree' => $ecriture->est_equilibree,
        ]);
        
        // Tolérance de 0.01€ pour les arrondis
        if ($ecart > 0.01) {
            throw new \Exception(
                "L'écriture n'est pas équilibrée. " .
                "Débit: " . number_format($totalDebit, 2, ',', ' ') . "€, " .
                "Crédit: " . number_format($totalCredit, 2, ',', ' ') . "€, " .
                "Écart: " . number_format($ecart, 2, ',', ' ') . "€. " .
                "Veuillez vérifier les montants du paiement."
            );
        }
    }
    
    /**
     * Calculer le montant non lettré pour l'écriture
     * 
     * Le montant_non_lettre représente le montant disponible pour lettrage futur.
     * Il correspond au montant de la ligne tiers (client ou fournisseur) qui sera lettré
     * avec les écritures de factures correspondantes.
     * 
     * Pour les paiements clients (entrants) : 
     * - montant_non_lettre = total_credit (montant de la ligne client en crédit)
     * - Le client est un actif, donc en crédit lors du paiement (diminution de la créance)
     * 
     * Pour les paiements fournisseurs (sortants) : 
     * - montant_non_lettre = total_debit (montant de la ligne fournisseur en débit)
     * - Le fournisseur est un passif, donc en débit lors du paiement (diminution de la dette)
     * 
     * Note : Le total_credit et total_debit sont égaux (écriture équilibrée), mais on utilise
     * la ligne spécifique (client ou fournisseur) pour la cohérence avec le lettrage.
     * 
     * @param EcritureComptable $ecriture L'écriture comptable
     * @param Paiement $paiement Le paiement
     * @return void
     */
    private function calculerMontantNonLettre(EcritureComptable $ecriture, Paiement $paiement): void
    {
        // Recharger l'écriture pour avoir les totaux à jour
        $ecriture->refresh();
        
        if ($paiement->type === 'entrant') {
            // Paiement client : montant_non_lettre = total_credit (montant de la ligne client en crédit)
            // Le client est un actif, donc en crédit lors du paiement (diminution de la créance)
            $ecriture->montant_non_lettre = $ecriture->total_credit;
        } else {
            // Paiement fournisseur : montant_non_lettre = total_debit (montant de la ligne fournisseur en débit)
            // Le fournisseur est un passif, donc en débit lors du paiement (diminution de la dette)
            $ecriture->montant_non_lettre = $ecriture->total_debit;
        }
        
        $ecriture->save();
    }
    
    /**
     * Générer un identifiant unique pour l'écriture
     * 
     * Génère un identifiant au format : EC-YYYY-NNNNNN
     * - EC : Préfixe "Écriture Comptable"
     * - YYYY : Année en cours
     * - NNNNNN : Numéro séquentiel sur 6 chiffres (commence à 000001)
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

