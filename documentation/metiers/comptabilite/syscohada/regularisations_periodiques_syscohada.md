# Régularisations Périodiques — SYSCOHADA

> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 6913/6914 | Dotations aux dépréciations d'exploitation (immob.) |
| 6972 | Dotations aux dépréciations des immob. financières |
| 6593 | Charges pour dépréciations sur stocks |
| 6594 | Charges pour dépréciations sur créances |
| 6795 | Charges pour dépréciations sur titres de placement |
| 29x | Dépréciations des immobilisations |
| 391–398 | Dépréciations des stocks |
| 491–499 | Dépréciations des créances clients |
| 59x | Dépréciations des titres de placement |
| 6911 | Dotations aux provisions pour risques d'exploitation |
| 6971 | Dotations aux provisions pour risques financiers |
| 854 | Dotations HAO aux provisions pour risques |
| 19x | Provisions pour risques et charges (> 1 an) |
| 4991 | Provisions pour risques à court terme |
| 476 | Charges constatées d'avance (actif) |
| 477 | Produits constatés d'avance (passif) |
| 408 | Fournisseurs, factures non parvenues |
| 4181 | Clients, factures à établir |
| 4281–4286 | Personnel, charges à payer |
| 4382 | Charges sociales sur congés à payer |
| 4198 | RRR et autres avoirs à accorder aux clients |
| 1662 | Intérêts courus sur emprunts |
| 603x | Variation de stocks achetés (classe 6) |
| 73x | Variation de stocks produits (classe 7) |

---

## 1. Dépréciations d'actif

Perte de valeur d'un actif constatée à la clôture. Caractère **réversible** → reprises possibles.

### Distinction fondamentale

| Type | Porte sur | Comptes de dotation | Comptes de dépréciation |
|------|-----------|---------------------|------------------------|
| Dépréciation | Actif (bien ou créance) | 691x, 695x, 697x | 29x, 39x, 49x, 59x |
| Provision | Passif (obligation externe) | 691x, 659x | 19x, 499 |

### 1.1 Dépréciations des immobilisations

**Dotation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6913 | Dotations aux dépréciations d'exploit. immob. incorp. | 100 000 | |
| 2915 | Dépréciations du fonds commercial | | 100 000 |

**Augmentation de la dépréciation N+1 (+50 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6913 | Dotations aux dépréciations immob. incorp. | 50 000 | |
| 2915 | Dépréciations du fonds commercial | | 50 000 |

**Reprise partielle (−2 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2963 | Dépréciations des titres de participation | 2 000 | |
| 7972 | Reprises de dépréciations des immob. financières | | 2 000 |

### 1.2 Dépréciations des stocks

**Dotation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6593 | Charges pour dépréciations sur stocks | 40 000 | |
| 391 | Dépréciations des stocks de marchandises | | 40 000 |

**Reprise partielle :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 391 | Dépréciations des stocks de marchandises | 5 000 | |
| 7593 | Reprises de charges pour dépréciations sur stocks | | 5 000 |

### 1.3 Dépréciations des créances clients

**Dotation (75% de 12 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6594 | Charges pour dépréciations sur créances | 9 000 | |
| 4912 | Dépréciations des comptes clients | | 9 000 |

**Reprise partielle :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4912 | Dépréciations des comptes clients | 3 000 | |
| 7594 | Reprises de charges pour dépréciations sur créances | | 3 000 |

**Dépréciation titres de placement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6795 | Charges pour dépréciations sur titres de placement | 17 000 | |
| 590 | Dépréciations des titres de placement | | 17 000 |

> **Parallélisme des codes** : Dotation exploitation 691 → Reprise 791. Dotation financière 697 → Reprise 797. Charge dépréciation exploitation 659 → Reprise 759. Charge financière 679 → Reprise 779.

---

## 2. Provisions pour risques et charges

Passif externe résultant d'une **obligation actuelle** dont l'échéance ou le montant est **incertain**.

### 2.1 Provisions à plus d'un an (> 1 an) — comptes 19x

| Compte | Objet |
|--------|-------|
| 191 | Litiges (procès en cours, arbitrages) |
| 192 | Garanties données aux clients (SAV) |
| 194 | Pertes de change sur emprunts en devises |
| 1961 | Pensions et obligations similaires (retraites) |
| 1981 | Amendes et pénalités fiscales |
| 195 | Impôts (rappels suite changement de législation) |

**Dotation provision pour garanties SAV :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6911 | Dotations aux provisions pour risques d'exploitation | 20 000 | |
| 192 | Provisions pour garanties données aux clients | | 20 000 |

**Reprise partielle SAV :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 192 | Provisions pour garanties données aux clients | 2 000 | |
| 7911 | Reprises de provisions pour risques d'exploitation | | 2 000 |

**Dotation provision pensions retraite :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6911 | Dotations aux provisions pour risques d'exploitation | 27 000 | |
| 1961 | Provisions pour pensions et obligations similaires | | 27 000 |

**Dotation provision pertes de change :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6971 | Dotations aux provisions pour risques financiers | 11 000 | |
| 194 | Provisions pour pertes de change | | 11 000 |

**Dotation provision HAO (rappels d'impôts) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 854 | Dotations aux provisions HAO | 8 000 | |
| 195 | Provisions pour impôts | | 8 000 |

**Reprise totale provision HAO :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 195 | Provisions pour impôts (soldé) | 8 000 | |
| 864 | Reprises de provisions HAO | | 8 000 |

### 2.2 Provisions à court terme (< 1 an) — compte 4991

Traitées comme des **charges pour dépréciations** (compte 659).

**Dotation provision litige salarié :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6591 | Charges pour provisions pour risques à CT | 10 000 | |
| 4991 | Provisions pour risques à court terme | | 10 000 |

**Reprise :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4991 | Provisions pour risques à court terme | 1 000 | |
| 7591 | Reprises de provisions pour risques à CT | | 1 000 |

> **Parallélisme** : Provision > 1 an : 6911 (dotation) → 7911 (reprise). Provision < 1 an : 6591 → 7591. Provision financière > 1 an : 6971 → 7971. Provision HAO : 854 → 864.

---

## 3. Charges constatées d'avance — compte 476

Neutraliser en fin d'exercice la partie des **charges** enregistrées se rapportant à l'exercice suivant.

- Position au bilan : **Actif circulant** (Autres créances)
- Régularisation hors TVA récupérable
- Contre-passation au **01/01/N+1** vivement recommandée

**Au 31/12/N — Constatation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 476 | Charges constatées d'avance (total) | 28 000 | |
| 6054 | Fournitures d'entretien non stockables | | 5 000 |
| 6055 | Fournitures de bureau non stockables | | 6 000 |
| 6252 | Assurances matériel de transport | | 12 000 |
| 6265 | Documentation générale | | 4 000 |
| 6712 | Intérêts emprunts établissement de crédit | | 1 000 |

**Au 01/01/N+1 — Contre-passation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6054 | Fournitures d'entretien | 5 000 | |
| 6055 | Fournitures de bureau | 6 000 | |
| 6252 | Assurances matériel | 12 000 | |
| 6265 | Documentation générale | 4 000 | |
| 6712 | Intérêts emprunts | 1 000 | |
| 476 | Charges constatées d'avance (soldé) | | 28 000 |

**Cas particulier — Achats facturés mais non livrés (en-cours de route) :**

> Ces achats **ne sont pas** des charges constatées d'avance : le bien appartient déjà à l'entité → constatés en stock **381**, non en 476.

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 381 | Marchandises en cours de route | 20 000 | |
| 6031 | Variation de stocks de marchandises | | 20 000 |

---

## 4. Charges à payer

Charges certaines rattachées à l'exercice en cours mais non encore enregistrées faute de pièce comptable. Comptes à terminaison **8**.

| Compte | Libellé |
|--------|---------|
| 408 | Fournisseurs, factures non parvenues |
| 4818 | Fournisseurs d'investissements, factures non parvenues |
| 4281 | Personnel, dettes provisionnées pour congés à payer |
| 4382 | Charges sociales sur congés à payer |
| 4486 | État, charges à payer |
| 1662 | Intérêts courus sur emprunts (majorent la dette financière) |
| 4198 | RRR et autres avoirs à accorder aux clients |

**a — Marchandises livrées, facture non parvenue :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 601x | Achats de marchandises (HT) | 50 000 | |
| 4455 | TVA récupérable sur factures non parvenues (10%) | 5 000 | |
| 408 | Fournisseurs, factures non parvenues | | 55 000 |

**c — Ristourne promise à un client, avoir non émis :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 701x | Ventes de marchandises (ristourne à accorder, HT) | 10 000 | |
| 4435 | TVA sur factures à établir (10%) | 1 000 | |
| 4198 | RRR et autres avoirs à accorder aux clients | | 11 000 |

**d+e — Congés payés à provisionner :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6611 | Appointements et salaires (congés à payer) | 140 000 | |
| 4281 | Personnel, dettes provisionnées pour congés | | 140 000 |
| 6641 | Charges sociales sur rémunération | 35 000 | |
| 4382 | Charges sociales sur congés à payer | | 35 000 |

**h — Intérêts d'emprunt courus non échus :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6712 | Intérêts emprunts auprès des établissements de crédit | 75 000 | |
| 1662 | Intérêts courus sur emprunts | | 75 000 |

**i — Intérêts de retard dus à un fournisseur :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6744 | Intérêts sur dettes commerciales | 7 000 | |
| 4086 | Fournisseurs, intérêts courus | | 7 000 |

---

## 5. Produits constatés d'avance — compte 477

Neutraliser en fin d'exercice la partie des **produits** enregistrés se rapportant à l'exercice suivant.

- Position au bilan : **Passif circulant** (Autres dettes)
- Régularisation hors TVA

**Au 31/12/N — Neutralisation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 706x | Ventes de services (part rattachée à N+1) | 9 000 | |
| 7713 | Intérêts sur créances diverses (part N+1) | 4 000 | |
| 477 | Produits constatés d'avance | | 13 000 |

**Au 01/01/N+1 — Contre-passation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 477 | Produits constatés d'avance (soldé) | 13 000 | |
| 706x | Ventes de services (rattachement à N+1) | | 9 000 |
| 7713 | Intérêts sur créances diverses | | 4 000 |

---

## 6. Produits à recevoir — comptes 4181 / 4098 / 4493

Produits certains rattachés à l'exercice mais non encore comptabilisés. Comptes de tiers à terminaison **8**.

**a — Vente livrée, facture non encore émise :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4181 | Clients, factures à établir (TTC) | 44 000 | |
| 702x | Ventes de produits finis (HT) | | 40 000 |
| 4435 | TVA sur factures à établir (10%) | | 4 000 |

**b — Ristourne promise par un fournisseur, avoir non reçu :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4098 | Fournisseurs, RRR et autres avoirs à obtenir | 22 000 | |
| 6019 | Réductions obtenues sur achats (HT) | | 20 000 |
| 4455 | TVA récupérable sur factures non parvenues (10%) | | 2 000 |

**c — Subvention d'exploitation à recevoir :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4495 | État, subventions d'exploitation à recevoir | 15 000 | |
| 7181 | Autres subventions d'exploitation (État) | | 15 000 |

---

## 7. Régularisation des stocks (rappel synthèse)

### Logique des comptes

| Type de stock | Variation | Classe | Sens stockage | Sens déstockage |
|---------------|-----------|--------|---------------|-----------------|
| Marchandises, matières | 603x | 6 (charges) | Créditeur net (−charges) | Débiteur net (+charges) |
| Produits finis, interm. | 73x | 7 (produits) | Créditeur net (+produits) | Débiteur net (−produits) |

**Inventaire intermittent — Marchandises (stockage +1 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6031 | Variation de stocks marchandises (annulation SI) | 10 000 | |
| 311 | Marchandises — stock début | | 10 000 |
| 311 | Marchandises — stock fin | 11 000 | |
| 6031 | Variation de stocks marchandises (SF) | | 11 000 |

**Inventaire intermittent — Produits finis (déstockage -3 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 736 | Variation de stocks produits finis (déstockage) | 3 000 | |
| 36 | Produits finis — ajustement stock | | 3 000 |

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
