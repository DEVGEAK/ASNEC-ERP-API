# IAchatAvoirFournisseurService — Interface Avoir fournisseur

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatAvoirFournisseurService.php`

## 1. Importance en comptabilité

Interface pour l’**avoir fournisseur** : réduction ou annulation d’un achat. Écriture avoir : Fournisseurs (D), Achats (C), TVA déductible (C). Imputation : lettrage 401. Remboursement : Banque (D), Fournisseurs (C).

## 2. Moment d’intervention

- `genererEcritureAvoir(Facture $avoir)` — Émission avoir.
- `genererEcritureImputationAvoir(int $avoirId, int $factureId, float $montantImputation)` — Imputation sur facture.
- `genererEcritureRemboursement(int $avoirId, Paiement $paiement)` — Remboursement par le fournisseur.

## 3. Logique

Délégation à **AvoirService** (tag = 'fournisseur'). Écriture avoir : 401 D (TTC), 601 C (HT), 445 C (TVA). Imputation : 401 D/C même compte. Remboursement : trésorerie D, 401 C ; journal via moyen_paiement ou Paiement.

## 4. Tables impliquées

factures, tiers, entreprises, paiements, moyen_paiement, journaux_comptables, ecritures_comptables, lignes_ecritures_comptables, avoir_imputations, plan_comptable.

## 5. Exemple

Avoir tag fournisseur 2 400 € TTC → D 401001 2 400, C 601000 2 000, C 445000 400. Imputation → D 401 2 400, C 401 2 400. Remboursement → D 512000 2 400, C 401001 2 400.

## 6. Implémentation

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatAvoirFournisseurService`
- **Documentation :** [AchatAvoirFournisseurService.md](./AchatAvoirFournisseurService.md)
