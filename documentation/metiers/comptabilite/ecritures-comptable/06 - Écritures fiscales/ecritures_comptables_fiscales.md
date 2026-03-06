# Écritures Comptables — Écritures Fiscales
### Du schéma simplifié à la réalité complète

---

## Pourquoi ce document ?

Le schéma classique enseigné est le suivant :

```
695  / 444   →  Impôt sur les sociétés (IS)
444  / 512   →  Paiement de l'IS
44571 - 44566 → 44551  →  Déclaration TVA (CA3)
```

Ce schéma est **juste dans son principe** mais **très incomplet en pratique**. La fiscalité d'entreprise comprend de nombreux impôts et taxes au-delà de l'IS et de la TVA : contribution économique territoriale (CET), taxe sur les salaires, taxes d'apprentissage, impôt sur le revenu pour les sociétés de personnes, et bien d'autres. Ce document couvre l'**ensemble du circuit fiscal** d'une entreprise.

---

## Partie 1 — Vue d'ensemble de la fiscalité d'entreprise

### Les grandes familles d'impôts et taxes

```
FISCALITÉ D'ENTREPRISE
│
├── 1. IMPÔTS SUR LES BÉNÉFICES
│   ├── IS (Impôt sur les Sociétés)         → 695 / 444
│   ├── IR quote-part (SNC, SCI…)           → pas d'écriture IS
│   └── Contribution sociale sur IS (CSB)   → 695 / 444
│
├── 2. TAXE SUR LA VALEUR AJOUTÉE (TVA)
│   ├── TVA collectée                       → 44571
│   ├── TVA déductible ABS                  → 44566
│   ├── TVA déductible immo                 → 44562
│   ├── TVA à décaisser                     → 44551
│   └── Crédit de TVA                       → 44567
│
├── 3. CONTRIBUTION ÉCONOMIQUE TERRITORIALE (CET)
│   ├── CFE (Cotisation Foncière des Entr.) → 6352 / 447
│   └── CVAE (Cotisation Valeur Ajoutée)    → 6352 / 447
│
├── 4. TAXES SUR LES SALAIRES
│   ├── Taxe sur les salaires               → 6311 / 447
│   ├── Taxe d'apprentissage                → 6312 / 447
│   └── Formation professionnelle           → 6313 / 447
│
├── 5. AUTRES IMPÔTS ET TAXES
│   ├── Taxe foncière                       → 6353 / 447
│   ├── Taxe sur les véhicules (TVS/TVTS)   → 6354 / 447
│   ├── Droits d'enregistrement             → 6354 / 447
│   └── Contribution sur la valeur ajoutée  → 6352 / 447
│
└── 6. RETENUE À LA SOURCE (RAS)
    └── Sur dividendes / revenus            → 442 / 512
```

### Synchronisation des comptes fiscaux

| Compte | Intitulé | Nature | Sens normal |
|---|---|---|---|
| 444 | État — IS | Passif | Créditeur (dette IS) |
| 4455x | État — TVA | Passif/Actif | Variable selon position |
| 447 | Autres impôts et taxes | Passif | Créditeur |
| 695 | IS et assimilés | Charge | Débiteur |
| 63xx | Impôts, taxes et versements assimilés | Charge | Débiteur |

---

## Partie 2 — Impôt sur les sociétés (IS)

### Fonctionnement de l'IS en France

```
RÉSULTAT COMPTABLE (avant IS)
        │
        ├── + Réintégrations fiscales (charges non déductibles)
        ├── − Déductions fiscales (charges déductibles au-delà du comptable)
        │
        ▼
RÉSULTAT FISCAL (base imposable)
        │
        × Taux IS (25 % normal, 15 % PME jusqu'à 42 500 €)
        │
        ▼
IS DÛ
        │
        ├── − Acomptes versés (4 fois/an)
        │
        ▼
SOLDE IS À PAYER (mai N+1)
```

### Calendrier des acomptes IS

| Échéance | Acompte | Base de calcul |
|---|---|---|
| **15 mars** | 1er acompte | 1/4 de l'IS N-1 |
| **15 juin** | 2e acompte | 1/4 de l'IS N-1 |
| **15 septembre** | 3e acompte | 1/4 de l'IS N-1 |
| **15 décembre** | 4e acompte | 1/4 de l'IS N-1 |
| **15 mai N+1** | Solde IS | IS réel N − acomptes versés |

---

## Sommaire des scénarios

**IS — Impôt sur les sociétés**
1. [Versement des acomptes IS trimestriels](#1-versement-des-acomptes-is-trimestriels)
2. [Constatation de la charge IS à la clôture](#2-constatation-de-la-charge-is-à-la-clôture)
3. [Paiement du solde IS en mai N+1](#3-paiement-du-solde-is-en-mai-n1)
4. [IS PME — taux réduit 15 %](#4-is-pme--taux-réduit-15-)
5. [Crédit d'impôt recherche (CIR)](#5-crédit-dimpôt-recherche-cir)
6. [Déficit fiscal reporté](#6-déficit-fiscal-reporté)

**TVA**
7. [Déclaration CA3 — TVA à payer](#7-déclaration-ca3--tva-à-payer)
8. [Déclaration CA3 — Crédit de TVA](#8-déclaration-ca3--crédit-de-tva)
9. [Remboursement de crédit de TVA](#9-remboursement-de-crédit-de-tva)
10. [Régime réel simplifié — CA12](#10-régime-réel-simplifié--ca12)
11. [Acomptes de TVA semestriels (régime simplifié)](#11-acomptes-de-tva-semestriels--régime-simplifié)

**CET — Contribution économique territoriale**
12. [CFE — Cotisation foncière des entreprises](#12-cfe--cotisation-foncière-des-entreprises)
13. [CVAE — Cotisation sur la valeur ajoutée](#13-cvae--cotisation-sur-la-valeur-ajoutée)

**Taxes sur les salaires**
14. [Taxe sur les salaires](#14-taxe-sur-les-salaires)
15. [Taxe d'apprentissage et formation](#15-taxe-dapprentissage-et-formation)

**Autres taxes**
16. [Taxe foncière](#16-taxe-foncière)
17. [Taxe sur les véhicules de société (TVTS)](#17-taxe-sur-les-véhicules-de-société-tvts)
18. [Droits d'enregistrement — acquisition fonds de commerce](#18-droits-denregistrement--acquisition-fonds-de-commerce)
19. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
20. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Versement des acomptes IS trimestriels

### Contexte
IS de N-1 = **40 000 €**. Acompte trimestriel = **10 000 €** (40 000 / 4).

### Écriture à chaque versement d'acompte (4 fois)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/N | 444 | État — IS (acompte 1) | 10 000,00 | |
| 15/03/N | 512 | Banque | | 10 000,00 |
| 15/06/N | 444 | État — IS (acompte 2) | 10 000,00 | |
| 15/06/N | 512 | Banque | | 10 000,00 |
| 15/09/N | 444 | État — IS (acompte 3) | 10 000,00 | |
| 15/09/N | 512 | Banque | | 10 000,00 |
| 15/12/N | 444 | État — IS (acompte 4) | 10 000,00 | |
| 15/12/N | 512 | Banque | | 10 000,00 |

> Les acomptes **débitent le compte 444** : ils créent une créance sur l'État (on a payé par avance). Après les 4 acomptes, le solde débiteur du 444 est **40 000 €**.

---

## 2. Constatation de la charge IS à la clôture

### Contexte
Résultat fiscal de N = **80 000 €**. IS dû = **20 000 €** (25 %).

| Calcul | Montant |
|---|---|
| Résultat fiscal N | 80 000,00 € |
| IS dû (25 %) | 20 000,00 € |
| Acomptes versés | 40 000,00 € (IS N-1) |
| **Crédit IS** | **20 000,00 €** |

> Les acomptes ont été calculés sur l'IS N-1 (40 000 €). Si l'IS réel de N (20 000 €) est inférieur, il y a un **crédit IS** : l'entreprise a trop versé.

### Écriture de constatation de la charge IS au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6951 | IS — impôts sur les bénéfices | 20 000,00 | |
| 31/12/N | 444 | État — IS | | 20 000,00 |

> Après cette écriture, le compte 444 présente :
> - Débit (acomptes versés) : 40 000 €
> - Crédit (IS constaté) : 20 000 €
> - **Solde débiteur = 20 000 € → créance sur l'État**

### Restitution du trop-versé en mai N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/05/N+1 | 512 | Banque (remboursement État) | 20 000,00 | |
| 15/05/N+1 | 444 | État — IS | | 20 000,00 |

---

## 3. Paiement du solde IS en mai N+1

### Contexte
IS réel de N = **60 000 €**. Acomptes versés = **40 000 €** (IS N-1 = 40 000 €). Solde à payer = **20 000 €**.

| | Montant |
|---|---|
| IS dû | 60 000,00 € |
| Acomptes versés (4 × 10 000) | -40 000,00 € |
| **Solde IS à payer** | **20 000,00 €** |

### Constatation de la charge IS au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6951 | IS — impôts sur les bénéfices | 60 000,00 | |
| 31/12/N | 444 | État — IS | | 60 000,00 |

> Compte 444 après cette écriture :
> - Débit : 40 000 € (acomptes)
> - Crédit : 60 000 € (IS dû)
> - **Solde créditeur = 20 000 € → dette envers l'État**

### Paiement du solde en mai N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/05/N+1 | 444 | État — IS | 20 000,00 | |
| 15/05/N+1 | 512 | Banque | | 20 000,00 |

---

## 4. IS PME — Taux réduit 15 %

### Contexte
PME (CA < 10 M€, capital détenu à 75 % par des personnes physiques). Résultat fiscal = **80 000 €**.

| Tranche | Base | Taux | IS |
|---|---|---|---|
| Jusqu'à 42 500 € | 42 500,00 € | 15 % | 6 375,00 € |
| Au-delà de 42 500 € | 37 500,00 € | 25 % | 9 375,00 € |
| **Total IS** | **80 000,00 €** | | **15 750,00 €** |

### Écriture au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6951 | IS — taux réduit (6 375 €) | 6 375,00 | |
| 31/12/N | 6951 | IS — taux normal (9 375 €) | 9 375,00 | |
| 31/12/N | 444 | État — IS | | 15 750,00 |

> En pratique, on peut regrouper en une seule ligne **6951 / 444** pour 15 750 €. La ventilation par taux est utile pour la justification analytique et la liasse fiscale (formulaire 2058-A).

---

## 5. Crédit d'impôt recherche (CIR)

### Contexte
L'entreprise a engagé **200 000 €** de dépenses de R&D éligibles au CIR. CIR = 30 % × 200 000 = **60 000 €**. IS dû = **50 000 €**.

| | Montant |
|---|---|
| IS dû | 50 000,00 € |
| CIR | -60 000,00 € |
| **Créance CIR restante** | **10 000,00 €** |

### Constatation du CIR

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 4449 | CIR — créance sur l'État | 60 000,00 | |
| 31/12/N | 6951 | IS (net après CIR imputé) | | 50 000,00 |
| 31/12/N | 6951 | IS (réduction IS par CIR) | | 10 000,00 |

> Méthode simplifiée — constatation nette du CIR comme produit :

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6951 | IS brut | 50 000,00 | |
| 31/12/N | 444 | État — IS | | 50 000,00 |
| 31/12/N | 4449 | CIR — créance sur l'État | 60 000,00 | |
| 31/12/N | 699 | Produits — CIR | | 60 000,00 |

### Imputation du CIR sur l'IS et remboursement du solde

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/05/N+1 | 444 | État — IS (soldé par le CIR) | 50 000,00 | |
| 15/05/N+1 | 4449 | CIR — créance sur l'État | | 50 000,00 |
| 15/05/N+1 | 512 | Banque (remboursement CIR restant) | 10 000,00 | |
| 15/05/N+1 | 4449 | CIR — créance sur l'État | | 10 000,00 |

> Le CIR s'impute sur l'IS. Si le CIR > IS, la créance excédentaire est remboursable immédiatement pour les PME, ou au bout de 3 ans pour les grandes entreprises.

---

## 6. Déficit fiscal reporté

### Contexte
L'exercice N dégage un **déficit fiscal de 30 000 €**. L'exercice N+1 dégagera un bénéfice de **80 000 €**. Le déficit est reporté en avant.

### Exercice N — Pas d'IS dû (résultat négatif)

> Aucune écriture IS n'est constatée en N si le résultat fiscal est négatif.

> En revanche, si l'entreprise a versé des acomptes basés sur l'IS N-1, elle obtient un **remboursement intégral** des acomptes (voir scénario 2).

### Exercice N+1 — Imputation du déficit reporté

| Calcul | Montant |
|---|---|
| Résultat fiscal N+1 | 80 000,00 € |
| Déficit N reporté | -30 000,00 € |
| **Base IS N+1** | **50 000,00 €** |
| IS dû (25 %) | 12 500,00 € |

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N+1 | 6951 | IS sur base réduite (50 000 × 25 %) | 12 500,00 | |
| 31/12/N+1 | 444 | État — IS | | 12 500,00 |

> Le report en avant du déficit est **illimité dans le temps** mais plafonné à **1 M€ + 50 % du bénéfice excédant 1 M€** par exercice. Pas d'écriture comptable pour le report lui-même : il est géré en **extra-comptable** sur la liasse fiscale (formulaire 2058-B).

---

## 7. Déclaration CA3 — TVA à payer

### Contexte
Déclaration mensuelle de TVA de mars N :

| Compte | Solde | Détail |
|---|---|---|
| 44571 TVA collectée | 8 500,00 € | Sur ventes du mois |
| 44566 TVA déductible ABS | 4 200,00 € | Sur achats courants |
| 44562 TVA déductible immo | 1 000,00 € | Sur acquisitions |
| **TVA nette à payer** | **3 300,00 €** | 8 500 - 4 200 - 1 000 |

### Écriture de déclaration (déposée le 20/04)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/N | 44571 | TVA collectée (soldée) | 8 500,00 | |
| 31/03/N | 44566 | TVA déductible ABS (soldée) | | 4 200,00 |
| 31/03/N | 44562 | TVA déductible immo (soldée) | | 1 000,00 |
| 31/03/N | 44551 | TVA à décaisser | | 3 300,00 |

> Le compte **44551** est une dette envers l'État, constatée entre la date de dépôt de la déclaration et le paiement effectif. Les comptes 44571, 44566, 44562 sont **soldés** : ils repartent à zéro pour le mois suivant.

### Paiement de la TVA (le 20/04 au plus tard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 20/04/N | 44551 | TVA à décaisser | 3 300,00 | |
| 20/04/N | 512 | Banque | | 3 300,00 |

---

## 8. Déclaration CA3 — Crédit de TVA

### Contexte
Mois avec peu de ventes et investissements importants :

| Compte | Solde |
|---|---|
| 44571 TVA collectée | 2 000,00 € |
| 44566 TVA déductible ABS | 3 500,00 € |
| 44562 TVA déductible immo | 2 000,00 € |
| **Crédit de TVA** | **3 500,00 €** |

### Écriture de déclaration

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/N | 44571 | TVA collectée (soldée) | 2 000,00 | |
| 31/03/N | 44567 | Crédit de TVA à reporter | 3 500,00 | |
| 31/03/N | 44566 | TVA déductible ABS (soldée) | | 3 500,00 |
| 31/03/N | 44562 | TVA déductible immo (soldée) | | 2 000,00 |

> Le compte **44567** est un **actif** : créance sur l'État. Il peut être reporté sur la prochaine déclaration ou faire l'objet d'une demande de remboursement.

### Report sur la déclaration du mois suivant

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/N | 44566 | TVA déductible (crédit reporté) | 3 500,00 | |
| 30/04/N | 44567 | Crédit de TVA à reporter | | 3 500,00 |

---

## 9. Remboursement de crédit de TVA

### Contexte
L'entreprise demande le remboursement de son crédit TVA de **3 500 €** (crédit ≥ 760 € → remboursable mensuellement).

### Demande de remboursement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/04/N | 44583 | Remboursement de TVA demandé | 3 500,00 | |
| 44567 | Crédit de TVA à reporter | | 3 500,00 |

> Le compte **44583** est un compte d'attente entre la demande et le virement effectif. Il matérialise la demande en cours d'instruction par les services fiscaux (délai habituel : 30 jours).

### Réception du remboursement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/05/N | 512 | Banque | 3 500,00 | |
| 05/05/N | 44583 | Remboursement de TVA demandé | | 3 500,00 |

---

## 10. Régime réel simplifié — CA12

### Contexte
Entreprise soumise au **régime simplifié d'imposition** (RSI). Elle dépose une **CA12 annuelle** et verse 2 acomptes semestriels.

> CA N-1 HT entre 36 800 € et 254 000 € (services) ou 91 900 € et 840 000 € (ventes) → régime simplifié.

### TVA due annuelle = **12 000 €**

| Acompte | Date | Montant |
|---|---|---|
| 1er acompte (55 % de la TVA N-1) | 15 juillet | 6 600,00 € |
| 2e acompte (40 % de la TVA N-1) | 15 décembre | 4 800,00 € |
| **Solde CA12** | Mai N+1 | 600,00 € |

### Versement du 1er acompte (juillet)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/07/N | 44581 | Acomptes de TVA | 6 600,00 | |
| 15/07/N | 512 | Banque | | 6 600,00 |

### Versement du 2e acompte (décembre)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/12/N | 44581 | Acomptes de TVA | 4 800,00 | |
| 15/12/N | 512 | Banque | | 4 800,00 |

### Déclaration CA12 annuelle et paiement du solde

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/N+1 | 44571 | TVA collectée (soldée) | 18 000,00 | |
| 30/04/N+1 | 44566 | TVA déductible (soldée) | | 6 000,00 |
| 30/04/N+1 | 44581 | Acomptes imputés | | 11 400,00 |
| 30/04/N+1 | 44551 | TVA à décaisser (solde) | | 600,00 |
| 30/04/N+1 | 44551 | TVA à décaisser | 600,00 | |
| 30/04/N+1 | 512 | Banque | | 600,00 |

---

## 11. Acomptes de TVA semestriels (régime simplifié)

> Voir scénario 10 pour le mécanisme complet. Le compte **44581** est le compte d'attente des acomptes TVA versés en cours d'année, soldé lors de la CA12 annuelle.

---

## 12. CFE — Cotisation foncière des entreprises

### Contexte
Avis de CFE reçu en novembre : **2 800 €**, payable au **15 décembre**.

### Constatation de la charge à réception de l'avis

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/11/N | 63511 | CFE — Cotisation foncière | 2 800,00 | |
| 30/11/N | 447 | Autres impôts et taxes | | 2 800,00 |

### Paiement au 15 décembre

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/12/N | 447 | Autres impôts et taxes | 2 800,00 | |
| 15/12/N | 512 | Banque | | 2 800,00 |

> La CFE est due par **toute entreprise** exerçant une activité professionnelle non salariée au 1er janvier. Elle est calculée sur la valeur locative des biens immobiliers utilisés. Son taux est fixé par chaque commune.

---

## 13. CVAE — Cotisation sur la valeur ajoutée

### Contexte
Entreprise avec un **CA > 500 000 €**. CVAE estimée : **15 000 €**. 2 acomptes versés en cours d'année.

| Acompte | Date | Montant |
|---|---|---|
| 1er acompte (50 % CVAE estimée) | 15 juin | 7 500,00 € |
| 2e acompte (50 % CVAE estimée) | 15 septembre | 7 500,00 € |
| Solde déclaration | Mai N+1 | 0,00 € |

### Versement du 1er acompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/N | 63512 | CVAE — acompte | 7 500,00 | |
| 15/06/N | 512 | Banque | | 7 500,00 |

### Régularisation annuelle (si solde = 0)

> Aucune écriture complémentaire si les acomptes correspondent exactement à la CVAE définitive.

> **Note 2024 :** La CVAE a été **définitivement supprimée au 1er janvier 2024** (loi de finances 2024). Aucune CVAE n'est due au titre des exercices ouverts à compter du 01/01/2024. Le compte 63512 et les écritures ci-dessus sont conservés à titre historique et documentaire uniquement.

---

## 14. Taxe sur les salaires

### Contexte
La taxe sur les salaires est due par les entreprises **non assujetties à la TVA** ou partiellement assujetties (banques, assurances, certaines associations). Masse salariale brute imposable : **500 000 €**. Taxe calculée selon barème progressif.

| Tranche de salaire individuel | Taux | Taxe |
|---|---|---|
| Jusqu'à 8 572 €/an | 4,25 % | — |
| De 8 572 € à 17 113 € | 8,50 % | — |
| Au-delà de 17 113 € | 13,60 % | — |
| **Total taxe sur salaires (estimé)** | | **32 000,00 €** |

### Constatation mensuelle (au fil de la paie)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/N | 6311 | Taxe sur les salaires | 2 667,00 | |
| 31/03/N | 447 | Autres impôts et taxes | | 2 667,00 |

### Paiement mensuel (ou trimestriel selon montant)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/04/N | 447 | Autres impôts et taxes | 2 667,00 | |
| 15/04/N | 512 | Banque | | 2 667,00 |

---

## 15. Taxe d'apprentissage et formation

### Contexte
Entreprise de **50 salariés**. Masse salariale brute = **2 000 000 €**.

| Taxe | Taux | Montant | Échéance |
|---|---|---|---|
| Taxe d'apprentissage (solde) | 0,09 % | 1 800,00 € | 31 mai N+1 |
| Contribution formation (< 11 sal.) | 0,55 % | — | — |
| Contribution formation (≥ 11 sal.) | 1,00 % | 20 000,00 € | Via OPCO |
| CPF-CDD | 1,00 % sur salaires CDD | Variable | Via OPCO |

### Constatation de la taxe d'apprentissage

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6312 | Taxe d'apprentissage | 1 800,00 | |
| 31/12/N | 447 | Autres impôts et taxes | | 1 800,00 |

### Constatation de la contribution formation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6313 | Participation formation continue | 20 000,00 | |
| 31/12/N | 447 | Autres impôts et taxes | | 20 000,00 |

### Paiement via OPCO (organisme collecteur)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 28/02/N+1 | 447 | Autres impôts et taxes | 20 000,00 | |
| 28/02/N+1 | 512 | Banque | | 20 000,00 |

---

## 16. Taxe foncière

### Contexte
Taxe foncière sur les propriétés bâties : **4 500 €**, reçue en septembre, payable au **15 octobre**.

### Constatation à réception de l'avis

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/09/N | 6353 | Impôts directs — taxe foncière | 4 500,00 | |
| 30/09/N | 447 | Autres impôts et taxes | | 4 500,00 |

### Paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/10/N | 447 | Autres impôts et taxes | 4 500,00 | |
| 15/10/N | 512 | Banque | | 4 500,00 |

> La taxe foncière est une charge **déductible fiscalement**. Si le bien est loué, la taxe foncière peut être **refacturée au locataire** selon les clauses du bail (écriture en produit 708 si refacturée).

---

## 17. Taxe sur les véhicules de société (TVTS)

### Contexte
L'entreprise possède **3 véhicules de tourisme**. TVTS annuelle : **1 200 €** (400 € par véhicule), déclarée et payée en janvier N+1 au titre de l'année N.

### Constatation de la charge au 31/12/N

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/N | 6354 | Taxes diverses — TVTS | 1 200,00 | |
| 31/12/N | 447 | Autres impôts et taxes | | 1 200,00 |

### Déclaration et paiement en janvier N+1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/01/N+1 | 447 | Autres impôts et taxes | 1 200,00 | |
| 31/01/N+1 | 512 | Banque | | 1 200,00 |

> La TVTS est basée sur les **émissions de CO2** et la puissance fiscale des véhicules. Elle n'est **pas déductible** de l'IS pour les véhicules de tourisme. Elle constitue donc une **réintégration extra-comptable** sur la liasse fiscale.

---

## 18. Droits d'enregistrement — Acquisition fonds de commerce

### Contexte
Acquisition d'un fonds de commerce pour **150 000 €**. Droits d'enregistrement selon barème :

| Tranche | Taux | Droits |
|---|---|---|
| Jusqu'à 23 000 € | 0 % | 0,00 € |
| De 23 000 € à 200 000 € | 3 % | 3 810,00 € |
| Au-delà de 200 000 € | 5 % | 0,00 € |
| **Total droits** | | **3 810,00 €** |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/N | 2071 | Fonds commercial (prix + droits) | 153 810,00 | |
| 01/03/N | 404 | Fournisseurs d'immobilisations | | 150 000,00 |
| 01/03/N | 512 | Banque (droits payés au notaire) | | 3 810,00 |

> Les droits d'enregistrement sont des **frais d'acquisition** : ils sont **incorporés dans le coût d'entrée** de l'immobilisation (2071) et non comptabilisés en charge. Ils seront le cas échéant amortis avec le fonds commercial si celui-ci est amortissable (acquisition après 2022 → amortissable sur 10 ans fiscalement).

---

## Partie finale — Réconciliation du schéma simplifié

### Ce que dit le schéma simplifié

```
695 / 444    →  IS constaté
444 / 512    →  Paiement IS
44571 - 44566 → 44551  →  Déclaration TVA
```

### Ce qu'il regroupe et ce qu'il oublie

| Écriture simplifiée | Ce qu'elle regroupe | Ce qu'elle oublie |
|---|---|---|
| **695 / 444** | Charge IS simple | IS PME taux réduit, CIR (699/4449), déficit reporté, acomptes préalables (444/512) |
| **444 / 512** | Paiement solde IS | Restitution (512/444 sens inverse), remboursement CIR |
| **CA3 → 44551** | TVA normale mensuelle | Crédit TVA (44567), remboursement (44583), régime simplifié (44581/CA12), TVA autoliquidée (4452/4453) |
| *(oubliées)* | — | **CFE (63511/447), CVAE (63512/447), taxe sur salaires (6311/447), taxe foncière (6353/447), TVTS (6354/447), droits enregistrement, taxe d'apprentissage (6312/447), formation (6313/447)** |

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 444 | État — IS | Passif/Actif |
| 4449 | CIR — créance sur l'État | Actif |
| 44551 | TVA à décaisser | Passif |
| 44562 | TVA déductible sur immobilisations | Actif |
| 44566 | TVA déductible sur ABS | Actif |
| 44567 | Crédit de TVA à reporter | Actif |
| 44571 | TVA collectée | Passif |
| 44581 | Acomptes de TVA (régime simplifié) | Actif |
| 44583 | Remboursement de TVA demandé | Actif |
| 447 | Autres impôts et taxes | Passif |
| 512 | Banque | Actif |
| 6311 | Taxe sur les salaires | Charge |
| 6312 | Taxe d'apprentissage | Charge |
| 6313 | Participation formation continue | Charge |
| 63511 | CFE | Charge |
| 63512 | CVAE | Charge |
| 6353 | Taxe foncière | Charge |
| 6354 | Taxes diverses (TVTS…) | Charge |
| 6951 | IS — impôts sur les bénéfices | Charge |
| 699 | Produits — crédits d'impôt | Produit |

---

## Points clés à retenir

- **695 ≠ 6951 :** Le PCG utilise **6951** pour l'IS (sous-compte de 695). Selon le logiciel, on peut voir les deux. Toujours vérifier le niveau de détail utilisé.
- **444 peut être débiteur ou créditeur :** Débiteur = créance sur l'État (acomptes > IS dû, remboursement attendu). Créditeur = dette envers l'État (IS dû > acomptes versés). Un solde débiteur en fin d'exercice signifie un trop-versé à récupérer.
- **Acomptes IS :** Débitent le 444 en cours d'année. La constatation de la charge (695/444) crédite le 444 en fin d'exercice. Le solde détermine si on paie ou si on se fait rembourser.
- **CIR :** Créance fiscale constatée en produit (699) qui vient réduire la charge IS nette. Immédiatement remboursable pour les PME si supérieur à l'IS.
- **Déficit fiscal :** Géré en extra-comptable (liasse fiscale). Pas d'écriture comptable pour le report lui-même.
- **44551 toujours soldé après paiement :** La déclaration CA3 transfère le solde TVA en 44551, qui est soldé par le virement. Si 44551 reste ouvert, un paiement manque.
- **44567 = crédit TVA :** Actif. Peut être reporté ou remboursé (demande via 44583). Le remboursement mensuel nécessite un crédit ≥ 760 €.
- **447 = tiroir universel :** Toutes les taxes et impôts autres que IS et TVA passent par le 447. Il doit être analysé par sous-compte pour chaque taxe (CFE, CVAE, taxe foncière, TVTS…).
- **Droits d'enregistrement :** Incorporés dans le coût de l'immobilisation (pas en charge). Ils augmentent la base amortissable.
- **TVTS non déductible IS :** Charge comptable mais réintégration fiscale obligatoire sur la liasse → impact sur le résultat fiscal à surveiller.
