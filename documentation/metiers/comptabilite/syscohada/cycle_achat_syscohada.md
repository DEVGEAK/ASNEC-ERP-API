# Cycle d'Achat — SYSCOHADA

> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 601 | Achats de marchandises |
| 602 | Achats de matières premières |
| 604 | Achats de matières/fournitures consommables |
| 605 | Fournitures non stockables (consommation immédiate) |
| 608 | Achats d'emballages non immobilisés |
| 61 | Services de transports |
| 621–625 | Services liés aux immobilisations |
| 626–638 | Services liés à l'exploitation |
| 4011 | Fournisseurs d'exploitation |
| 481 | Fournisseurs d'investissements |
| 4452 | TVA récupérable sur achats |
| 4451 | TVA récupérable sur immobilisations |
| 4453 | TVA récupérable sur transport |
| 773 | Escomptes obtenus (produit financier) |
| 6019 | Réductions obtenues sur achats (non ventilables) |

---

## 1. Achat de biens consommables (stocks)

Enregistrés en **classe 6 (charges)**. Montant HT (taxes récupérables exclues) + frais accessoires. Contrepartie systématique : **4011 Fournisseurs d'exploitation**.

### 1.1 Achat de marchandises — compte 601

Biens destinés à la revente sans transformation. Crédité dès réception de la facture.
- Frais accessoires : **6015**
- Variation de stock en fin d'exercice : **6031 / 311**

**Étape 1 — Réception de la facture**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 601x | Achats de marchandises (HT) | 1 000 | |
| 6015 | Frais accessoires sur achats (HT) | 80 | |
| 4452 | TVA récupérable sur achats | 108 | |
| 4011 | Fournisseurs d'exploitation | | 1 188 |

> TVA calculée sur base HT + frais accessoires : (1 000 + 80) × 10% = 108.

**Étape 2 — Règlement**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 1 188 | |
| 521 | Banque | | 1 188 |

**Étape 3 — Régularisation stock fin d'exercice (inventaire intermittent)**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6031 | Variation de stocks marchandises | 200 | |
| 311 | Marchandises — stock début | | 200 |
| 311 | Marchandises — stock fin | 250 | |
| 6031 | Variation de stocks marchandises | | 250 |

> Variation nette = +50 (stockage) : 6031 créditeur net → soustraction de charges.

### 1.2 Achat de matières premières — compte 602

Biens destinés à être transformés. Frais accessoires : **6025**. Variation de stock : **6032 / 321**.

### 1.3 Achat de matières/fournitures consommables — compte 604

Biens consommés dans le processus sans se retrouver dans le produit fini. Frais accessoires : **6045**. Variation de stock : **6033 / 33**.

> Le SYSCOHADA laisse à l'entité le choix entre stocker en 33 ou consommer immédiatement en 605.

### 1.4 Achat de fournitures non stockables — compte 605

Biens considérés comme immédiatement consommés (faible valeur ou consommation rapide). Pas de compte de stock. Régularisation possible en fin d'exercice via **476** si stock résiduel.

**Achat en cours d'exercice :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 605x | Fournitures non stockables (HT) | 15 | |
| 4452 | TVA récupérable sur achats | 2 | |
| 4011 | Fournisseurs d'exploitation | | 17 |

**Régularisation en fin d'exercice (si stock résiduel) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 476 | Charges constatées d'avance | 3 | |
| 605x | Fournitures non stockables (neutralisation) | | 3 |

> Au 01/01/N+1 : contre-passation — débit 605x / crédit 476.

### 1.5 Achat d'emballages non immobilisés — compte 608

Emballages perdus ou non récupérables. Frais accessoires : **6085**. Variation de stock : **6038 / 38**.

---

## 2. Achat de services

Charges en **comptes 61, 62 et 63**. Consommés immédiatement. Pas de compte de stock. Contrepartie : **4011**.

### 2.1 Transports — compte 61

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 61x | Services de transports (HT) | 300 | |
| 4453 | TVA récupérable sur transport | 30 | |
| 4011 | Fournisseurs d'exploitation | | 330 |

> La TVA sur transport dispose d'un compte **spécifique : 4453** (distinct du 4452).

### 2.2 Services liés aux immobilisations — comptes 621–625

| Compte | Libellé |
|--------|---------|
| 621 | Sous-traitance générale sur immobilisations |
| 622 | Locations et charges locatives liées aux immobilisations |
| 623 | Redevances de crédit-bail et locations financières |
| 624 | Entretien, réparations et maintenance des immobilisations |
| 625 | Primes d'assurances sur immobilisations |

**Facture de maintenance :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 624x | Entretien et réparations immobilisations (HT) | 1 200 | |
| 4452 | TVA récupérable sur achats | 120 | |
| 4011 | Fournisseurs d'exploitation | | 1 320 |

> Si la dépense augmente la valeur ou la durée de vie → immobiliser en classe 2, pas en 624.

### 2.3 Services liés à l'exploitation — comptes 626–638

| Compte | Libellé |
|--------|---------|
| 626 | Frais postaux et de télécommunications |
| 627 | Publicité, publications et relations publiques |
| 628 | Frais de mission et de réception |
| 631 | Frais bancaires et frais sur effets |
| 632 | Rémunérations d'intermédiaires et honoraires |
| 638 | Autres charges externes liées à l'exploitation |

---

## 3. Achat d'immobilisations

Co-ût d'acquisition = prix HT + frais de transport + assurance + droits de douane + frais de montage et mise en service.
- Contrepartie principale : **481 Fournisseurs d'investissements**
- TVA sur immobilisations : **4451** (distinct du 4452)
- Acomptes : **252 Avances et acomptes sur immobilisations**

**Cas 1 — Achat précédé d'un acompte :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 252 | Avances et acomptes sur immobilisations | 5 000 | |
| 521 | Banque | | 5 000 |

_Réception facture définitive :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2xx | Immobilisation (valeur totale HT + frais) | 20 000 | |
| 4451 | TVA récupérable sur immobilisations | 2 000 | |
| 252 | Acomptes versés sur immobilisations | | 5 000 |
| 481 | Fournisseurs d'investissements (solde) | | 17 000 |

**Cas 2 — Achat sans acompte :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2443 | Matériel informatique (HT + frais) | 3 000 | |
| 4451 | TVA récupérable sur immobilisations | 300 | |
| 481 | Fournisseurs d'investissements | | 3 300 |

---

## 4. Éléments soustractifs de la facture

Enregistrés uniquement sur **facture d'avoir séparée**. Sur facture initiale, ils réduisent directement le montant net sans écriture séparée.

### 4.1 Retours sur achats

Contre-passation exacte de l'écriture d'achat initiale :

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 220 | |
| 60x | Achats (même compte que l'achat initial) | | 200 |
| 4452 | TVA récupérable sur achats (annulation) | | 20 |

### 4.2 Réductions commerciales (RRR) obtenues

**Réduction rattachée à un achat précis :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 110 | |
| 601x | Achats de marchandises (remise 10%) | | 100 |
| 4452 | TVA récupérable (annulation) | | 10 |

**Ristourne globale non ventilable par catégorie :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 550 | |
| 6019 | Réductions obtenues sur achats (non ventilées) | | 500 |
| 4452 | TVA récupérable (annulation) | | 50 |

### 4.3 Escomptes de règlement obtenus — compte 773

Réduction financière pour règlement anticipé. Enregistré **uniquement lors du paiement effectif**. La TVA est recalculée sur la base nette après escompte.

**Chez le client (règlement anticipé — biens d'exploitation) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs — solde dû | 1 100 | |
| 773 | Escomptes obtenus (2% de 1 000) | | 20 |
| 4452 | TVA récupérable (annulation sur escompte) | | 2 |
| 521 | Banque (net versé) | | 1 078 |

> Pour les **immobilisations** : l'escompte vient en **déduction du coût d'acquisition** (crédit compte 2x), pas en 773.

---

## 5. Éléments additifs — Frais accessoires sur achats

Frais annexes directement rattachables à un achat : transport, assurance, droits de douane, commissions.

| Sous-compte | Application |
|-------------|-------------|
| 6015 | Frais sur achats de marchandises |
| 6025 | Frais sur achats de matières premières |
| 6045 | Frais sur achats de matières consommables |
| 6085 | Frais sur achats d'emballages |

---

## 6. Gestion des stocks liée aux achats

Le SYSCOHADA autorise deux méthodes d'inventaire — **même nature d'écritures, seule la fréquence diffère**.

### 6.1 Inventaire intermittent

Régularisation uniquement en fin d'exercice.

**Annulation du stock initial :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 603x | Variation de stocks (annulation SI) | SI | |
| 3xx | Stock | | SI |

**Constatation du stock final :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 3xx | Stock | SF | |
| 603x | Variation de stocks | | SF |

> Si SF > SI → stockage (603x créditeur net). Si SF < SI → déstockage (603x débiteur net = charge).

### 6.2 Inventaire permanent

Chaque entrée (achat) et sortie (vente/consommation) est enregistrée au moment où elle se produit.

**Entrée en stock (à chaque achat) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 3xx | Stock — entrée | XX | |
| 603x | Variation de stocks — entrée | | XX |

**Sortie de stock (à chaque vente ou consommation) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 603x | Variation de stocks — sortie | XX | |
| 3xx | Stock — sortie | | XX |

### 6.3 Régularisation des fournitures non stockables — compte 476

Pour les fournitures enregistrées en 605 dont il reste un stock physique au 31/12 :

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 476 | Charges constatées d'avance | 3 | |
| 605x | Fournitures non stockables (neutralisation) | | 3 |

---

## 7. TVA sur achats

### 7.1 TVA récupérable sur achats — compte 4452

TVA supportée sur les achats courants de biens consommables et de services, déductible de la TVA collectée.

### 7.2 TVA récupérable sur immobilisations — compte 4451

TVA sur acquisitions d'immobilisations. Compte **distinct du 4452** pour faciliter le suivi et les régularisations (révisions du prorata de déduction).

**Centralisation TVA en fin de période :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4441 | État, TVA due (TVA collectée) | 60 | |
| 4451 | TVA récupérable sur immobilisations | | 15 |
| 4452 | TVA récupérable sur achats | | 18 |
| 4453 | TVA récupérable sur transport | | 11 |
| 4431 | TVA facturée sur ventes | | 35 |
| 4441 | État, TVA due (solde à payer : 60-44=16) | | 16 |

> Si TVA récupérable > TVA collectée → solde débiteur de 4441 viré au compte **4449 Crédit de TVA à reporter**.

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
