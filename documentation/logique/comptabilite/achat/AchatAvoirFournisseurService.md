# AchatAvoirFournisseurService — Service Avoir fournisseur

**Fichier :** `modules/comptabilite/src/App/Services/Achat/AchatAvoirFournisseurService.php`  
**Interface :** [IAchatAvoirFournisseurService](./IAchatAvoirFournisseurService.md)

---

## 1. Importance en comptabilité

Le **AchatAvoirFournisseurService** implémente le flux de l’**avoir fournisseur** : il garantit que seuls les avoirs de type **fournisseur** (tag = 'fournisseur') sont traités, puis **délègue** à **AvoirService** pour les écritures (avoir, imputation, remboursement).

---

## 2. Moment d’intervention

| Moment | Méthode |
|--------|--------|
| **Émission avoir fournisseur** | `genererEcritureAvoir($avoir)` |
| **Imputation avoir sur facture** | `genererEcritureImputationAvoir($avoirId, $factureId, $montantImputation)` |
| **Remboursement avoir** | `genererEcritureRemboursement($avoirId, $paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 genererEcritureAvoir

Vérifie (avoir.tag ?? 'fournisseur') === 'fournisseur'. Sinon → InvalidArgumentException « L'avoir doit concerner un fournisseur (tag=fournisseur) ». Délègue à AvoirService::genererEcritureAvoirPourFacture($avoir). AvoirService : si écriture avoir existante pour facture_id → retourne-la. Sinon creerEcritureAvoir(avoir.id, tag) avec tag = 'fournisseur' → écriture : D 401 (TTC), C 601 (HT), C 445 (TVA).

### 3.2 genererEcritureImputationAvoir

Appelle AvoirService::imputerAvoir($avoirId, $factureId, $montantImputation). Récupère l’écriture via AvoirImputation (ecriture_comptable_id). Retourne EcritureComptable::findOrFail(ecriture_comptable_id). Vérifications dans AvoirService : avoir/facture même tiers, même tag, montant ≤ soldes. Écriture : D 401, C 401 (même compte, lettrage).

### 3.3 genererEcritureRemboursement

Facture::findOrFail($avoirId). Appelle AvoirService::rembourserAvoir($avoirId, paiement.moyen_paiement_id ?? 0, paiement.journal_id). Récupère l’écriture : EcritureComptable::where('paiement_id', result['paiement_id'])->first() ou where facture_id et type_ecriture = 'paiement' latest. Retourne l’écriture. Remboursement fournisseur dans AvoirService : type = 'entrant', écriture D trésorerie, C 401.

### 3.4 Tableau récapitulatif — Champs

**Avoir** : tag = 'fournisseur', tiers_id, montant_ht, montant_tva, montant_ttc, date_facture, numero_facture. Compte fournisseur (401), comptes 601/445 (AvoirService getCompte). **Imputation** : avoir_id, facture_id, même tiers et tag, montant_impute_avoir, montant_restant facture. **Remboursement** : avoir non remboursé, non imputé, moyen_paiement_id, journal_id (Paiement ou moyen de paiement).

---

## 4. Tables impliquées

factures, tiers, entreprises, paiements, moyen_paiement, journaux_comptables, ecritures_comptables, lignes_ecritures_comptables, avoir_imputations, plan_comptable.

---

## 5. Exemple concret

Avoir 300 (tag fournisseur). genererEcritureAvoir($avoir) → écriture AC : D 401001 2 400, C 601000 2 000, C 445000 400. genererEcritureImputationAvoir(300, 210, 2400) → écriture : D 401001 2 400, C 401001 2 400. genererEcritureRemboursement(300, $paiement) → paiement créé, écriture : D 512000 2 400, C 401001 2 400.

---

## 6. Voir aussi

- [IAchatAvoirFournisseurService](./IAchatAvoirFournisseurService.md)
- **AvoirService** (genererEcritureAvoirPourFacture, imputerAvoir, rembourserAvoir)
