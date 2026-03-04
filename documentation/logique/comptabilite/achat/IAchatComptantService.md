# IAchatComptantService — Interface Achat au comptant

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatComptantService.php`

---

## 1. Importance en comptabilité

L’interface **IAchatComptantService** couvre le cas comptable de l’**achat au comptant** : facture fournisseur réglée **immédiatement**. La dette fournisseur et la charge sont constatées en même temps que le décaissement.

En pratique : **À la facture** : crédit Fournisseurs (401), débit Achats et TVA déductible. **Au décaissement** : débit Fournisseurs, crédit Banque/Caisse.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Facture fournisseur réglée immédiatement** | `genererEcrituresFactureEtDecaissement(Facture $facture, Paiement $paiement)` | 1) Facture → Fournisseurs (C), Achats (D), TVA (D). 2) Décaissement → Fournisseurs (D), Trésorerie (C). |

---

## 3. Logique de programmation et écritures

### 3.1 Écriture de facture

Vérifications : type facture, tiers FOURNISSEUR, date, numéro, au moins une prestation. Compte fournisseur (401) : tiers puis entreprise. Comptes d’achat (606) : prestation → catégorie → compte_plan_comptable_achat_id ou défauts. TVA déductible (44566) : résolution par taxe. Construction : Journal AC. Crédit fournisseur (TTC), débits achats (HT par compte), débits TVA. Équilibre.

### 3.2 Écriture de décaissement

Vérifications : tiers_id, moyen_paiement_id, type (sortant), montant > 0, date_paiement. Journal : moyen_paiement.journal_id (actif, même entreprise). Compte fournisseur (401) : tiers puis entreprise. Compte trésorerie : journal (compte_tresorerie_id ou compte_defaut_tresorerie_id ou type_journal). Construction : Journal = moyen de paiement. Débit fournisseur, crédit trésorerie. Équilibre.

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture fournisseur (montants, date, tiers_id). |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture : lignes et comptes d’achat. |
| **facture_prestation_taxes**, **taxes** | Lecture : TVA déductible. |
| **tiers** | Lecture : type FOURNISSEUR, comptes fournisseur. |
| **entreprises** | Lecture : comptes par défaut. |
| **paiements**, **moyen_paiement** | Lecture : décaissement, journal_id. |
| **journaux_comptables** | Lecture : journal AC, journal moyen de paiement. |
| **plan_comptable** (instances) | Lecture : 401, 606, 44566, 512, etc. |
| **ecritures_comptables**, **lignes_ecritures_comptables** | Écriture : en-têtes et lignes. |

---

## 5. Exemple concret

Fournisseur (tiers_id = 5, FOURNISSEUR, compte 401001). Facture 202 : 3 000 € HT, TVA 20 %, TTC 3 600 €. Paiement 81 : 3 600 €, CB (journal CA, compte 531000). Appel : `genererEcrituresFactureEtDecaissement($facture, $paiement)`. Résultat : écriture facture AC (C 401001 3 600, D 606100 3 000, D 44566x 600) ; écriture décaissement CA (D 401001 3 600, C 531000 3 600).

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatComptantService`
- **Documentation détaillée :** [AchatComptantService.md](./AchatComptantService.md)
