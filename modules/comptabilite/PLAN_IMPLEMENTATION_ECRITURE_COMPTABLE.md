# Plan d'Implémentation - Génération Automatique des Écritures Comptables

## 📋 Contexte

Lors de la **validation interne** d'une **facture fournisseur** (`type = 'facture'` et `tiers.type_tiers = 'FOURNISSEUR'`), une écriture comptable doit être créée automatiquement avec toutes ses lignes.

---

## 🎯 Objectifs

1. ✅ Générer automatiquement l'écriture comptable lors de la validation interne
2. ✅ Résoudre les comptes selon la hiérarchie (Tiers → Catégorie → Entreprise)
3. ✅ Créer toutes les lignes d'écriture (Fournisseur, Charges, TVA)
4. ✅ Vérifier l'équilibre (Débit = Crédit)
5. ✅ Bloquer la validation si un compte est manquant
6. ✅ Logger dans l'historique

---

## 📊 Structure des Données

### Hiérarchie de Résolution des Comptes

```
1. COMPTE FOURNISSEUR
   ├─> Cherche: tiers.compte_fournisseur_id
   ├─> Si null → Cherche: entreprise.compte_fournisseur_par_defaut
   └─> Si null → ❌ ERREUR (bloquer validation)

2. COMPTE CHARGE (par prestation)
   ├─> Cherche: categorie_prestation.compte_plan_comptable_achat_id
   ├─> Si null → Cherche: entreprise.compte_achat_par_defaut
   └─> Si null → ❌ ERREUR (bloquer validation)

3. COMPTE TVA (par taxe)
   ├─> Cherche: taxe.compte_deduction_id
   ├─> Si null → Cherche: entreprise.compte_tva_deduction_par_defaut
   └─> Si null → ❌ ERREUR (bloquer validation)
```

### Informations Requises

```
ÉCRITURE COMPTABLE:
├─> identifiant: Généré automatiquement (ex: EC-2024-000001)
├─> entreprise_id: Depuis facture → tiers → entreprise
├─> journal_id: Journal avec code "AC" (Achats)
├─> exercice_id: Déterminé depuis date_facture
├─> facture_id: ID de la facture validée
├─> numero_piece: numero_facture fournisseur
├─> date_comptable: date_facture
├─> date_piece: date_facture
├─> libelle: "Facture {tiers.raison_sociale} - {numero_facture}"
├─> statut: 'validee' (déjà validée)
├─> est_equilibree: true (vérifié avant création)
└─> piece_justificative: numero_facture

LIGNES D'ÉCRITURE:
├─> LIGNE 1 (DÉBIT):
│   ├─> compte_id: Compte fournisseur
│   ├─> debit: montant_ttc
│   └─> libelle: "Facture {numero_facture}"
│
├─> LIGNES 2-N (CRÉDIT - par prestation):
│   ├─> compte_id: Compte charge de la catégorie
│   ├─> credit: montant_ht_prestation
│   ├─> libelle: "{prestation.nom}"
│   └─> prestation_id: ID de la prestation
│
└─> LIGNES TVA (CRÉDIT - par taxe):
    ├─> compte_id: Compte TVA déductible
    ├─> credit: montant_taxe
    ├─> libelle: "TVA {taxe.nom_taxe} {taux}%"
    └─> taxe_id: ID de la taxe
```

---

## 🔧 Implémentation Technique

### Étape 1: Créer le Service de Génération

**Fichier:** `src/App/Services/Facture/FactureEcritureComptableService.php`

```php
<?php

namespace Asnec\Comptabilite\App\Services\Facture;

use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Comptabilite\App\Models\EcritureComptable;
use Asnec\Comptabilite\App\Models\LigneEcritureComptable;
use Asnec\Comptabilite\App\Models\JournalComptable;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FactureEcritureComptableService
{
    /**
     * Générer l'écriture comptable pour une facture fournisseur
     */
    public function genererEcritureComptable(Facture $facture): EcritureComptable
    {
        DB::beginTransaction();
        try {
            // Vérifications préalables
            $this->verifierFacture($facture);
            
            // Récupération des données nécessaires
            $tiers = $facture->tiers;
            $entreprise = $tiers->entreprise ?? $this->getEntrepriseParDefaut();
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
            
            DB::commit();
            return $ecriture;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Vérifier que la facture peut être comptabilisée
     */
    private function verifierFacture(Facture $facture): void
    {
        if ($facture->type !== 'facture') {
            throw new \Exception('Seules les factures peuvent être comptabilisées (pas les devis)');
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
     * Récupérer le journal "Achats" (code "AC")
     */
    private function getJournalAchat(int $entrepriseId): JournalComptable
    {
        $journal = JournalComptable::where('entreprise_id', $entrepriseId)
            ->where('code', 'AC')
            ->where('actif', true)
            ->first();
            
        if (!$journal) {
            throw new \Exception('Le journal comptable "AC" (Achats) n\'existe pas ou n\'est pas actif');
        }
        
        return $journal;
    }
    
    /**
     * Déterminer l'exercice comptable depuis une date
     */
    private function getExerciceComptable(int $entrepriseId, $dateFacture): ?ExerciceComptable
    {
        $date = \Carbon\Carbon::parse($dateFacture);
        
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
        // ou lancer une exception selon les besoins métier
        return $exercice;
    }
    
    /**
     * Résoudre le compte fournisseur
     */
    private function resoudreCompteFournisseur($tiers, $entreprise)
    {
        // 1. Cherche sur le tiers
        if ($tiers->compte_fournisseur_id) {
            return $tiers->compte_fournisseur_id;
        }
        
        // 2. Cherche sur l'entreprise (compte par défaut)
        // TODO: Ajouter un champ compte_fournisseur_par_defaut sur entreprises
        // Pour l'instant, utiliser un compte système connu (ex: 401000)
        // ou chercher par code dans plan_comptable
        
        throw new \Exception(
            'Le compte fournisseur n\'est pas défini pour le tiers "' . $tiers->raison_sociale . '". ' .
            'Veuillez configurer le compte fournisseur sur le tiers ou sur l\'entreprise.'
        );
    }
    
    /**
     * Résoudre les lignes de charge (par prestation)
     */
    private function resoudreLignesCharge(Facture $facture, $entreprise): array
    {
        $lignes = [];
        
        foreach ($facture->facture_prestations as $facturePrestation) {
            $prestation = $facturePrestation->prestation;
            $categorie = $prestation->categorie_prestation ?? null;
            
            if (!$categorie) {
                throw new \Exception(
                    'La prestation "' . $prestation->nom . '" n\'a pas de catégorie associée. ' .
                    'Impossible de déterminer le compte comptable.'
                );
            }
            
            // Résoudre le compte achat
            $compteAchatId = $categorie->compte_plan_comptable_achat_id;
            
            if (!$compteAchatId) {
                // TODO: Chercher compte par défaut entreprise
                throw new \Exception(
                    'Le compte d\'achat n\'est pas défini pour la catégorie "' . $categorie->name . '". ' .
                    'Veuillez configurer le compte d\'achat sur la catégorie de prestation.'
                );
            }
            
            $lignes[] = [
                'compte_id' => $compteAchatId,
                'montant_ht' => $facturePrestation->montant_ht,
                'prestation_id' => $prestation->id,
                'libelle' => $prestation->nom,
                'ordre' => count($lignes) + 1,
            ];
        }
        
        return $lignes;
    }
    
    /**
     * Résoudre les lignes TVA (regroupées par compte TVA)
     */
    private function resoudreLignesTVA(Facture $facture, $entreprise): array
    {
        $tvaParCompte = [];
        
        foreach ($facture->facture_prestations as $facturePrestation) {
            foreach ($facturePrestation->taxes as $factureTaxe) {
                $taxe = $factureTaxe->taxe;
                
                // Résoudre le compte TVA déductible
                $compteTVAId = $taxe->compte_deduction_id;
                
                if (!$compteTVAId) {
                    // TODO: Chercher compte par défaut entreprise
                    throw new \Exception(
                        'Le compte TVA déductible n\'est pas défini pour la taxe "' . $taxe->nom_taxe . '". ' .
                        'Veuillez configurer le compte de déduction sur la taxe.'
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
                
                $tvaParCompte[$compteTVAId]['montant'] += $factureTaxe->montant_taxe;
            }
        }
        
        return array_values($tvaParCompte);
    }
    
    /**
     * Vérifier l'équilibre avant création
     */
    private function verifierEquilibre(Facture $facture, array $lignesCharge, array $lignesTVA): void
    {
        $totalDebit = $facture->montant_ttc;
        $totalCredit = 0;
        
        foreach ($lignesCharge as $ligne) {
            $totalCredit += $ligne['montant_ht'];
        }
        
        foreach ($lignesTVA as $ligne) {
            $totalCredit += $ligne['montant'];
        }
        
        $ecart = abs($totalDebit - $totalCredit);
        
        if ($ecart > 0.01) { // Tolérance de 0.01€ pour les arrondis
            throw new \Exception(
                "L'écriture n'est pas équilibrée. " .
                "Débit: {$totalDebit}€, Crédit: {$totalCredit}€, Écart: {$ecart}€"
            );
        }
    }
    
    /**
     * Créer l'écriture comptable
     */
    private function creerEcriture(
        Facture $facture,
        $entreprise,
        JournalComptable $journal,
        ?ExerciceComptable $exercice
    ): EcritureComptable {
        // Générer l'identifiant unique
        $identifiant = $this->genererIdentifiant($journal);
        
        // Générer le numéro de pièce
        $numeroPiece = $facture->numero_facture ?? $journal->genererNumeroPiece();
        
        $ecriture = EcritureComptable::create([
            'identifiant' => $identifiant,
            'entreprise_id' => $entreprise->id,
            'journal_id' => $journal->id,
            'exercice_id' => $exercice?->id,
            'facture_id' => $facture->id,
            'numero_piece' => $numeroPiece,
            'date_comptable' => $facture->date_facture,
            'date_piece' => $facture->date_facture,
            'libelle' => 'Facture ' . $facture->tiers->raison_sociale . ' - ' . $facture->numero_facture,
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
     * Créer les lignes d'écriture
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
            'debit' => $facture->montant_ttc,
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
                'libelle' => 'TVA ' . $ligne['taxe_nom'] . ' ' . $ligne['taux'] . '%',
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
     */
    private function genererIdentifiant(JournalComptable $journal): string
    {
        $prefix = 'EC';
        $annee = date('Y');
        $numero = str_pad(
            EcritureComptable::whereYear('created_at', $annee)->count() + 1,
            6,
            '0',
            STR_PAD_LEFT
        );
        
        return "{$prefix}-{$annee}-{$numero}";
    }
    
    /**
     * Récupérer l'entreprise par défaut (si tiers n'a pas d'entreprise)
     */
    private function getEntrepriseParDefaut()
    {
        // TODO: Implémenter selon votre logique métier
        return \Asnec\Comptabilite\App\Models\Entreprise::first();
    }
}
```

---

### Étape 2: Intégrer dans FactureEtatService

**Modification de `FactureEtatService::validateInterne()` :**

```php
public function validateInterne(int $id, int $userId)
{
    DB::beginTransaction();
    try {
        $facture = Facture::with(['tiers', 'facture_prestations.prestation.categorie_prestation', 'facture_prestations.taxes.taxe'])->findOrFail($id);

        // Vérifier que le document est en brouillon
        if ($facture->etat_validation_interne !== 'brouillon') {
            throw new \Exception('Document déjà validé ou dans un état non modifiable');
        }

        $updateData = [
            'etat_validation_interne' => 'valide_par_hierarchie',
            'date_validation_interne' => now(),
            'validated_by' => $userId,
            'updated_by' => $userId
        ];

        // Si c'est une facture et que date_facture n'est pas encore définie, la définir automatiquement
        if ($facture->type === 'facture' && !$facture->date_facture) {
            $updateData['date_facture'] = now()->format('Y-m-d');
        }

        $facture->update($updateData);

        // Générer l'écriture comptable si c'est une facture fournisseur
        if ($facture->type === 'facture' && $facture->tiers && $facture->tiers->type_tiers === 'FOURNISSEUR') {
            $ecritureService = app(\Asnec\Comptabilite\App\Services\Facture\FactureEcritureComptableService::class);
            $ecriture = $ecritureService->genererEcritureComptable($facture->fresh());
            
            // Logger dans l'historique avec référence à l'écriture
            $this->historiqueService->log($id, 'validation_interne', [
                'description' => 'Document validé par la hiérarchie - Écriture comptable créée',
                'validated_by' => $userId,
                'ecriture_comptable_id' => $ecriture->id,
                'ecriture_identifiant' => $ecriture->identifiant,
            ], $userId);
        } else {
            // Logger sans écriture comptable
            $this->historiqueService->log($id, 'validation_interne', [
                'description' => 'Document validé par la hiérarchie',
                'validated_by' => $userId
            ], $userId);
        }

        DB::commit();
        return $facture->fresh();
    } catch (\Exception $e) {
        DB::rollBack();
        throw $e;
    }
}
```

---

## 🚨 Gestion des Erreurs

### Messages d'erreur à prévoir :

1. **Compte fournisseur manquant :**
   ```
   "Le compte fournisseur n'est pas défini pour le tiers '{nom}'. 
    Veuillez configurer le compte fournisseur sur le tiers ou sur l'entreprise."
   ```

2. **Compte achat manquant :**
   ```
   "Le compte d'achat n'est pas défini pour la catégorie '{nom}'. 
    Veuillez configurer le compte d'achat sur la catégorie de prestation."
   ```

3. **Compte TVA manquant :**
   ```
   "Le compte TVA déductible n'est pas défini pour la taxe '{nom}'. 
    Veuillez configurer le compte de déduction sur la taxe."
   ```

4. **Écriture non équilibrée :**
   ```
   "L'écriture n'est pas équilibrée. Débit: {montant}€, Crédit: {montant}€, Écart: {montant}€"
   ```

5. **Journal manquant :**
   ```
   "Le journal comptable 'AC' (Achats) n'existe pas ou n'est pas actif"
   ```

---

## 📋 Checklist d'Implémentation

- [ ] Créer le service `FactureEcritureComptableService`
- [ ] Implémenter la résolution des comptes fournisseur
- [ ] Implémenter la résolution des comptes charge (catégorie)
- [ ] Implémenter la résolution des comptes TVA
- [ ] Implémenter la détermination de l'exercice comptable
- [ ] Implémenter la vérification d'équilibre
- [ ] Implémenter la génération d'identifiant unique
- [ ] Intégrer dans `FactureEtatService::validateInterne()`
- [ ] Ajouter les relations dans les modèles (`Facture->ecritureComptable()`)
- [ ] Gérer les comptes par défaut entreprise (à ajouter si nécessaire)
- [ ] Tests unitaires pour chaque méthode
- [ ] Tests d'intégration pour le workflow complet

---

## 🔍 Points à Clarifier

1. **Comptes par défaut entreprise :** 
   - Faut-il ajouter des champs `compte_fournisseur_par_defaut`, `compte_achat_par_defaut`, etc. sur la table `entreprises` ?
   - Ou utiliser des comptes système connus (chercher par code dans `plan_comptable`) ?

2. **Relation Tiers → Entreprise :**
   - Existe-t-il une relation directe ?
   - Ou faut-il passer par un autre moyen ?

3. **Gestion des réductions :**
   - Comment comptabiliser les réductions/remises ?
   - Compte spécifique ou ligne de charge négative ?

---

*Document créé le: Décembre 2024*
