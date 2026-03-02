# Écritures Comptables — Salaires Bruts et Paie
### Tous les cas de figure

---

## Qu'est-ce que la comptabilisation des salaires ?

La comptabilisation des salaires désigne l'**ensemble des écritures comptables qui enregistrent les charges liées à la rémunération du personnel** : salaire brut, cotisations sociales salariales et patronales, avantages en nature, primes, indemnités et le paiement effectif aux salariés.

### But

Traduire fidèlement en comptabilité toutes les obligations financières nées de la **relation de travail** entre l'entreprise et ses salariés, depuis la constatation du salaire brut jusqu'au versement du net et au paiement des charges sociales aux organismes collecteurs.

### Importance

- La masse salariale représente souvent la **principale charge** de l'entreprise : son enregistrement exact conditionne la fiabilité du résultat.
- Les **bulletins de paie** sont des pièces justificatives légalement obligatoires, conservées 5 ans minimum (50 ans pour les données individuelles).
- Les **déclarations sociales** (DSN — Déclaration Sociale Nominative) sont transmises mensuellement aux organismes sociaux et doivent correspondre exactement aux écritures comptables.
- Le respect des **délais de paiement** (salaires au plus tard le dernier jour du mois, charges sociales selon l'effectif) est une obligation légale dont le non-respect entraîne des pénalités.

### À quoi ça sert

- Enregistrer la **dette envers les salariés** (salaire net à payer).
- Enregistrer les **dettes envers les organismes sociaux** (URSSAF, caisse de retraite, mutuelle…).
- Calculer et isoler la **charge patronale totale** pour l'entreprise.
- Alimenter les **déclarations fiscales et sociales** (DSN, DADS, liasse fiscale).
- Suivre les **congés payés, provisions et avantages** liés au personnel.

### À quel moment ça intervient

| Moment | Déclencheur |
|---|---|
| **Fin de mois** | Comptabilisation du bulletin de paie (salaire brut, cotisations, net) |
| **Jour de paiement** | Versement du salaire net au salarié |
| **Échéance sociale** | Paiement des cotisations à l'URSSAF et autres organismes |
| **Chaque trimestre / an** | Provision pour congés payés, 13e mois |
| **En cours de mois** | Acompte sur salaire demandé par le salarié |
| **En fin d'exercice** | Régularisation : salaires à payer (SAP), charges à payer (CAS) |

---

## Comment se synchronisent les flux de la paie ?

La paie met en jeu plusieurs flux simultanés qu'il faut bien distinguer :

```
BULLETIN DE PAIE — Décomposition du coût total employeur
─────────────────────────────────────────────────────────

 SALAIRE BRUT
 ├── Cotisations salariales     → déduit du brut → réduit le net
 │   (URSSAF, retraite, chômage, mutuelle salarié…)
 └── Net à payer                → versé au salarié

 +

 CHARGES PATRONALES             → coût supplémentaire pour l'entreprise
 (URSSAF patronal, retraite, prévoyance, formation…)

 = COÛT TOTAL EMPLOYEUR = Salaire brut + Charges patronales
```

**Synchronisation des comptes :**

| Flux | Compte débité | Compte crédité |
|---|---|---|
| Constatation salaire brut | 641 Salaires bruts | 421 Rémunérations dues |
| Cotisations salariales | 421 Rémunérations dues | 431 URSSAF / 437 Autres org. |
| Charges patronales | 645 Charges sociales | 431 URSSAF / 437 Autres org. |
| Paiement salaire net | 421 Rémunérations dues | 512 Banque |
| Paiement cotisations | 431 / 437 | 512 Banque |
| Acompte salarié | 425 Avances / acomptes | 512 Banque |
| Imputation acompte | 421 Rémunérations dues | 425 Avances / acomptes |

---

## Sommaire des scénarios

1. [Écriture de paie standard — Salarié cadre](#1-écriture-de-paie-standard--salarié-cadre)
2. [Écriture de paie standard — Salarié non-cadre](#2-écriture-de-paie-standard--salarié-non-cadre)
3. [Paiement du salaire net](#3-paiement-du-salaire-net)
4. [Paiement des cotisations sociales](#4-paiement-des-cotisations-sociales)
5. [Acompte sur salaire](#5-acompte-sur-salaire)
6. [Avantage en nature — véhicule de fonction](#6-avantage-en-nature--véhicule-de-fonction)
7. [Prime exceptionnelle](#7-prime-exceptionnelle)
8. [13e mois — provision et paiement](#8-13e-mois--provision-et-paiement)
9. [Congés payés — provision mensuelle](#9-congés-payés--provision-mensuelle)
10. [Congés payés — prise de congés](#10-congés-payés--prise-de-congés)
11. [Indemnité de licenciement](#11-indemnité-de-licenciement)
12. [Arrêt maladie — subrogation](#12-arrêt-maladie--subrogation)
13. [Titre-restaurant (tickets resto)](#13-titre-restaurant--tickets-resto)
14. [Mutuelle entreprise (participation employeur)](#14-mutuelle-entreprise--participation-employeur)
15. [Salaires à payer (SAP) — écriture d'inventaire](#15-salaires-à-payer-sap--écriture-dinventaire)
16. [Charges sociales à payer (CAS) — écriture d'inventaire](#16-charges-sociales-à-payer-cas--écriture-dinventaire)
17. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
18. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Écriture de paie standard — Salarié cadre

### Contexte
Bulletin de paie de mars 2026 d'un cadre. Décomposition complète :

| Élément | Montant |
|---|---|
| Salaire brut | 4 000,00 € |
| Cotisations salariales (≈ 22 %) | -880,00 € |
| **Net à payer** | **3 120,00 €** |
| Charges patronales (≈ 42 %) | +1 680,00 € |
| **Coût total employeur** | **5 680,00 €** |

> Les taux sont indicatifs. Ils varient selon la convention collective, le statut cadre/non-cadre, le niveau de salaire et les accords d'entreprise.

### Écriture 1 — Constatation du salaire brut et des cotisations salariales

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6411 | Salaires bruts — personnel cadre | 4 000,00 | |
| 31/03/2026 | 421 | Personnel — rémunérations dues | | 3 120,00 |
| 31/03/2026 | 4312 | Cotisations URSSAF (part salariale) | | 520,00 |
| 31/03/2026 | 4372 | Cotisations retraite (part salariale) | | 240,00 |
| 31/03/2026 | 4374 | Cotisations prévoyance/mutuelle (sal.) | | 120,00 |

> Le compte **421** représente la **dette nette envers le salarié**. Les comptes 431x/437x représentent les **dettes envers les organismes sociaux** pour la part salariale (prélevée sur le brut du salarié).

### Écriture 2 — Constatation des charges patronales

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6451 | Cotisations URSSAF (part patronale) | 900,00 | |
| 31/03/2026 | 6453 | Cotisations retraite (part patronale) | 480,00 | |
| 31/03/2026 | 6454 | Cotisations prévoyance (part patronale) | 180,00 | |
| 31/03/2026 | 6457 | Cotisations chômage (part patronale) | 120,00 | |
| 31/03/2026 | 4312 | Cotisations URSSAF (part patronale) | | 900,00 |
| 31/03/2026 | 4372 | Cotisations retraite (part patronale) | | 480,00 |
| 31/03/2026 | 4374 | Cotisations prévoyance (part patronale) | | 180,00 |
| 31/03/2026 | 4312 | Cotisations chômage (part patronale) | | 120,00 |

> Les charges patronales **s'ajoutent** au coût du salarié pour l'entreprise. Elles ne transitent pas par le compte 421 (elles ne sont pas dues au salarié) mais directement aux organismes sociaux (431x/437x).

---

## 2. Écriture de paie standard — Salarié non-cadre

### Contexte
Bulletin de mars 2026 d'un employé non-cadre au SMIC (environ 1 801,80 € brut en 2026) :

| Élément | Montant |
|---|---|
| Salaire brut | 1 801,80 € |
| Cotisations salariales (≈ 22 %) | -396,40 € |
| **Net à payer** | **1 405,40 €** |
| Charges patronales (≈ 35 % après réductions) | +630,63 € |
| **Coût total employeur** | **2 432,43 €** |

> Les employeurs bénéficient de la **réduction générale de cotisations patronales** (ex-réduction Fillon) sur les bas salaires, significativement applicable au SMIC.

### Écriture 1 — Constatation du salaire brut

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6412 | Salaires bruts — personnel non-cadre | 1 801,80 | |
| 31/03/2026 | 421 | Personnel — rémunérations dues | | 1 405,40 |
| 31/03/2026 | 4312 | Cotisations URSSAF (part salariale) | | 270,27 |
| 31/03/2026 | 4372 | Cotisations retraite (part salariale) | | 90,09 |
| 31/03/2026 | 4374 | Cotisations mutuelle (part salariale) | | 36,04 |

### Écriture 2 — Constatation des charges patronales

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6451 | Cotisations URSSAF (part patronale) | 630,63 | |
| 31/03/2026 | 4312 | Cotisations URSSAF (part patronale) | | 630,63 |

> La **réduction générale** (Fillon) réduit fortement les charges patronales au niveau du SMIC. Elle est calculée automatiquement via la DSN et apparaît en déduction dans le détail des cotisations.

---

## 3. Paiement du salaire net

### Contexte
Paiement par virement bancaire du salaire net de **3 120 €** au cadre du scénario 1, le 28/03 (dernier jour ouvrable du mois).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 28/03/2026 | 421 | Personnel — rémunérations dues | 3 120,00 | |
| 28/03/2026 | 512 | Banque | | 3 120,00 |

> Le compte **421 est soldé** : la dette envers le salarié est éteinte. Le virement doit être émis **au plus tard le dernier jour du mois** pour respecter les obligations légales.

**Synchronisation :** Le 421 (constaté à la fin du mois lors du bulletin) se solde ici par un crédit banque. C'est exactement le même mécanisme que le 401 fournisseur soldé par la banque.

---

## 4. Paiement des cotisations sociales

### Contexte
Paiement de l'ensemble des cotisations sociales du mois (part salariale + part patronale) à l'URSSAF et aux autres organismes.

| Organisme | Part salariale | Part patronale | Total |
|---|---|---|---|
| URSSAF | 520,00 € | 900,00 € | 1 420,00 € |
| Retraite complémentaire | 240,00 € | 480,00 € | 720,00 € |
| Prévoyance/Mutuelle | 120,00 € | 180,00 € | 300,00 € |
| Chômage | — | 120,00 € | 120,00 € |
| **Total** | **880,00 €** | **1 680,00 €** | **2 560,00 €** |

### Écriture de paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/04/2026 | 4312 | URSSAF (sal. + pat.) | 1 420,00 | |
| 05/04/2026 | 4372 | Retraite (sal. + pat.) | 720,00 | |
| 05/04/2026 | 4374 | Prévoyance/Mutuelle (sal. + pat.) | 300,00 | |
| 05/04/2026 | 4312 | Chômage (part patronale) | 120,00 | |
| 05/04/2026 | 512 | Banque | | 2 560,00 |

> Les comptes 431x et 437x sont **soldés** après paiement. Le délai de paiement dépend de l'effectif : **15 du mois suivant** pour les entreprises de moins de 50 salariés, **5 du mois suivant** pour les plus de 50 salariés.

---

## 5. Acompte sur salaire

### Contexte
Un salarié demande un acompte de **500 €** en milieu de mois (le 15/03). L'acompte est versé par virement.

### Versement de l'acompte (15/03)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 425 | Personnel — avances et acomptes | 500,00 | |
| 15/03/2026 | 512 | Banque | | 500,00 |

> Le compte **425** est une **créance sur le salarié** : l'entreprise a versé de l'argent que le salarié n'a pas encore "gagné" au sens du bulletin de paie.

### Imputation sur le bulletin de paie de fin de mois

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 421 | Personnel — rémunérations dues | 500,00 | |
| 31/03/2026 | 425 | Personnel — avances et acomptes | | 500,00 |

> L'acompte est **déduit du net à payer** sur le bulletin. Le compte 425 est soldé, et le salarié ne reçoit que le **net restant** (ici 3 120 - 500 = 2 620 €) lors du paiement principal.

### Paiement du solde net en fin de mois

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 28/03/2026 | 421 | Personnel — rémunérations dues | 2 620,00 | |
| 28/03/2026 | 512 | Banque | | 2 620,00 |

---

## 6. Avantage en nature — Véhicule de fonction

### Contexte
Un salarié dispose d'un véhicule de fonction. L'avantage en nature est évalué à **250 € brut/mois**. Il est intégré dans le salaire brut et soumis à cotisations.

| Élément | Montant |
|---|---|
| Salaire brut en espèces | 3 000,00 € |
| Avantage en nature véhicule | 250,00 € |
| **Salaire brut total** | **3 250,00 €** |
| Cotisations salariales (22 % sur 3 250) | -715,00 € |
| **Net en espèces à verser** | **2 285,00 €** |

> L'avantage en nature est **déduit du net en espèces** mais le salarié reçoit bien sa rémunération totale (espèces + avantage).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6411 | Salaires bruts (dont AEN 250 €) | 3 250,00 | |
| 31/03/2026 | 421 | Rémunérations dues (net espèces) | | 2 285,00 |
| 31/03/2026 | 4312 | Cotisations salariales | | 715,00 |
| 31/03/2026 | 7584 | Produits sur avantages en nature | | 250,00 |

> Le compte **7584** (ou 791 selon les pratiques) neutralise le coût de l'avantage en nature : l'entreprise "se refacture" la valeur de l'avantage accordé. Certaines entreprises utilisent un compte de charge à la place pour simplifier.

---

## 7. Prime exceptionnelle

### Contexte
Versement d'une **prime exceptionnelle de 1 000 €** à un salarié cadre en mars 2026 (prime de performance, soumise à cotisations sociales normales).

### Écriture du bulletin intégrant la prime

| Élément | Montant |
|---|---|
| Salaire brut de base | 4 000,00 € |
| Prime exceptionnelle | 1 000,00 € |
| **Salaire brut total** | **5 000,00 €** |
| Cotisations salariales (22 %) | -1 100,00 € |
| **Net à payer** | **3 900,00 €** |

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6411 | Salaires bruts — base | 4 000,00 | |
| 31/03/2026 | 6414 | Indemnités et avantages divers (prime) | 1 000,00 | |
| 31/03/2026 | 421 | Rémunérations dues | | 3 900,00 |
| 31/03/2026 | 4312 | Cotisations salariales | | 1 100,00 |

> La prime est enregistrée dans un sous-compte distinct (**6414**) pour faciliter le suivi analytique et la justification en cas de contrôle fiscal.

---

## 8. 13e mois — Provision et paiement

### Contexte
L'entreprise verse un 13e mois à ses salariés en décembre. Pour étaler la charge sur l'année, elle **provisionne 1/12e chaque mois**. Pour un salarié avec un brut de **3 000 €/mois**, la provision mensuelle est de **250 €**.

### Provision mensuelle (janvier à novembre)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6414 | Indemnités — provision 13e mois | 250,00 | |
| 31/03/2026 | 1538 | Provisions pour charges de personnel | | 250,00 |

### Paiement du 13e mois en décembre (brut 3 000 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 1538 | Provisions pour charges de personnel | 2 750,00 | |
| 31/12/2026 | 6414 | Indemnités — 13e mois (solde) | 250,00 | |
| 31/12/2026 | 421 | Rémunérations dues | | 2 340,00 |
| 31/12/2026 | 4312 | Cotisations salariales | | 660,00 |

> La provision de 11 mois (11 × 250 = 2 750 €) est reprise en décembre. Le dernier mois (250 €) est comptabilisé directement en charge. Le total (3 000 €) correspond au 13e mois brut.

---

## 9. Congés payés — Provision mensuelle

### Contexte
L'entreprise provisionne chaque mois les congés payés acquis. La provision se calcule sur la masse salariale brute chargée. Pour un salarié avec **3 000 € brut** et un taux de provision de **10 %** (règle des 10 % incluant les charges sociales sur CP) :

| Élément | Calcul | Montant |
|---|---|---|
| Provision congés (brut) | 3 000 × 10 % | 300,00 € |
| Provision charges sociales sur CP | 300 × 42 % | 126,00 € |
| **Provision totale mensuelle** | | **426,00 €** |

### Écriture de provision mensuelle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6412 | Salaires — provision congés payés | 300,00 | |
| 31/03/2026 | 6451 | Charges sociales — provision congés | 126,00 | |
| 31/03/2026 | 1582 | Provisions pour congés payés | | 426,00 |

---

## 10. Congés payés — Prise de congés

### Contexte
En août, le salarié prend **2 semaines de congés** correspondant à une charge provisionnée de **600 € brut + 252 € de charges** (provisions antérieures utilisées).

### Reprise de provision lors de la prise des congés

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/08/2026 | 1582 | Provisions pour congés payés | 852,00 | |
| 31/08/2026 | 6412 | Salaires bruts (congés pris) | | 600,00 |
| 31/08/2026 | 6451 | Charges sociales (congés pris) | | 252,00 |

> La provision est **reprise à hauteur de la charge réelle** des congés pris. Le bulletin de paie du mois d'août intègre normalement le salaire brut (incluant la période de congés), la provision venant neutraliser la charge.

---

## 11. Indemnité de licenciement

### Contexte
Licenciement d'un salarié. Indemnité légale de licenciement : **8 000 €**. Cette indemnité est **exonérée de cotisations sociales** jusqu'à un certain plafond, et **exonérée d'IR** dans certaines limites.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6416 | Indemnités de licenciement | 8 000,00 | |
| 31/03/2026 | 421 | Rémunérations dues | | 8 000,00 |

### Paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 421 | Rémunérations dues | 8 000,00 | |
| 31/03/2026 | 512 | Banque | | 8 000,00 |

> L'indemnité légale de licenciement est une **charge exceptionnelle** sur le plan économique mais reste en **charges de personnel** (6416). Elle n'est pas soumise aux cotisations sociales dans la limite de 2 fois le plafond annuel de la SS (ou selon barème). Pas d'écriture de cotisations ici.

---

## 12. Arrêt maladie — Subrogation

### Contexte
Un salarié est arrêté 10 jours en mars. L'entreprise maintient son salaire (subrogation) et se fait rembourser par la Sécurité Sociale.

| Élément | Montant |
|---|---|
| Salaire brut du mois | 3 000,00 € |
| dont indemnités journalières (IJ) attendues de la SS | 650,00 € |
| Net maintenu par l'entreprise | 3 000,00 € (intégral) |

### Écriture du bulletin de paie (salaire maintenu intégral)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6411 | Salaires bruts | 3 000,00 | |
| 31/03/2026 | 421 | Rémunérations dues | | 2 340,00 |
| 31/03/2026 | 4312 | Cotisations salariales | | 660,00 |

### Constatation de la créance IJ sur la Sécurité Sociale

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 4385 | Organismes sociaux — IJ à recevoir | 650,00 | |
| 31/03/2026 | 6411 | Salaires bruts (IJ remboursées) | | 650,00 |

> La créance sur la SS **réduit la charge salariale nette** de l'entreprise. Le compte 4385 est une créance en attente du virement de remboursement.

### Réception du remboursement IJ par la SS

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/04/2026 | 512 | Banque | 650,00 | |
| 15/04/2026 | 4385 | Organismes sociaux — IJ à recevoir | | 650,00 |

---

## 13. Titre-restaurant (tickets resto)

### Contexte
L'entreprise attribue des **titres-restaurant** à ses salariés. Valeur faciale : **10 € par titre**. Part patronale : **6 €** (60 %, dans les limites d'exonération). Part salariale : **4 €**.

Pour 20 jours de travail/mois → 20 titres → 200 € de valeur totale.

| | Part patronale | Part salariale | Total |
|---|---|---|---|
| Par titre | 6,00 € | 4,00 € | 10,00 € |
| 20 titres | 120,00 € | 80,00 € | 200,00 € |

### Achat des titres-restaurant

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 6065 | Titres-restaurant | 200,00 | |
| 01/03/2026 | 512 | Banque | | 200,00 |

### Déduction de la part salariale sur le bulletin

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 421 | Rémunérations dues | 80,00 | |
| 31/03/2026 | 4382 | Dettes envers le personnel (TR) | | 80,00 |

> La part salariale est **retenue sur le net à payer**. La part patronale (120 €) est exonérée de cotisations sociales dans la limite légale (6,50 € par titre en 2026 environ).

---

## 14. Mutuelle entreprise — Participation employeur

### Contexte
L'entreprise prend en charge **60 € HT/mois** de cotisation mutuelle par salarié (obligation ANI — au moins 50 % de la cotisation de base). Le salarié paie le solde (ex : 40 €) déduit de son net.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6454 | Cotisations prévoyance/mutuelle (pat.) | 60,00 | |
| 31/03/2026 | 4374 | Organismes prévoyance/mutuelle | | 60,00 |
| 31/03/2026 | 421 | Rémunérations dues (retenue salarié) | 40,00 | |
| 31/03/2026 | 4374 | Organismes prévoyance/mutuelle | | 40,00 |

### Paiement à l'organisme de mutuelle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/04/2026 | 4374 | Organismes prévoyance/mutuelle | 100,00 | |
| 05/04/2026 | 512 | Banque | | 100,00 |

> La participation patronale à la mutuelle est **exonérée de cotisations sociales** dans la limite de 6 % du PASS + 1,5 % de la rémunération brute (plafonnée à 12 % du PASS).

---

## 15. Salaires à payer (SAP) — Écriture d'inventaire

### Contexte
Au 31/12, les salaires de décembre ne sont **pas encore versés** (virement prévu le 28/12 mais pas encore enregistré). Salaires nets de décembre : **12 500 €** pour l'ensemble du personnel.

### Régularisation au 31/12

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 641 | Salaires bruts (déjà constatés) | — | — |
| 31/12/2026 | 421 | Rémunérations dues | 12 500,00 | |
| 31/12/2026 | 4282 | Dettes provisoires envers le personnel | | 12 500,00 |

> Si les bulletins de paie de décembre ont déjà été enregistrés en 641/421, on vérifie simplement que le 421 est bien ouvert. Si le bulletin n'a pas encore été comptabilisé, on constate la **dette provisoire** via le compte 4282 en attendant les bulletins définitifs.

---

## 16. Charges sociales à payer (CAS) — Écriture d'inventaire

### Contexte
Au 31/12, les cotisations sociales du mois de décembre (échéance en janvier) ne sont pas encore payées. Total cotisations : **8 200 €**.

### Régularisation au 31/12

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6451 | Charges sociales (si pas encore constatées) | 8 200,00 | |
| 31/12/2026 | 4386 | Organismes sociaux — charges à payer | | 8 200,00 |

> Le compte **4386** constate la **dette sociale** de décembre, payable en janvier. Il garantit le rattachement de la charge à l'exercice concerné (principe d'indépendance des exercices).

### Paiement en janvier (contre-passation non nécessaire ici)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/01/2027 | 4386 | Organismes sociaux — charges à payer | 8 200,00 | |
| 15/01/2027 | 512 | Banque | | 8 200,00 |

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 421 | Personnel — rémunérations dues | Passif |
| 425 | Personnel — avances et acomptes | Actif |
| 4282 | Dettes provisoires envers le personnel | Passif |
| 4312 | Cotisations URSSAF (sal. et pat.) | Passif |
| 4372 | Cotisations retraite complémentaire | Passif |
| 4374 | Cotisations prévoyance / mutuelle | Passif |
| 4382 | Dettes envers le personnel (divers) | Passif |
| 4385 | Organismes sociaux — IJ à recevoir | Actif |
| 4386 | Organismes sociaux — charges à payer | Passif |
| 512 | Banque | Actif |
| 1538 | Provisions pour charges de personnel | Passif |
| 1582 | Provisions pour congés payés | Passif |
| 6065 | Titres-restaurant | Charge |
| 6411 | Salaires bruts — cadres | Charge |
| 6412 | Salaires bruts — non-cadres | Charge |
| 6414 | Indemnités et avantages divers | Charge |
| 6416 | Indemnités de licenciement | Charge |
| 6451 | Cotisations URSSAF (part patronale) | Charge |
| 6453 | Cotisations retraite (part patronale) | Charge |
| 6454 | Cotisations prévoyance (part patronale) | Charge |
| 6457 | Cotisations chômage (part patronale) | Charge |

---

## Points clés à retenir

- **Salaire brut ≠ coût total employeur :** Le coût réel pour l'entreprise est le salaire brut **plus** les charges patronales. Pour un brut de 3 000 €, le coût employeur est d'environ 4 200 € (selon secteur et effectif).
- **421 = dette nette envers le salarié :** Ce compte est crédité lors du bulletin (net à payer) et débité lors du virement de salaire. Il doit être soldé chaque mois.
- **Cotisations salariales vs patronales :** Les salariales sont **prélevées sur le brut** (elles réduisent le net) ; les patronales sont **en supplément** (elles augmentent le coût employeur). Les deux atterrissent dans les comptes 431x/437x.
- **Acompte (425) :** Créance sur le salarié jusqu'à imputation sur le bulletin. Ne jamais confondre avec le 421 (dette envers le salarié).
- **Provisions CP et 13e mois :** Permettent d'étaler la charge sur l'exercice et de respecter le principe d'indépendance des exercices. La provision est reprise lors du paiement effectif.
- **Délais légaux :** Salaire net → dernier jour ouvrable du mois. Cotisations URSSAF → 15 du mois suivant (< 50 sal.) ou 5 du mois suivant (≥ 50 sal.).
- **DSN :** La Déclaration Sociale Nominative (DSN) est transmise mensuellement. Elle doit être cohérente avec les bulletins de paie et les écritures comptables.
- **Subrogation maladie :** L'entreprise maintient le salaire et se fait rembourser les IJ par la SS via le compte 4385 (créance). La charge nette pour l'entreprise est réduite du montant remboursé.
- **Solde débiteur du 421 :** Anomalie à investiguer immédiatement — cela signifie qu'on a payé plus que ce qui était dû au salarié.
