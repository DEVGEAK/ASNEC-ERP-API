# Charges de Personnel — SYSCOHADA

> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 6611 | Appointements, salaires, traitements — personnel national |
| 6612 | Primes et gratifications |
| 6613 | Congés payés |
| 662x | Rémunérations — personnel expatrié |
| 663x | Indemnités et avantages divers |
| 422 | Personnel, rémunérations dues |
| 421 | Avances et acomptes sur salaires |
| 423 | Oppositions et saisies-arrêts |
| 431 | Sécurité sociale |
| 432 | Retraite complémentaire |
| 433 | Autres organismes sociaux |
| 447 | État, impôts retenus à la source (IRPP/IGR) |
| 6641 | Charges sociales — personnel national (patronales) |
| 6642 | Charges sociales — personnel expatrié (patronales) |
| 6617 | Avantages en nature — personnel national |
| 781 | Transferts de charges d'exploitation |
| 637 | Rémunérations de personnel extérieur |
| 667 | Rémunération transférée de personnel extérieur |
| 6661 | Rémunération du travail de l'exploitant |
| 6662 | Charges sociales de l'exploitant individuel |
| 454 | Exploitant, compte personnel |

---

## Principe général

La paie se déroule en **5 étapes** successives via le compte **422 Personnel rémunérations dues** :

1. Comptabilisation du salaire **brut** (crédit 422)
2. Virement des cotisations salariales (débit 422 → crédit 431/432)
3. Virement des autres retenues (débit 422 → crédit 421/423/447)
4. Remboursement de frais (crédit 422 → débit comptes de charges)
5. Paiement du net à payer (débit 422 → crédit 521/571/55x)

---

## 1. Rémunération directe — Salaire brut

Les rémunérations sont comptabilisées pour leur montant **BRUT** au débit des comptes 661–663, en contrepartie du crédit du compte **422 Personnel rémunérations dues**.

**Étape 1 — Comptabilisation du salaire brut :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6611 | Appointements et salaires — personnel national | 110 000 | |
| 6612 | Primes et gratifications | 10 000 | |
| 422 | Personnel, rémunérations dues (brut total) | | 120 000 |

> Le compte 422 est crédité du salaire brut total. Il sera ensuite débité successivement des retenues salariales, des avances/acomptes, des saisies, de l'impôt à la source.

---

## 2. Retenues salariales (cotisations salariales)

Retenues pratiquées sur le salaire brut au titre des cotisations sociales obligatoires du salarié.

**Étape 2 — Virement des cotisations salariales :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 422 | Personnel, rémunérations dues | 19 000 | |
| 431 | Sécurité sociale (cotisation salariale) | | 12 000 |
| 432 | Retraite complémentaire (cotisation salariale) | | 7 000 |

> Après cette écriture : solde créditeur de 422 = 120 000 - 19 000 = **101 000** (salaire net social).

---

## 3. Autres retenues sur salaires

Retenues hors cotisations sociales : avances/acomptes, saisies-arrêts, impôt à la source.

**Étape 3 — Virement des retenues hors cotisations :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 422 | Personnel, rémunérations dues | 65 000 | |
| 4212 | Personnel, acomptes versés | | 40 000 |
| 4232 | Personnel, saisies-arrêts | | 20 000 |
| 447 | État, impôts retenus à la source (IRPP) | | 5 000 |

> Après cette écriture : solde créditeur de 422 = 101 000 - 65 000 = **36 000**. C'est le net à payer.

---

## 4. Remboursement de frais

Les remboursements de frais professionnels sont débités **par nature** dans les comptes 60–63 (pas en 661). Ils augmentent le net à payer.

**Étape 4 — Comptabilisation du remboursement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6055 | Fournitures de bureau non stockables (sur justificatifs) | 2 000 | |
| 422 | Personnel, rémunérations dues | | 2 000 |

> Solde final de 422 = 36 000 + 2 000 = **38 000** net à payer.

---

## 5. Paiement du net à payer

**Étape 5 — Versement du net au salarié :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 422 | Personnel, rémunérations dues (net à payer soldé) | 38 000 | |
| 521 | Banque (virement salaire) | | 38 000 |

> Le compte 422 est entièrement soldé. Le solde zéro confirme que toutes les rémunérations dues ont été soit retenues, soit payées.

---

## 6. Cotisations patronales

Cotisations à la charge de l'employeur, calculées sur la base des bordereaux déclaratifs.

**Comptabilisation des charges patronales :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6641 | Charges sociales — personnel national | 29 000 | |
| 431 | Sécurité sociale (cotisation patronale) | | 18 000 |
| 432 | Retraite complémentaire (cotisation patronale) | | 11 000 |

> À ce stade, les comptes 431 et 432 cumulent cotisations salariales ET patronales :
> - 431 = 12 000 (salarial) + 18 000 (patronal) = 30 000
> - 432 = 7 000 (salarial) + 11 000 (patronal) = 18 000

---

## 7. Versement aux organismes sociaux

**Versement trimestriel (solde des comptes 431/432) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 431 | Sécurité sociale (sal. 12 000 + pat. 18 000) | 30 000 | |
| 432 | Retraite complémentaire (sal. 7 000 + pat. 11 000) | 18 000 | |
| 521 | Banque | | 48 000 |

---

## 8. Avances et acomptes au personnel — compte 421

- **Avance (4211)** : consentie avant toute prestation de travail.
- **Acompte (4212)** : après prestation, avant bulletin mensuel.

**Versement d'un acompte en cours de mois :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4212 | Personnel, acomptes sur salaire | 40 000 | |
| 521 | Banque | | 40 000 |

**Récupération lors du bulletin de paie :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 422 | Personnel, rémunérations dues | 40 000 | |
| 4212 | Personnel, acomptes sur salaire (soldé) | | 40 000 |

---

## 9. Avantages en nature — compte 6617 / 781

En cours d'exercice : charges enregistrées **par nature** (622 loyer, 604 carburant...).
En fin d'exercice : transfert vers **6617/6627** par le crédit de **781 Transferts de charges d'exploitation**.

**En cours d'exercice — loyer mis à disposition :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 622 | Locations et charges locatives | 8 000 | |
| 4011 | Fournisseurs d'exploitation | | 8 000 |

**En fin d'exercice — Transfert en avantages en nature :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6617 | Avantages en nature (loyer salarié) | 8 000 | |
| 781 | Transferts de charges d'exploitation | | 8 000 |

> Le compte 781 neutralise la charge enregistrée en 622. Effet net = reclassement, sans impact sur le résultat.

---

## 10. Personnel extérieur et rémunération de l'exploitant

### 10.1 Personnel extérieur (intérimaires)

En cours d'exercice → **637** (service extérieur). En fin d'exercice → transféré en **667** pour inclusion dans les charges de personnel.

**Facture d'intérim :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 637 | Rémunérations de personnel extérieur (HT) | 50 000 | |
| 4452 | TVA récupérable sur achats | 5 000 | |
| 4011 | Fournisseurs d'exploitation | | 55 000 |

**Transfert en fin d'exercice :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 667 | Rémunération transférée de personnel extérieur | 50 000 | |
| 637 | Rémunérations de personnel extérieur (soldé) | | 50 000 |

### 10.2 Rémunération de l'exploitant individuel

- **6661** : Rémunération du travail de l'exploitant (facultatif)
- **6662** : Charges sociales de l'exploitant individuel (**obligatoire**)

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6661 | Rémunération du travail de l'exploitant | 80 000 | |
| 6662 | Charges sociales de l'exploitant individuel | 12 000 | |
| 454 | Exploitant, compte personnel | | 92 000 |

---

## 11. Synthèse — Exemple complet (Application 10 SYSCOHADA)

Bulletin de paie d'un cadre national :
- Brut : 120 000 (appointements 110 000 + prime 10 000)
- Cotisations salariales : SS 12 000, retraite 7 000
- Impôt source : 5 000
- Saisie-arrêt : 20 000
- Acompte versé : 40 000
- Remboursement frais : 2 000
- Avantage en nature logement : 8 000
- Cotisations patronales : SS 18 000, retraite 11 000

**Calcul du net à payer** :
120 000 (brut) - 19 000 (cotisations salariales) - 65 000 (impôt + saisie + acompte) + 2 000 (remboursement frais) = **38 000**

**Coût total employeur** :
120 000 (brut) + 29 000 (cotisations patronales) + 8 000 (avantage nature, neutralisé par 781) + 2 000 (frais remboursés) = **151 000**

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
