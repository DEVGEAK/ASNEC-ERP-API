# IAchatCreditService — Interface Achat à crédit

**Fichier :** `modules/comptabilite/src/App/Interfaces/Achat/IAchatCreditService.php`

---

## 1. Importance en comptabilité

L’interface **IAchatCreditService** couvre le cas comptable de l’**achat à crédit** (prestation ou marchandise reçue du fournisseur, règlement différé) : la **dette fournisseur** est constatée à la réception de la facture et sera **soldée** lors du décaissement ultérieur (règlement à 30 j, 45 j, etc.).

En pratique :

- **À la facture** : on enregistre la naissance de la dette (crédit du compte **Fournisseurs 401**) et la constatation de la charge ou de l’achat (débit des comptes **Achats/Charges 606/607** et **TVA déductible 44566**).
- **Au décaissement** : on enregistre la disparition de la dette (débit **Fournisseurs**) et la sortie de trésorerie (crédit **Banque** ou **Caisse**).

Ce flux est distinct de l’achat au comptant (facture + décaissement simultanés), des acomptes fournisseurs, des avoirs fournisseurs et des acquisitions intracommunautaires.

---

## 2. Moment d’intervention

| Événement | Méthode | Rôle comptable |
|-----------|--------|-----------------|
| **Réception / validation d’une facture fournisseur** à régler ultérieurement | `genererEcritureFacture(Facture $facture)` | Constater la dette et la charge : Fournisseurs (C), Achats/Charges (D), TVA déductible (D). |
| **Décaissement d’un paiement fournisseur** (règlement de la facture) | `genererEcritureDecaissement(Paiement $paiement)` | Constater le paiement : Fournisseurs (D), Banque/Caisse (C). |

---

## 3. Logique de programmation et écritures

L’interface impose deux méthodes. La logique détaillée est décrite dans [AchatCreditService.md](./AchatCreditService.md). Résumé :

### 3.1 Écriture de facture (déléguée à FactureEcritureComptableService)

- **Vérifications** : Si le type de la facture est `facture`, alors on poursuit ; sinon exception. Si un tiers est lié et de type **FOURNISSEUR**, alors on poursuit ; sinon exception. Si date et numéro de facture sont renseignés et qu’il existe au moins une prestation, alors on poursuit ; sinon exception.
- **Compte fournisseur (401)** : Si `tiers.compte_fournisseur_id` est renseigné → on l’utilise. Sinon si `tiers.compte_defaut_fournisseur_id` est renseigné → on l’utilise. Sinon si `entreprise.compte_fournisseur_par_defaut_id` est renseigné → on l’utilise. Sinon → exception (compte fournisseur obligatoire).
- **Comptes d’achat / charges (606, 607, etc.)** : Pour chaque ligne, prestation → catégorie. Si `categorie_prestation.compte_plan_comptable_achat_id` (ou équivalent) est renseigné → on l’utilise. Sinon compte défaut catégorie. Sinon `entreprise.compte_achat_par_defaut_id`. Sinon → exception. Les montants HT sont groupés par compte. Lignes en **débit**.
- **Comptes de TVA déductible (44566, etc.)** : Pour chaque taxe des lignes, si comptabilisable, résolution du compte de déduction (taxe.compte_deduction_id ou défaut entreprise). Lignes en **débit**.
- **Construction** : Journal **AC (Achats)**. Une ligne **crédit** fournisseur (TTC), des lignes **débit** achats/charges (HT par compte), des lignes **débit** TVA déductible. Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

### 3.2 Écriture de décaissement (déléguée à PaiementEcritureComptableService)

- **Vérifications** : Si le paiement a un `tiers_id` renseigné, alors on poursuit ; sinon exception. Si le paiement a un `moyen_paiement_id` renseigné, alors on poursuit (nécessaire pour obtenir le journal) ; sinon exception. Si le type du paiement est `entrant` ou `sortant`, alors on poursuit ; sinon exception. Si le montant du paiement est strictement supérieur à 0, alors on poursuit ; sinon exception. Si la date de paiement est renseignée, alors on poursuit ; sinon exception. *(AchatCreditService impose en plus : tiers de type FOURNISSEUR, donc type paiement = 'sortant'.)*
- **Journal** : Si `paiement.moyen_paiement_id` est renseigné, on charge le **moyen de paiement** ; si le moyen de paiement a un **journal** associé (`moyen_paiement.journal_id`), on utilise ce journal (ex. BQ, CA) ; sinon exception. Le journal doit être actif et appartenir à la même entreprise.
- **Compte fournisseur (401)** : Si `tiers.compte_fournisseur_id` renseigné → on l’utilise. Sinon `tiers.compte_defaut_fournisseur_id`. Sinon `entreprise.compte_fournisseur_par_defaut_id`. Sinon → exception.
- **Compte de trésorerie (512, 530)** : Résolu **à partir du journal** (celui du moyen de paiement). Si `journal.compte_tresorerie_id` renseigné → on l’utilise. Sinon `journal.compte_defaut_tresorerie_id`. Sinon selon `journal.type_journal` (caisse → 571, banque → 521). Sinon → exception.
- **Construction** : Journal = celui du **moyen de paiement**. Pour paiement **sortant** (fournisseur) : une ligne **débit** fournisseur (401), une ligne **crédit** trésorerie. Si total débit = total crédit alors écriture équilibrée et enregistrée ; sinon → exception.

---

## 4. Tables impliquées

| Table | Rôle |
|-------|------|
| **factures** | Lecture : facture fournisseur (montants, date, tiers_id). |
| **facture_prestations** | Lecture : lignes (prestation_id, quantité, montant unitaire). |
| **prestations** | Lecture : lien vers catégorie. |
| **categorie_prestation** | Lecture : comptes d’achat (compte_plan_comptable_achat_id, etc.). |
| **facture_prestation_taxes** | Lecture : taxes par ligne. |
| **taxes** | Lecture : compte de déduction, est_comptabilisable. |
| **tiers** | Lecture : type FOURNISSEUR, comptes fournisseur. |
| **entreprises** | Lecture : comptes par défaut (fournisseur, achat, TVA déductible). |
| **paiements** | Lecture : décaissement (montant, date, tiers_id, moyen_paiement_id, journal_id). |
| **moyen_paiement** | Lecture : journal_id. |
| **journaux_comptables** | Lecture : journal AC (facture), journal du moyen de paiement (décaissement). |
| **plan_comptable** (instances) | Lecture : comptes 401, 606, 44566, 512, etc. |
| **ecritures_comptables** | Écriture : en-têtes. |
| **lignes_ecritures_comptables** | Écriture : lignes débit/crédit. |

---

## 5. Exemple concret reflétant l’implémentation

### Contexte

- **Fournisseur** : SA Leroy (tiers_id = 5, type = FOURNISSEUR, compte_fournisseur_id = 401001).
- **Facture** FAC-ACH-2026-001 : 1 ligne (prestation, catégorie compte achat 606100), 5 000 € HT, TVA 20 % → 1 000 €, TTC 6 000 €. Règlement à 45 jours.
- **Paiement** : 6 000 € le 15/04 par virement (moyen de paiement → journal BQ, compte trésorerie 512000).

### Appel 1 — Écriture de facture

```php
$facture = Facture::with(['tiers.entreprise', 'facture_prestations.prestation.categoriePrestation', 'facture_prestations.taxes.taxe'])->find(201);
$service = app(IAchatCreditService::class);
$ecritureFacture = $service->genererEcritureFacture($facture);
```

**Résultat en base** : Journal AC, 3 lignes — C 401001 (Fournisseurs) 6 000,00 ; D 606100 (Achats) 5 000,00 ; D 44566x (TVA déductible) 1 000,00.

### Appel 2 — Écriture de décaissement

```php
$paiement = Paiement::with('tiers')->find(80);
$ecritureDecaissement = $service->genererEcritureDecaissement($paiement);
```

**Résultat en base** : Journal BQ, 2 lignes — D 401001 (Fournisseurs) 6 000,00 ; C 512000 (Banque) 6 000,00.

---

## 6. Implémentation de référence

- **Classe :** `Asnec\Comptabilite\App\Services\Achat\AchatCreditService`
- **Documentation détaillée :** [AchatCreditService.md](./AchatCreditService.md)
