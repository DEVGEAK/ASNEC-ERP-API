# Écritures Comptables — Écritures de Fin d'Exercice (Inventaire)
### Du schéma simplifié à la réalité complète

---

## Pourquoi ce document ?

Le schéma classique enseigné est le suivant :

```
486/487  →  Charges/Produits constatés d'avance      (régularisation)
408/418  →  Factures non parvenues / à établir        (régularisation)
68xx / 15xx-29xx-39xx  →  Provisions                 (prudence)
6037 / 7137  →  Variation de stocks                  (rattachement)
```

Ce schéma est **juste dans son principe** mais **incomplet en pratique**. Les écritures de fin d'exercice constituent l'ensemble des **travaux d'inventaire** obligatoires avant clôture des comptes. Leur but est d'appliquer trois principes fondamentaux du PCG :

- **Principe d'indépendance des exercices** → rattacher chaque charge et produit à l'exercice qui le concerne.
- **Principe de prudence** → anticiper les pertes probables sans attendre leur réalisation.
- **Principe d'image fidèle** → présenter les comptes annuels qui reflètent la réalité économique de l'entreprise.

---

## Partie 1 — Vue d'ensemble des travaux d'inventaire

### Les quatre grandes familles d'écritures de fin d'exercice

```
FIN D'EXERCICE (31/12)
│
├── 1. RÉGULARISATION DES CHARGES ET PRODUITS
│   ├── Charges constatées d'avance (CCA)      → 486
│   ├── Produits constatés d'avance (PCA)      → 487
│   ├── Charges à payer (CAP)                  → 408 / 431 / 437…
│   └── Produits à recevoir (PAR / FAE)        → 418 / 411
│
├── 2. PROVISIONS
│   ├── Provisions pour risques et charges     → 15xx
│   ├── Dépréciations d'actif circulant        → 39xx / 49xx
│   └── Dépréciations d'immobilisations        → 28xx / 29xx
│
├── 3. VARIATION DE STOCKS
│   ├── Stocks de marchandises                 → 37 / 6037
│   ├── Stocks de matières premières           → 31 / 6031
│   └── Stocks de produits finis               → 35 / 7135
│
└── 4. AUTRES TRAVAUX D'INVENTAIRE
    ├── Amortissements                         → 6811 / 28xx
    ├── Réévaluation des créances en devises   → 476 / 477
    └── Impôt sur les sociétés (IS)            → 695 / 444
```

### Synchronisation avec les comptes annuels

| Écriture | Impact bilan | Impact résultat |
|---|---|---|
| CCA (486) | Actif ↑ (créance sur exercice futur) | Charge de N réduite |
| PCA (487) | Passif ↑ (dette envers exercice futur) | Produit de N réduit |
| FNP (408) | Passif ↑ (dette fournisseur estimée) | Charge de N augmentée |
| FAE (418) | Actif ↑ (créance client estimée) | Produit de N augmenté |
| Provision risques (15xx) | Passif ↑ | Charge de N augmentée |
| Dépréciation actif (39xx/49xx) | Actif réduit | Charge de N augmentée |
| Variation stocks (37/6037) | Actif ↑ ou ↓ | Charge ajustée |
| Amortissements (28xx) | Actif réduit | Charge de N augmentée |

---

## Partie 2 — Régularisation des charges et produits

### Logique des quatre comptes de régularisation

```
                    CHARGES                         PRODUITS
                    ───────                         ────────
Déjà payé/        Charge constatée d'avance   Produit constaté d'avance
reçu mais         (CCA — compte 486)          (PCA — compte 487)
exercice futur    "J'ai payé pour l'an        "J'ai facturé pour l'an
                   prochain → je reprends"     prochain → je neutralise"

Pas encore        Charge à payer              Produit à recevoir
payé/reçu mais    (CAP — 408/431/437…)        (FAE — 418)
exercice actuel   "Je n'ai pas la facture     "Je n'ai pas facturé
                   mais la charge est de N"   mais le produit est de N"
```

---

## Sommaire des scénarios

**Régularisation**
1. [Charge constatée d'avance (CCA) — assurance](#1-charge-constatée-davance-cca--assurance)
2. [Charge constatée d'avance (CCA) — loyer](#2-charge-constatée-davance-cca--loyer)
3. [Produit constaté d'avance (PCA) — abonnement](#3-produit-constaté-davance-pca--abonnement)
4. [Facture non parvenue (FNP / CAP)](#4-facture-non-parvenue-fnp--charge-à-payer)
5. [Facture à établir (FAE / PAR)](#5-facture-à-établir-fae--produit-à-recevoir)
6. [Intérêts courus non échus — emprunt](#6-intérêts-courus-non-échus--emprunt)
7. [Salaires à payer (SAP)](#7-salaires-à-payer-sap)
8. [Charges sociales à payer (CAS)](#8-charges-sociales-à-payer-cas)

**Provisions**
9. [Provision pour risque — litige client](#9-provision-pour-risque--litige-client)
10. [Provision pour charge — gros entretien](#10-provision-pour-charge--gros-entretien)
11. [Dépréciation des stocks](#11-dépréciation-des-stocks)
12. [Dépréciation des créances clients](#12-dépréciation-des-créances-clients)
13. [Reprise de provision — risque éteint](#13-reprise-de-provision--risque-éteint)
14. [Reprise de dépréciation — créance recouvrée](#14-reprise-de-dépréciation--créance-recouvrée)

**Variation de stocks**
15. [Variation de stock — marchandises](#15-variation-de-stock--marchandises)
16. [Variation de stock — matières premières](#16-variation-de-stock--matières-premières)
17. [Variation de stock — produits finis](#17-variation-de-stock--produits-finis)

**Autres travaux d'inventaire**
18. [Réévaluation de créances en devises](#18-réévaluation-de-créances-en-devises)
19. [Impôt sur les sociétés (IS)](#19-impôt-sur-les-sociétés-is)
20. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
21. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Charge constatée d'avance (CCA) — Assurance

### Contexte
Prime d'assurance annuelle de **2 400 € HT** payée le **01/10/N**, couvrant la période 01/10/N → 30/09/N+1. Au 31/12/N, 9 mois concernent N+1.

| Période | Mois | Montant |
|---|---|---|
| Oct–Déc N (exercice N) | 3 mois | 600,00 € |
| Jan–Sep N+1 (exercice N+1) | 9 mois | 1 800,00 € |

### Écriture initiale — paiement le 01/10/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/10/N | 6161 | Primes d'assurance | 2 400,00 | |
| 01/10/N | 512 | Banque | | 2 400,00 |

### Régularisation au 31/12/N — constatation de la CCA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 486 | Charges constatées d'avance | 1 800,00 | |
| 31/12/N | 6161 | Primes d'assurance | | 1 800,00 |

> Le compte **486** est un **actif** du bilan : l'entreprise a une créance sur l'exercice futur (elle a payé pour une couverture qu'elle n'a pas encore consommée). La charge de N est ramenée à 600 € (3 mois réels).

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 6161 | Primes d'assurance | 1 800,00 | |
| 01/01/N+1 | 486 | Charges constatées d'avance | | 1 800,00 |

---

## 2. Charge constatée d'avance (CCA) — Loyer

### Contexte
Loyer trimestriel de **3 000 € HT** payé d'avance le **01/12/N** pour la période 01/12/N → 28/02/N+1. Au 31/12/N, 2 mois concernent N+1.

| Période | Mois | Montant |
|---|---|---|
| Décembre N | 1 mois | 1 000,00 € |
| Jan–Fév N+1 | 2 mois | 2 000,00 € |

### Régularisation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 486 | Charges constatées d'avance | 2 000,00 | |
| 31/12/N | 6132 | Locations immobilières | | 2 000,00 |

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 6132 | Locations immobilières | 2 000,00 | |
| 01/01/N+1 | 486 | Charges constatées d'avance | | 2 000,00 |

---

## 3. Produit constaté d'avance (PCA) — Abonnement

### Contexte
Abonnement annuel facturé **1 200 € HT** le **01/10/N**, couvrant 01/10/N → 30/09/N+1. Au 31/12/N, 9 mois concernent N+1.

| Période | Mois | Montant |
|---|---|---|
| Oct–Déc N | 3 mois | 300,00 € |
| Jan–Sep N+1 | 9 mois | 900,00 € |

### Écriture initiale — facturation le 01/10/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/10/N | 411 | Clients | 1 440,00 | |
| 01/10/N | 706 | Prestations de services | | 1 200,00 |
| 01/10/N | 44571 | TVA collectée | | 240,00 |

### Régularisation au 31/12/N — constatation du PCA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 706 | Prestations de services | 900,00 | |
| 31/12/N | 487 | Produits constatés d'avance | | 900,00 |

> Le compte **487** est un **passif** : l'entreprise a encaissé (ou facturé) un produit qu'elle n'a pas encore fourni. C'est une dette de service envers le client. Le produit de N est réduit à 300 €.

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 487 | Produits constatés d'avance | 900,00 | |
| 01/01/N+1 | 706 | Prestations de services | | 900,00 |

---

## 4. Facture non parvenue (FNP) — Charge à payer

### Contexte
Au 31/12/N, une livraison de marchandises de **2 000 € HT** (TVA 20 %) a été reçue mais la facture du fournisseur n'est pas encore arrivée.

### Régularisation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 607 | Achats de marchandises | 2 000,00 | |
| 31/12/N | 44586 | TVA à régulariser (FNP) | 400,00 | |
| 31/12/N | 408 | Fournisseurs — FNP | | 2 400,00 |

> Le compte **408** est un **passif** estimé : on connaît la livraison mais pas encore la facture exacte. La TVA passe en **44586** (compte transitoire) car elle n'est déductible qu'à réception de la facture.

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 408 | Fournisseurs — FNP | 2 400,00 | |
| 01/01/N+1 | 607 | Achats de marchandises | | 2 000,00 |
| 01/01/N+1 | 44586 | TVA à régulariser | | 400,00 |

### Réception de la vraie facture en N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/01/N+1 | 607 | Achats de marchandises | 2 000,00 | |
| 15/01/N+1 | 44566 | TVA déductible | 400,00 | |
| 15/01/N+1 | 401 | Fournisseurs | | 2 400,00 |

---

## 5. Facture à établir (FAE) — Produit à recevoir

### Contexte
Au 31/12/N, une prestation de **4 000 € HT** (TVA 20 %) a été réalisée mais la facture n'a pas encore été émise.

### Régularisation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 418 | Clients — FAE | 4 800,00 | |
| 31/12/N | 706 | Prestations de services | | 4 000,00 |
| 31/12/N | 44571 | TVA collectée | | 800,00 |

> Le compte **418** est un **actif** estimé : la prestation est rendue, le droit au produit est acquis, même sans facture. La TVA est exigible car le service est accompli.

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 706 | Prestations de services | 4 000,00 | |
| 01/01/N+1 | 44571 | TVA collectée | 800,00 | |
| 01/01/N+1 | 418 | Clients — FAE | | 4 800,00 |

### Émission de la vraie facture en N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/01/N+1 | 411 | Clients | 4 800,00 | |
| 10/01/N+1 | 706 | Prestations de services | | 4 000,00 |
| 10/01/N+1 | 44571 | TVA collectée | | 800,00 |

---

## 6. Intérêts courus non échus — Emprunt

### Contexte
Emprunt bancaire de **100 000 €** à 3 %. Intérêts annuels : **3 000 €**, payés le **30/06** de chaque année. Au 31/12/N, 6 mois d'intérêts sont courus mais pas encore payés.

| Calcul | Montant |
|---|---|
| Intérêts annuels | 3 000,00 € |
| Intérêts courus (6 mois) | 1 500,00 € |

### Régularisation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6611 | Intérêts des emprunts | 1 500,00 | |
| 31/12/N | 1688 | Intérêts courus sur emprunts | | 1 500,00 |

> Le compte **1688** est rattaché au compte d'emprunt (164). Il matérialise la dette d'intérêts acquise mais non encore exigible. La charge est rattachée à N même si le décaissement aura lieu en N+1.

### Contre-passation au 01/01/N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/N+1 | 1688 | Intérêts courus | 1 500,00 | |
| 01/01/N+1 | 6611 | Intérêts des emprunts | | 1 500,00 |

---

## 7. Salaires à payer (SAP)

### Contexte
Au 31/12/N, les salaires de décembre (nets = **12 500 €**) ne seront virés que le 28/12 ou le 05/01 selon les entreprises. S'ils ne sont pas encore payés, on constate la dette.

### Régularisation au 31/12/N (si bulletin comptabilisé mais pas encore payé)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 641 | Salaires bruts (déjà enregistrés) | — | — |
| 31/12/N | 421 | Rémunérations dues (solde ouvert) | — | — |

> Si le bulletin de décembre a été comptabilisé normalement, le compte **421** porte déjà le net à payer. Aucune écriture supplémentaire n'est nécessaire : c'est déjà une charge de N. Le 421 sera soldé au paiement en janvier.

### Si le bulletin de décembre n'a pas encore été comptabilisé

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 641 | Salaires bruts | 15 000,00 | |
| 31/12/N | 4282 | Dettes provisoires — personnel | | 12 500,00 |
| 31/12/N | 4312 | Cotisations salariales (estimées) | | 2 500,00 |

---

## 8. Charges sociales à payer (CAS)

### Contexte
Les cotisations sociales de décembre N (URSSAF = **4 500 €**, retraite = **2 200 €**) sont payables le 15/01/N+1.

### Régularisation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6451 | Charges sociales patronales (URSSAF) | 4 500,00 | |
| 31/12/N | 6453 | Charges sociales patronales (retraite) | 2 200,00 | |
| 31/12/N | 4386 | Organismes sociaux — charges à payer | | 6 700,00 |

> Le compte **4386** constate la dette sociale de décembre. Elle est payable en janvier mais concerne N. La contre-passation n'est pas nécessaire si les bulletins sont déjà enregistrés avec les 431x/437x : on vérifie simplement que ces comptes sont ouverts.

### Paiement en janvier N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/01/N+1 | 4386 | Organismes sociaux — charges à payer | 6 700,00 | |
| 15/01/N+1 | 512 | Banque | | 6 700,00 |

---

## 9. Provision pour risque — Litige client

### Contexte
Un client conteste une facture de **15 000 € TTC** et a assigné l'entreprise en justice. L'avocat estime à **60 %** la probabilité de perdre le procès. Une provision de **9 000 €** est constituée.

| Calcul | Montant |
|---|---|
| Enjeu du litige | 15 000,00 € |
| Probabilité de perte | 60 % |
| **Provision constituée** | **9 000,00 €** |

### Constitution de la provision au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6815 | Dotations provisions — risques | 9 000,00 | |
| 31/12/N | 1511 | Provisions pour litiges | | 9 000,00 |

> Le compte **1511** est un **passif** du bilan. La provision respecte le principe de prudence : on anticipe une perte probable sans attendre la condamnation. Elle est **déductible fiscalement** si le risque est précis, probable et clairement identifié.

### Ajustement l'année suivante (risque réévalué à 70 %)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N+1 | 6815 | Dotations provisions — risques | 1 500,00 | |
| 31/12/N+1 | 1511 | Provisions pour litiges | | 1 500,00 |

> Provision portée à **10 500 €** (15 000 × 70 %). On dote la différence.

---

## 10. Provision pour charge — Gros entretien

### Contexte
L'entreprise sait qu'elle devra réaliser un **gros entretien de ses machines** dans 3 ans pour un coût estimé à **30 000 €**. Elle provisionne **10 000 €/an**.

### Constitution annuelle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6815 | Dotations provisions — charges | 10 000,00 | |
| 31/12/N | 1572 | Provisions pour gros entretien | | 10 000,00 |

### Utilisation de la provision lors de l'entretien (3 ans plus tard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/N+3 | 615 | Entretiens et réparations | 30 000,00 | |
| 15/06/N+3 | 44566 | TVA déductible | 6 000,00 | |
| 15/06/N+3 | 401 | Fournisseurs | | 36 000,00 |
| 15/06/N+3 | 1572 | Provisions pour gros entretien | 30 000,00 | |
| 15/06/N+3 | 7815 | Reprises sur provisions | | 30 000,00 |

> La provision est **reprise** lors de la réalisation de la charge. La charge d'entretien et la reprise se compensent sur l'exercice N+3 : l'impact résultat a été étalé sur 3 ans grâce à la provision.

---

## 11. Dépréciation des stocks

### Contexte
Au 31/12/N, un inventaire physique révèle que **500 € de marchandises** sont obsolètes ou endommagées. Leur valeur réalisable nette est estimée à **200 €**.

| Calcul | Montant |
|---|---|
| Valeur comptable (coût d'achat) | 500,00 € |
| Valeur réalisable nette | 200,00 € |
| **Dépréciation à constater** | **300,00 €** |

### Constitution de la dépréciation au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6817 | Dotations dépréciations — stocks | 300,00 | |
| 31/12/N | 3970 | Dépréciation des marchandises | | 300,00 |

> Le compte **3970** est un compte correcteur de l'actif circulant : il réduit la valeur du stock au bilan sans toucher au compte 37. Si l'exercice suivant le stock se revalorise, on reprend la dépréciation.

### Reprise l'année suivante (si les marchandises retrouvent leur valeur)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N+1 | 3970 | Dépréciation des marchandises | 300,00 | |
| 31/12/N+1 | 7817 | Reprises dépréciations — stocks | | 300,00 |

---

## 12. Dépréciation des créances clients

### Contexte
Un client ne répond plus aux relances. Sa créance de **6 000 € TTC** (5 000 € HT) est classée douteuse. L'entreprise déprécie **80 %** du montant HT.

| Calcul | Montant |
|---|---|
| Créance HT | 5 000,00 € |
| Taux de dépréciation | 80 % |
| **Dépréciation constituée** | **4 000,00 €** |

### Transfert en client douteux

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 416 | Clients douteux ou litigieux | 6 000,00 | |
| 31/12/N | 411 | Clients | | 6 000,00 |

### Constitution de la dépréciation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6817 | Dotations dépréciations — créances | 4 000,00 | |
| 31/12/N | 4916 | Dépréciation des comptes clients | | 4 000,00 |

> La dépréciation se calcule **sur le HT uniquement** : la TVA (1 000 €) est récupérable en cas d'irrécouvrabilité avérée. Le compte **4916** réduit la valeur nette de la créance au bilan.

---

## 13. Reprise de provision — Risque éteint

### Contexte
Le litige du scénario 9 est réglé à l'amiable : l'entreprise ne doit rien. La provision de **9 000 €** est devenue sans objet.

### Reprise totale de la provision

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N+1 | 1511 | Provisions pour litiges | 9 000,00 | |
| 31/12/N+1 | 7815 | Reprises sur provisions — risques | | 9 000,00 |

> La reprise **augmente le résultat** de N+1. Elle est également **imposable** (symétrie fiscale avec la dotation déductible). Si le risque se concrétise partiellement, on reprend à hauteur du montant non utilisé et on charge le solde en perte.

---

## 14. Reprise de dépréciation — Créance recouvrée

### Contexte
Le client douteux du scénario 12 règle finalement **4 000 € TTC** (paiement partiel). La dépréciation correspondante est reprise.

### Encaissement partiel

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/N+1 | 512 | Banque | 4 000,00 | |
| 15/06/N+1 | 416 | Clients douteux | | 4 000,00 |

### Reprise de dépréciation proportionnelle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N+1 | 4916 | Dépréciation clients | 4 000,00 | |
| 31/12/N+1 | 7817 | Reprises dépréciations — créances | | 4 000,00 |

---

## 15. Variation de stock — Marchandises

### Contexte
Stock de **marchandises** : stock initial au 01/01/N = **8 000 €**, stock final au 31/12/N = **10 500 €** (après inventaire physique).

| | Montant |
|---|---|
| Stock final (SF) | 10 500,00 € |
| Stock initial (SI) | 8 000,00 € |
| **Variation = SF − SI** | **+ 2 500,00 €** (stock augmente) |

### Logique de la variation de stocks

```
Variation positive (SF > SI) → le stock augmente
  → les achats enregistrés en 607 sont supérieurs aux ventes réelles
  → on CRÉDITE le 6037 (réduit la charge nette d'achat)

Variation négative (SF < SI) → le stock diminue
  → on a vendu plus qu'on n'a acheté (on a puisé dans le stock)
  → on DÉBITE le 6037 (augmente la charge nette d'achat)
```

### Étape 1 — Annulation du stock initial (déstockage SI)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6037 | Variation de stocks — marchandises | 8 000,00 | |
| 31/12/N | 37 | Stock de marchandises | | 8 000,00 |

### Étape 2 — Constatation du stock final (restockage SF)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 37 | Stock de marchandises | 10 500,00 | |
| 31/12/N | 6037 | Variation de stocks — marchandises | | 10 500,00 |

### Résultat net du compte 6037

| Mouvement | Débit | Crédit |
|---|---|---|
| Annulation SI | 8 000,00 | |
| Constatation SF | | 10 500,00 |
| **Solde créditeur** | | **2 500,00 €** |

> Un **solde créditeur du 6037** = variation positive = le stock a augmenté = la charge nette d'achat est réduite (on a acheté mais pas tout vendu).

---

## 16. Variation de stock — Matières premières

### Contexte
Stock de **matières premières** : SI = **5 000 €**, SF = **3 200 €** (stock diminue de 1 800 €).

### Étape 1 — Annulation du stock initial

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6031 | Variation de stocks — MP | 5 000,00 | |
| 31/12/N | 31 | Stock de matières premières | | 5 000,00 |

### Étape 2 — Constatation du stock final

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 31 | Stock de matières premières | 3 200,00 | |
| 31/12/N | 6031 | Variation de stocks — MP | | 3 200,00 |

### Résultat net du compte 6031

| Mouvement | Débit | Crédit |
|---|---|---|
| Annulation SI | 5 000,00 | |
| Constatation SF | | 3 200,00 |
| **Solde débiteur** | **1 800,00 €** | |

> Un **solde débiteur du 6031** = variation négative = le stock a diminué = charge nette augmentée (on a consommé des matières achetées lors d'exercices précédents).

---

## 17. Variation de stock — Produits finis

### Contexte
Stock de **produits finis** : SI = **12 000 €**, SF = **15 000 €** (stock augmente de 3 000 €).

> Pour les produits finis (fabriqués par l'entreprise), on utilise le compte **7135** (variation de stocks de produits finis) et non le 6037. La logique est **inversée** : c'est un produit (classe 7) et non une charge (classe 6).

### Étape 1 — Annulation du stock initial

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 7135 | Variation de stocks — produits finis | 12 000,00 | |
| 31/12/N | 35 | Stock de produits finis | | 12 000,00 |

### Étape 2 — Constatation du stock final

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 35 | Stock de produits finis | 15 000,00 | |
| 31/12/N | 7135 | Variation de stocks — produits finis | | 15 000,00 |

### Résultat net du compte 7135

| Mouvement | Débit | Crédit |
|---|---|---|
| Annulation SI | 12 000,00 | |
| Constatation SF | | 15 000,00 |
| **Solde créditeur** | | **3 000,00 €** |

> Un **solde créditeur du 7135** = stock augmente = la production a dépassé les ventes = produit supplémentaire constaté (on a produit pour stocker). C'est l'**inverse** du 6037 car on raisonne en produit et non en charge.

---

## 18. Réévaluation de créances en devises

### Contexte
Au 31/12/N, une créance client de **5 000 USD** est enregistrée à **0,92 €/USD = 4 600 €**. Au 31/12/N, le taux est de **0,89 €/USD = 4 450 €**. Perte latente de **150 €**.

### Réévaluation au taux de clôture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 477 | Différences de conversion — passif | 150,00 | |
| 31/12/N | 411 | Clients | | 150,00 |

### Provision pour perte de change (obligatoire si perte latente)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 686 | Dotations provisions financières | 150,00 | |
| 31/12/N | 1515 | Provisions pour pertes de change | | 150,00 |

> Les **pertes latentes** de change doivent obligatoirement être provisionnées (principe de prudence). Les **gains latents** sont constatés en compte de régularisation (476) mais ne sont **pas** comptabilisés en résultat (ils ne sont pas encore réalisés).

---

## 19. Impôt sur les sociétés (IS)

### Contexte
Le résultat fiscal de N est de **80 000 €**. L'IS au taux normal de **25 %** = **20 000 €**. Des acomptes de **15 000 €** ont déjà été versés.

| Calcul | Montant |
|---|---|
| Résultat fiscal | 80 000,00 € |
| IS dû (25 %) | 20 000,00 € |
| Acomptes versés | -15 000,00 € |
| **Solde IS à payer** | **5 000,00 €** |

### Constatation de la charge d'IS au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6951 | Impôts sur les bénéfices | 20 000,00 | |
| 31/12/N | 444 | État — IS | | 20 000,00 |

### Imputation des acomptes déjà versés

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 444 | État — IS | 15 000,00 | |
| 31/12/N | 512 | Banque (acomptes déjà débités) | | 15 000,00 |

> Les acomptes versés en cours d'année ont déjà débité le 444. Au 31/12/N, le solde créditeur du 444 = **5 000 €** (solde IS à payer en mai N+1).

### Paiement du solde en mai N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/05/N+1 | 444 | État — IS | 5 000,00 | |
| 15/05/N+1 | 512 | Banque | | 5 000,00 |

---

## Partie finale — Réconciliation : du schéma simplifié à la réalité

### Ce que dit le schéma simplifié

```
486/487      →  Charges/Produits constatés d'avance
408/418      →  FNP / FAE
68xx / 15xx  →  Provisions
6037 / 7137  →  Variation de stocks
```

### Ce qu'il regroupe et ce qu'il oublie

| Écriture simplifiée | Ce qu'elle regroupe | Ce qu'elle oublie |
|---|---|---|
| **486 CCA** | Charge payée couvrant N+1 | Loyer, assurance, abonnement, tous types de charges |
| **487 PCA** | Produit facturé couvrant N+1 | Abonnements, licences, tous types de produits |
| **408 FNP** | Livraison reçue sans facture | TVA en 44586, contre-passation 01/01 |
| **418 FAE** | Service rendu sans facture | TVA en 44571, contre-passation 01/01 |
| **68xx/15xx** | Provision simple | Litiges (1511), entretiens (1572), perte de change (1515), dépréciation stocks (3970), créances (4916) |
| **6037** | Variation de marchands | 6031 (MP), 7135 (produits finis — sens inversé !) |
| *(oubliés)* | — | Intérêts courus (1688), SAP (4282), CAS (4386), réévaluation devises (476/477), IS (695/444) |

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 31 | Stock de matières premières | Actif |
| 35 | Stock de produits finis | Actif |
| 37 | Stock de marchandises | Actif |
| 3970 | Dépréciation des marchandises | Actif (-) |
| 408 | Fournisseurs — FNP | Passif |
| 411 | Clients | Actif |
| 416 | Clients douteux | Actif |
| 418 | Clients — FAE | Actif |
| 444 | État — IS | Passif |
| 4282 | Dettes provisoires — personnel | Passif |
| 4386 | Organismes sociaux — charges à payer | Passif |
| 4916 | Dépréciation des comptes clients | Actif (-) |
| 44586 | TVA à régulariser (FNP) | Actif transitoire |
| 486 | Charges constatées d'avance | Actif |
| 487 | Produits constatés d'avance | Passif |
| 1511 | Provisions pour litiges | Passif |
| 1515 | Provisions pour pertes de change | Passif |
| 1572 | Provisions pour gros entretien | Passif |
| 1688 | Intérêts courus sur emprunts | Passif |
| 476 | Différences de conversion — actif | Actif |
| 477 | Différences de conversion — passif | Passif |
| 6031 | Variation de stocks — MP | Charge |
| 6037 | Variation de stocks — marchandises | Charge |
| 6815 | Dotations provisions — risques/charges | Charge |
| 6817 | Dotations dépréciations — actif circ. | Charge |
| 686 | Dotations provisions financières | Charge |
| 6951 | Impôts sur les bénéfices (IS) | Charge |
| 7135 | Variation de stocks — produits finis | Produit |
| 7815 | Reprises sur provisions | Produit |
| 7817 | Reprises sur dépréciations | Produit |

---

## Points clés à retenir

- **486 (CCA) = actif :** Charge payée mais pas encore consommée → créance sur l'avenir.
- **487 (PCA) = passif :** Produit encaissé ou facturé mais pas encore fourni → dette de service.
- **408 (FNP) = passif :** Livraison reçue, facture attendue → dette estimée. TVA transitoire en 44586.
- **418 (FAE) = actif :** Service rendu, facture non émise → créance estimée. TVA exigible en 44571.
- **Contre-passation systématique :** Toutes les écritures CCA, PCA, FNP, FAE sont **contre-passées au 01/01/N+1** pour éviter la double comptabilisation.
- **Provision ≠ dépréciation :** La provision (15xx) couvre un risque ou une charge future. La dépréciation (29xx/39xx/49xx) corrige la valeur d'un actif.
- **6037 vs 7135 :** La variation de stock de marchandises et MP est une **charge (classe 6)**. La variation de stock de produits finis est un **produit (classe 7)** — sens opposé !
- **Variation positive 6037 = créditeur** : le stock augmente → la charge nette d'achat diminue.
- **Variation positive 7135 = créditeur** : le stock augmente → le produit augmente (on a produit pour stocker).
- **IS :** Écriture de clôture obligatoire pour les sociétés soumises à l'IS. Les acomptes versés en cours d'année viennent en déduction du solde à payer.
- **Devises :** Les pertes latentes sont provisionnées (principe de prudence). Les gains latents ne sont pas comptabilisés (principe de prudence également, mais dans l'autre sens).
