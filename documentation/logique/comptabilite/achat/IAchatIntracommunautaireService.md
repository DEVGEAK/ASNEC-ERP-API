# IAchatIntracommunautaireService — Interface Acquisition intracommunautaire

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatIntracommunautaireService.php`

## 1. Importance en comptabilité

Interface pour l’**acquisition intracommunautaire** : achat à un fournisseur assujetti TVA dans un autre État membre de l’UE. La **TVA n’est pas déductible** sur la facture (autoliquidation) ; l’écriture ne comporte que **Fournisseurs (401) en crédit** et **Achats/Charges (606) en débit** sur la base du **montant HT**, sans ligne TVA déductible.

## 2. Moment d’intervention

- `genererEcritureFacture(Facture $facture)` — Facture fournisseur intracommunautaire (401 C, 606 D, pas de TVA).

## 3. Logique de programmation et écritures

**Vérifications :** facture.tiers existe, tiers.type = FOURNISSEUR. montant_ht > 0. Chaque ligne a une prestation avec catégorie. **Entreprise :** tiers.entreprise ou Entreprise actif ou first. **Journal :** AC (Achats), actif. **Compte fournisseur (401) :** CompteTiersService.resoudreCompteFournisseur(tiers, entreprise). **Comptes d’achat (606) :** pour chaque facture_prestation, prestation → categoriePrestation ; CompteCategoriePrestationService.resoudreCompteAchat(categorie, entreprise). Montants HT groupés par compte. Si aucune ligne : entreprise.compte_achat_par_defaut_id ou plan 606%. **Construction :** En-tête type_piece = 'facture_fournisseur_intracommunautaire'. Lignes **débit** achats (606) par compte. Ligne **crédit** fournisseur (401) = montant HT. Pas de ligne TVA. verifierEquilibre ; montant_non_lettre = total_credit. Transaction commit.

## 4. Tables impliquées

factures, facture_prestations, prestations, categorie_prestation, tiers, entreprises, journaux_comptables, exercices_comptables, plan_comptable, ecritures_comptables, lignes_ecritures_comptables.

## 5. Exemple concret

Facture 230, fournisseur (tiers_id = 7, FOURNISSEUR), montant_ht = 15 000. Prestation catégorie 606100. Compte fournisseur 401002. genererEcritureFacture($facture) → Journal AC : D 606100 15 000, C 401002 15 000. Pas de TVA.

## 6. Implémentation

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatIntracommunautaireService`
- **Documentation :** [AchatIntracommunautaireService.md](./AchatIntracommunautaireService.md)
