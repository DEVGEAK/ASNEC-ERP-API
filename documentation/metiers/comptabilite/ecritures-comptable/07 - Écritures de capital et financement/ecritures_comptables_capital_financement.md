# Écritures Comptables — Capital et Financement
### Du schéma simplifié à la réalité complète

---

## Pourquoi ce document ?

Le schéma classique enseigné est le suivant :

```
456  / 101   →  Apport en capital (constitution ou augmentation)
512  / 164   →  Réception d'un emprunt bancaire
164 + 661 / 512  →  Remboursement emprunt (capital + intérêts)
120  / 457   →  Distribution de dividendes
```

Ce schéma est **juste dans son principe** mais **très incomplet en pratique**. Le financement d'une entreprise passe par de nombreux mécanismes au-delà du capital social et de l'emprunt classique : augmentations de capital, primes d'émission, comptes courants d'associés, obligations, subventions, leasing, affacturage. Ce document couvre l'**ensemble du circuit de financement** d'une entreprise.

---

## Partie 1 — Vue d'ensemble des sources de financement

### Les grandes familles de financement

```
FINANCEMENT DE L'ENTREPRISE
│
├── 1. FINANCEMENT PAR FONDS PROPRES
│   ├── Constitution du capital          → 456 / 101
│   ├── Augmentation de capital          → 456 / 101 + 1041
│   ├── Incorporation de réserves        → 106x / 101
│   ├── Affectation du résultat          → 120 / 106x / 457
│   └── Subventions d'investissement     → 131 / 777
│
├── 2. FINANCEMENT PAR QUASI-FONDS PROPRES
│   ├── Compte courant d'associé         → 512 / 455
│   └── Obligations convertibles         → 512 / 163
│
├── 3. FINANCEMENT PAR DETTES FINANCIÈRES
│   ├── Emprunt bancaire classique       → 512 / 164
│   ├── Emprunt obligataire              → 512 / 163
│   ├── Crédit-bail (leasing)            → 6122 / 512 (hors bilan)
│   └── Affacturage                      → 512 / 411 via 4671
│
└── 4. OPÉRATIONS SUR RÉSULTAT
    ├── Distribution dividendes          → 120 / 457
    ├── Mise en réserve                  → 120 / 106x
    └── Report à nouveau                 → 120 / 110
```

### Synchronisation des comptes de financement

| Compte | Intitulé | Nature | Sens normal |
|---|---|---|---|
| 101 | Capital social | Passif | Créditeur |
| 104x | Primes liées au capital | Passif | Créditeur |
| 106x | Réserves | Passif | Créditeur |
| 110 | Report à nouveau | Passif/Actif | Variable |
| 120 | Résultat de l'exercice (bénéfice) | Passif | Créditeur |
| 129 | Résultat de l'exercice (perte) | Actif | Débiteur |
| 131 | Subventions d'investissement | Passif | Créditeur |
| 163 | Autres emprunts obligataires | Passif | Créditeur |
| 164 | Emprunts auprès des établissements | Passif | Créditeur |
| 455 | Associés — comptes courants | Passif | Créditeur |
| 456 | Associés — opérations sur capital | Variable | Variable |
| 457 | Associés — dividendes à payer | Passif | Créditeur |
| 1688 | Intérêts courus sur emprunts | Passif | Créditeur |

---

## Sommaire des scénarios

**Constitution et augmentation de capital**
1. [Constitution de la SARL — apports en numéraire](#1-constitution-de-la-sarl--apports-en-numéraire)
2. [Libération partielle du capital](#2-libération-partielle-du-capital)
3. [Apport en nature](#3-apport-en-nature)
4. [Augmentation de capital avec prime d'émission](#4-augmentation-de-capital-avec-prime-démission)
5. [Incorporation de réserves au capital](#5-incorporation-de-réserves-au-capital)
6. [Réduction de capital (remboursement aux associés)](#6-réduction-de-capital--remboursement-aux-associés)

**Affectation du résultat**
7. [Affectation du bénéfice — mise en réserve et dividendes](#7-affectation-du-bénéfice--mise-en-réserve-et-dividendes)
8. [Paiement des dividendes](#8-paiement-des-dividendes)
9. [Affectation d'une perte](#9-affectation-dune-perte)
10. [Report à nouveau](#10-report-à-nouveau)

**Emprunts et dettes financières**
11. [Emprunt bancaire — réception et tableau d'amortissement](#11-emprunt-bancaire--réception-et-tableau-damortissement)
12. [Remboursement mensuel d'emprunt](#12-remboursement-mensuel-demprunt)
13. [Intérêts courus non échus (fin d'exercice)](#13-intérêts-courus-non-échus--fin-dexercice)
14. [Compte courant d'associé — apport](#14-compte-courant-dassocié--apport)
15. [Compte courant d'associé — remboursement et intérêts](#15-compte-courant-dassocié--remboursement-et-intérêts)
16. [Emprunt obligataire](#16-emprunt-obligataire)

**Subventions et autres financements**
17. [Subvention d'investissement — réception et reprise](#17-subvention-dinvestissement--réception-et-reprise)
18. [Subvention d'exploitation](#18-subvention-dexploitation)
19. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
20. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Constitution de la SARL — Apports en numéraire

### Contexte
Constitution d'une SARL avec un capital de **20 000 €**, souscrit par 2 associés à parts égales (**10 000 € chacun**). Les fonds sont versés sur le compte bloqué chez le notaire, puis débloqués à l'immatriculation.

### Étape 1 — Souscription du capital (promesse d'apport)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4561 | Associé A — capital souscrit non appelé | 10 000,00 | |
| 01/03/2026 | 4561 | Associé B — capital souscrit non appelé | 10 000,00 | |
| 01/03/2026 | 1011 | Capital souscrit non appelé | | 20 000,00 |

> Le compte **1011** représente la promesse formelle d'apport avant versement. Les associés ont signé les statuts mais n'ont pas encore versé les fonds.

### Étape 2 — Appel et versement du capital

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4562 | Associés — capital appelé non versé | 20 000,00 | |
| 01/03/2026 | 1011 | Capital souscrit non appelé | | 20 000,00 |
| 01/03/2026 | 1012 | Capital souscrit appelé non versé | 20 000,00 | |
| 01/03/2026 | 4562 | Associés — capital appelé non versé | | 20 000,00 |

### Étape 3 — Versement effectif des fonds (compte bloqué ou banque)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque (fonds débloqués) | 20 000,00 | |
| 01/03/2026 | 1013 | Capital souscrit appelé versé non amorti | | 20 000,00 |

> **Simplification pratique** pour une petite structure où tout se passe le même jour :

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 20 000,00 | |
| 01/03/2026 | 101 | Capital social | | 20 000,00 |

---

## 2. Libération partielle du capital

### Contexte
Capital souscrit **50 000 €**, dont **20 000 €** libérés immédiatement (minimum légal 20 % en SARL). Le solde de **30 000 €** sera appelé ultérieurement.

### Souscription totale et libération partielle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 456 | Associés — opérations sur capital | 50 000,00 | |
| 01/03/2026 | 1011 | Capital souscrit non appelé | | 30 000,00 |
| 01/03/2026 | 1013 | Capital souscrit appelé versé | | 20 000,00 |
| 01/03/2026 | 512 | Banque (20 000 € versés) | 20 000,00 | |
| 01/03/2026 | 456 | Associés — opérations sur capital | | 20 000,00 |

### Appel du solde (2 ans plus tard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2028 | 456 | Associés — capital appelé | 30 000,00 | |
| 01/03/2028 | 1011 | Capital souscrit non appelé | | 30 000,00 |
| 01/03/2028 | 512 | Banque | 30 000,00 | |
| 01/03/2028 | 456 | Associés | | 30 000,00 |
| 01/03/2028 | 1013 | Capital souscrit appelé versé | | 30 000,00 |

> Le capital total (1011 + 1013) doit toujours être égal au capital statutaire inscrit dans les statuts.

---

## 3. Apport en nature

### Contexte
Un associé apporte un **véhicule évalué à 15 000 €** (apport en nature) en échange de parts sociales, lors de la constitution de la société.

### Écriture d'apport en nature

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2182 | Matériel de transport (véhicule) | 15 000,00 | |
| 01/03/2026 | 101 | Capital social | | 15 000,00 |

> L'apport en nature entre directement dans l'immobilisation correspondante. Il doit être **évalué par un commissaire aux apports** pour les SA et SARL au-delà de certains seuils. La valeur retenue est celle figurant dans les statuts.

---

## 4. Augmentation de capital avec prime d'émission

### Contexte
La société procède à une **augmentation de capital** : émission de **1 000 nouvelles parts** à **50 € chacune** alors que la valeur nominale est de **10 €/part**.

| Élément | Calcul | Montant |
|---|---|---|
| Capital (valeur nominale) | 1 000 × 10 € | 10 000,00 € |
| Prime d'émission | 1 000 × (50 - 10) € | 40 000,00 € |
| **Total versé par les nouveaux associés** | 1 000 × 50 € | **50 000,00 €** |

### Écriture d'augmentation de capital

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/06/2026 | 456 | Associés — opérations sur capital | 50 000,00 | |
| 01/06/2026 | 1013 | Capital souscrit appelé versé | | 10 000,00 |
| 01/06/2026 | 1041 | Prime d'émission | | 40 000,00 |
| 01/06/2026 | 512 | Banque | 50 000,00 | |
| 01/06/2026 | 456 | Associés — opérations sur capital | | 50 000,00 |

> La **prime d'émission** (1041) représente l'écart entre le prix d'émission et la valeur nominale. Elle protège les anciens associés de la dilution. Elle fait partie des capitaux propres et peut être distribuée, incorporée au capital ou utilisée pour absorber des pertes.

---

## 5. Incorporation de réserves au capital

### Contexte
L'AG décide d'incorporer **30 000 €** de réserves facultatives au capital social.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/06/2026 | 1068 | Réserves facultatives | 30 000,00 | |
| 30/06/2026 | 1013 | Capital souscrit appelé versé | | 30 000,00 |

> L'incorporation est une **opération purement comptable** : aucun flux de trésorerie. Les réserves diminuent, le capital augmente. Les associés reçoivent des actions gratuites à hauteur de l'incorporation.

---

## 6. Réduction de capital — Remboursement aux associés

### Contexte
L'AG décide de réduire le capital de **20 000 €** en remboursant les associés par virement.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/07/2026 | 101 | Capital social | 20 000,00 | |
| 01/07/2026 | 456 | Associés — opérations sur capital | | 20 000,00 |
| 01/07/2026 | 456 | Associés — opérations sur capital | 20 000,00 | |
| 01/07/2026 | 512 | Banque | | 20 000,00 |

> La réduction de capital nécessite l'**accord unanime des associés** (ou majorité qualifiée selon forme juridique). Elle est soumise à un délai d'opposition des créanciers de 30 jours. Elle peut aussi se faire par annulation de titres (rachat d'actions propres) sans remboursement.

---

## 7. Affectation du bénéfice — Mise en réserve et dividendes

### Contexte
L'AG approuve les comptes N et décide l'affectation du **bénéfice de 100 000 €** :

| Affectation | Montant |
|---|---|
| Réserve légale (5 % du bénéfice, plafond 10 % du capital) | 5 000,00 € |
| Réserve statutaire | 10 000,00 € |
| Réserve facultative | 20 000,00 € |
| Distribution de dividendes | 60 000,00 € |
| Report à nouveau | 5 000,00 € |
| **Total** | **100 000,00 €** |

### Écriture d'affectation du résultat

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/06/2026 | 120 | Résultat de l'exercice | 100 000,00 | |
| 30/06/2026 | 1061 | Réserve légale | | 5 000,00 |
| 30/06/2026 | 1063 | Réserve statutaire | | 10 000,00 |
| 30/06/2026 | 1068 | Réserves facultatives | | 20 000,00 |
| 30/06/2026 | 457 | Associés — dividendes à payer | | 60 000,00 |
| 30/06/2026 | 110 | Report à nouveau | | 5 000,00 |

> Le compte **120 est soldé** : le résultat de N disparaît du bilan et est ventilé entre réserves, dividendes et report à nouveau. Cette écriture est passée lors de l'AG d'approbation des comptes (au plus tard 6 mois après la clôture).

---

## 8. Paiement des dividendes

### Contexte
Paiement des **60 000 €** de dividendes aux associés, après prélèvement du **prélèvement forfaitaire unique (PFU) de 30 %** (12,8 % IR + 17,2 % PS).

| Calcul | Montant |
|---|---|
| Dividendes bruts | 60 000,00 € |
| PFU 30 % (retenue à la source) | -18 000,00 € |
| **Net versé aux associés** | **42 000,00 €** |

### Écriture de paiement avec retenue à la source

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/07/2026 | 457 | Associés — dividendes à payer | 60 000,00 | |
| 15/07/2026 | 512 | Banque (net versé aux associés) | | 42 000,00 |
| 15/07/2026 | 4427 | PFU — retenue à la source | | 18 000,00 |

### Reversement du PFU à l'État (mois suivant)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/08/2026 | 4427 | PFU — retenue à la source | 18 000,00 | |
| 15/08/2026 | 512 | Banque | | 18 000,00 |

> La société est **collecteur** du PFU : elle le prélève sur les dividendes bruts, le conserve temporairement en **4427**, puis le reverse à l'État. Le compte **457 est soldé** après paiement du net aux associés.

---

## 9. Affectation d'une perte

### Contexte
L'exercice N dégage une **perte de 25 000 €** (compte 129). L'AG décide de l'imputer sur le report à nouveau créditeur existant de **10 000 €**, puis sur les réserves facultatives pour le solde.

| Affectation | Montant |
|---|---|
| Imputation sur report à nouveau | 10 000,00 € |
| Imputation sur réserves facultatives | 15 000,00 € |
| **Total perte absorbée** | **25 000,00 €** |

### Écriture d'affectation de la perte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/06/2026 | 110 | Report à nouveau | 10 000,00 | |
| 30/06/2026 | 1068 | Réserves facultatives | 15 000,00 | |
| 30/06/2026 | 129 | Résultat de l'exercice (perte) | | 25 000,00 |

> Si les réserves et le report à nouveau sont insuffisants, la perte reste en **report à nouveau débiteur** (compte 119) — c'est un signal d'alerte grave. Si les capitaux propres tombent en dessous de la moitié du capital social, des **procédures légales** s'imposent (convocation AG extraordinaire dans les 4 mois).

---

## 10. Report à nouveau

### Contexte
L'AG décide de reporter **l'intégralité du bénéfice de 15 000 €** en report à nouveau (aucune distribution, aucune réserve).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/06/2026 | 120 | Résultat de l'exercice | 15 000,00 | |
| 30/06/2026 | 110 | Report à nouveau | | 15 000,00 |

> Le report à nouveau créditeur (**110**) s'accumule d'année en année s'il n'est pas distribué ou incorporé. Il fait partie des capitaux propres et peut être distribué lors d'un exercice ultérieur ou incorporé au capital.

---

## 11. Emprunt bancaire — Réception et tableau d'amortissement

### Contexte
Emprunt de **60 000 €** sur **3 ans** au taux de **4 %** annuel. Remboursement par échéances mensuelles constantes.

| | Montant |
|---|---|
| Capital emprunté | 60 000,00 € |
| Durée | 36 mois |
| Taux mensuel | 4 % / 12 = 0,333 % |
| Mensualité constante (calculée) | 1 772,84 € |

### Extrait du tableau d'amortissement (3 premières échéances)

| Mois | Capital restant dû | Intérêts | Capital remboursé | Mensualité |
|---|---|---|---|---|
| 1 | 60 000,00 € | 200,00 € | 1 572,84 € | 1 772,84 € |
| 2 | 58 427,16 € | 194,76 € | 1 578,08 € | 1 772,84 € |
| 3 | 56 849,08 € | 189,50 € | 1 583,34 € | 1 772,84 € |

### Écriture à la réception de l'emprunt

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 60 000,00 | |
| 01/03/2026 | 164 | Emprunts auprès des établissements | | 60 000,00 |

> Le **164** est crédité du capital total emprunté. À chaque remboursement, il est débité de la fraction capital de la mensualité. La dette diminue progressivement jusqu'à zéro.

---

## 12. Remboursement mensuel d'emprunt

### Contexte
Première mensualité de **1 772,84 €** : **200 € d'intérêts** + **1 572,84 € de capital**.

### Écriture mensuelle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6611 | Intérêts des emprunts | 200,00 | |
| 31/03/2026 | 164 | Emprunts — capital remboursé | 1 572,84 | |
| 31/03/2026 | 512 | Banque | | 1 772,84 |

> **Décomposition obligatoire :** La mensualité doit toujours être **ventilée** entre la part en capital (qui réduit la dette 164) et les intérêts (charge financière 6611). Ne jamais débiter le 164 de la mensualité totale.

### Vérification : solde du compte 164 après remboursement 1

| Mouvement | Débit | Crédit |
|---|---|---|
| Réception emprunt | | 60 000,00 € |
| Remboursement mois 1 | 1 572,84 € | |
| **Solde créditeur** | | **58 427,16 €** |

---

## 13. Intérêts courus non échus — Fin d'exercice

### Contexte
Au 31/12, la prochaine mensualité tombe le **15/01/N+1**. Les intérêts courus depuis le dernier remboursement (15 jours) s'élèvent à **100 €**.

### Régularisation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6611 | Intérêts des emprunts (courus) | 100,00 | |
| 31/12/N | 1688 | Intérêts courus sur emprunts | | 100,00 |

> Le compte **1688** est rattaché au 164. Il matérialise la dette d'intérêts acquise mais non encore exigible. Principe d'indépendance des exercices : la charge appartient à N.

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 1688 | Intérêts courus sur emprunts | 100,00 | |
| 01/01/N+1 | 6611 | Intérêts des emprunts | | 100,00 |

---

## 14. Compte courant d'associé — Apport

### Contexte
Un associé prête **50 000 €** à sa société via un **compte courant d'associé**. C'est un prêt (non une augmentation de capital) : l'associé reste créancier de la société.

### Versement du CCA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 50 000,00 | |
| 01/03/2026 | 4551 | Associé A — compte courant | | 50 000,00 |

> Le compte **455** (ou 4551 par associé) est un **passif** : la société doit cet argent à l'associé. Il est flexible, sans tableau d'amortissement rigide, et peut être remboursé à tout moment (sauf blocage conventionnel).

### Versement en plusieurs fois

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 512 | Banque | 20 000,00 | |
| 15/03/2026 | 4551 | Associé A — compte courant | | 20 000,00 |
| 30/03/2026 | 512 | Banque | 30 000,00 | |
| 30/03/2026 | 4551 | Associé A — compte courant | | 30 000,00 |

---

## 15. Compte courant d'associé — Remboursement et intérêts

### Contexte
La société rémunère le CCA à **2,5 %/an** (taux maximum déductible fiscalement en 2026). Intérêts annuels sur **50 000 €** = **1 250 €**. Remboursement partiel de **20 000 €**.

### Constatation des intérêts annuels

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6615 | Intérêts des comptes courants d'associés | 1 250,00 | |
| 31/12/2026 | 4558 | Intérêts courus — comptes courants | | 1 250,00 |

### Paiement des intérêts (avec retenue à la source 30 % PFU)

| Calcul | Montant |
|---|---|
| Intérêts bruts | 1 250,00 € |
| PFU 30 % | -375,00 € |
| Net versé à l'associé | 875,00 € |

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 4558 | Intérêts courus | 1 250,00 | |
| 31/12/2026 | 512 | Banque (net versé) | | 875,00 |
| 31/12/2026 | 4427 | PFU — retenue à la source | | 375,00 |

### Remboursement partiel du capital CCA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/2026 | 4551 | Associé A — compte courant | 20 000,00 | |
| 15/06/2026 | 512 | Banque | | 20 000,00 |

> Les intérêts de CCA sont déductibles fiscalement dans la limite du **taux moyen des prêts à taux variable aux entreprises** (publié trimestriellement par la Banque de France). L'excédent constitue une **réintégration extra-comptable**.

---

## 16. Emprunt obligataire

### Contexte
La société émet **100 obligations** de **500 €** chacune, à **3 %/an**, remboursables in fine dans **5 ans**. Produit de l'émission : **50 000 €**.

### Émission des obligations

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2026 | 512 | Banque | 50 000,00 | |
| 01/01/2026 | 163 | Emprunts obligataires | | 50 000,00 |

### Paiement des intérêts annuels (coupon 3 % × 50 000 = 1 500 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6611 | Intérêts des emprunts obligataires | 1 500,00 | |
| 31/12/2026 | 512 | Banque | | 1 500,00 |

### Remboursement in fine (5 ans plus tard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2030 | 163 | Emprunts obligataires | 50 000,00 | |
| 31/12/2030 | 512 | Banque | | 50 000,00 |

> L'emprunt obligataire utilise le compte **163** (distinct du 164 bancaire). Il suit la même logique mais avec un remboursement in fine (tout le capital à l'échéance) au lieu d'un amortissement progressif.

---

## 17. Subvention d'investissement — Réception et reprise

### Contexte
L'entreprise reçoit une **subvention d'investissement de 30 000 €** de la région pour financer une machine de **100 000 €** amortie en **5 ans**. La subvention est reprise au même rythme que l'amortissement.

### Réception de la subvention

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 30 000,00 | |
| 01/03/2026 | 131 | Subventions d'investissement | | 30 000,00 |

> Le compte **131** est un **passif** spécial (quasi-fonds propres). La subvention n'est pas un produit immédiat : elle est étalée sur la durée de vie du bien financé.

### Reprise annuelle de la subvention (1/5e par an = 6 000 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 131 | Subventions d'investissement | 6 000,00 | |
| 31/12/2026 | 777 | Quote-part de subvention virée au résultat | | 6 000,00 |

> La reprise annuelle (777) est un **produit exceptionnel** qui compense partiellement la charge d'amortissement (6811). L'effet net sur le résultat est : amortissement 20 000 € − reprise 6 000 € = charge nette **14 000 €/an**.

---

## 18. Subvention d'exploitation

### Contexte
L'entreprise reçoit une **subvention d'exploitation de 15 000 €** (aide à l'emploi, subvention de fonctionnement) versée par l'État.

### Réception de la subvention

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/2026 | 512 | Banque | 15 000,00 | |
| 15/06/2026 | 7411 | Subventions d'exploitation | | 15 000,00 |

> La subvention d'exploitation est un **produit d'exploitation immédiat** (classe 7), contrairement à la subvention d'investissement qui s'étale. Elle améliore directement le résultat d'exploitation de l'exercice.

---

## Partie finale — Réconciliation du schéma simplifié

### Ce que dit le schéma simplifié

```
456 / 101         →  Apport en capital
512 / 164         →  Emprunt bancaire
164 + 661 / 512   →  Remboursement emprunt
120 / 457         →  Distribution dividendes
```

### Ce qu'il regroupe et ce qu'il oublie

| Écriture simplifiée | Ce qu'elle regroupe | Ce qu'elle oublie |
|---|---|---|
| **456 / 101** | Apport simple à la constitution | Libération partielle (1011/1013), apport en nature (2xxx/101), prime d'émission (1041), incorporation réserves (1068/101) |
| **512 / 164** | Emprunt bancaire reçu | CCA (455), emprunt obligataire (163), intérêts courus (1688) |
| **164 + 661 / 512** | Mensualité ventilée | Intérêts courus fin exercice (1688/6611), remboursement in fine (163) |
| **120 / 457** | Distribution simple | Réserve légale obligatoire (1061), réserves facultatives (1068), RAN (110), PFU sur dividendes (4427), affectation d'une perte (129/110/1068) |
| *(oubliées)* | — | **Subventions (131/777, 7411), réduction de capital (101/456), CCA intérêts (6615/4558), augmentation capital prime (1041), report à nouveau (110), obligations (163)** |

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 101 | Capital social | Passif |
| 1011 | Capital souscrit non appelé | Passif |
| 1012 | Capital souscrit appelé non versé | Passif |
| 1013 | Capital souscrit appelé versé non amorti | Passif |
| 1041 | Prime d'émission | Passif |
| 1061 | Réserve légale | Passif |
| 1063 | Réserve statutaire | Passif |
| 1068 | Réserves facultatives | Passif |
| 110 | Report à nouveau (créditeur) | Passif |
| 119 | Report à nouveau (débiteur) | Actif |
| 120 | Résultat de l'exercice (bénéfice) | Passif |
| 129 | Résultat de l'exercice (perte) | Actif |
| 131 | Subventions d'investissement | Passif |
| 163 | Emprunts obligataires | Passif |
| 164 | Emprunts bancaires | Passif |
| 1688 | Intérêts courus sur emprunts | Passif |
| 4427 | PFU — retenue à la source | Passif |
| 455 | Associés — comptes courants | Passif |
| 4558 | Intérêts courus — CCA | Passif |
| 456 | Associés — opérations sur capital | Variable |
| 457 | Associés — dividendes à payer | Passif |
| 512 | Banque | Actif |
| 6611 | Intérêts des emprunts | Charge |
| 6615 | Intérêts des comptes courants | Charge |
| 7411 | Subventions d'exploitation | Produit |
| 777 | Quote-part subvention investissement | Produit |

---

## Points clés à retenir

- **101 = capital statutaire :** Il doit toujours correspondre à la valeur inscrite dans les statuts. Il ne bouge que lors d'augmentation, réduction ou incorporation.
- **Prime d'émission (1041) :** Excédent entre prix d'émission et valeur nominale. Protège les anciens associés. Fait partie des capitaux propres, distribuable sous conditions.
- **120 / 129 :** Le compte 120 (bénéfice) est un **passif** (on doit ce résultat aux associés). Le 129 (perte) est un **actif** (à absorber). Ces comptes sont soldés à chaque AG d'affectation.
- **Réserve légale obligatoire :** 5 % du bénéfice net jusqu'à ce que la réserve atteigne 10 % du capital. Non distribuable tant que ce seuil n'est pas atteint.
- **457 soldé après paiement dividendes :** Entre l'AG (constatation) et le paiement effectif, les dividendes sont une dette envers les associés. Le PFU (30 %) est prélevé à la source par la société.
- **164 ventilé à chaque remboursement :** Ne jamais créditer la mensualité totale sur un seul compte. Toujours séparer capital (164) et intérêts (6611).
- **455 (CCA) ≠ 101 (capital) :** Le CCA est une dette remboursable. Le capital est permanent. Confondre les deux est une erreur grave avec des conséquences juridiques et fiscales.
- **Intérêts CCA plafonnés :** Seuls les intérêts dans la limite du taux Banque de France sont déductibles. L'excédent = réintégration fiscale.
- **131 (subvention immo) :** Passif à reprendre sur la durée d'amortissement du bien. La reprise annuelle (777) compense partiellement la dotation aux amortissements.
- **Capitaux propres < ½ capital social :** Obligation légale de convoquer une AG extraordinaire dans les 4 mois et de régulariser dans les 2 ans (procédure de reconstitution des capitaux propres).
