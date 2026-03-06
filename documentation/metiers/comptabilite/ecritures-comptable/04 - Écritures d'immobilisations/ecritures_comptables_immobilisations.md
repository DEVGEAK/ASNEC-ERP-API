# Écritures Comptables — Immobilisations
### Du schéma simplifié à la réalité complète

---

## Pourquoi ce document ?

Le schéma classique enseigné est le suivant :

```
2xxx Immobilisation   →  404 Fournisseur d'immo   (acquisition)
681  Dotation amort.  →  28xx Amortissement cumulé (amortissement)
```

Ce schéma est **juste dans son principe** mais **incomplet en pratique**. Il masque toute la mécanique des immobilisations : les différentes catégories de biens, les modes d'amortissement, les cessions, les dépréciations et les cas particuliers. Ce document explique **tout ce qu'il y a entre ces deux lignes**.

---

## Partie 1 — Qu'est-ce qu'une immobilisation ?

Une immobilisation est un **bien ou droit détenu durablement par l'entreprise** pour servir à son activité, et dont la durée d'utilisation est supérieure à un exercice. Contrairement aux charges (qui appauvrissent immédiatement le résultat), une immobilisation est **activée** : elle est inscrite à l'actif du bilan et consommée progressivement via l'**amortissement**.

### But

Enregistrer l'acquisition, le suivi, la dépréciation éventuelle et la sortie du patrimoine de tous les biens durables de l'entreprise, conformément au **principe de prudence** et au **principe d'image fidèle**.

### Importance

- Les immobilisations constituent souvent l'**actif le plus significatif** du bilan.
- L'amortissement est une **charge non décaissable** qui réduit le résultat et donc l'impôt — son calcul doit être rigoureux.
- Le **plan d'amortissement** est un engagement comptable sur plusieurs exercices : toute erreur initiale se propage jusqu'à la sortie du bien.
- Les **plus ou moins-values de cession** ont un impact direct sur le résultat exceptionnel.
- L'administration fiscale contrôle systématiquement la **cohérence des durées d'amortissement** avec les usages de la profession.

### À quoi ça sert

- Retracer l'**entrée au patrimoine** de chaque bien (achat, production interne, donation…).
- Calculer et enregistrer l'**usure économique** annuelle via les dotations aux amortissements.
- Constater les **dépréciations** en cas de perte de valeur exceptionnelle.
- Enregistrer les **sorties de patrimoine** (cession, mise au rebut, destruction).
- Alimenter le **tableau des immobilisations** annexé aux comptes annuels (obligatoire).

### À quel moment ça intervient

| Moment | Déclencheur |
|---|---|
| **À l'acquisition** | Achat, livraison ou mise en service d'un bien durable |
| **À chaque clôture** | Calcul et enregistrement des dotations aux amortissements |
| **En cours d'exercice** | Cession, mise au rebut, échange d'un bien |
| **À la clôture** | Test de dépréciation si indice de perte de valeur |
| **À la fin du plan** | Bien totalement amorti, toujours inscrit au bilan à valeur nette nulle |
| **À chaque inventaire** | Vérification physique des biens et cohérence avec le fichier des immos |

---

## Partie 2 — Les comptes 2xxx en détail

### Le schéma simplifié utilise "2xxx" pour tout

En réalité, les immobilisations se répartissent en **trois grandes familles** et une multitude de sous-comptes :

| Famille | Comptes | Exemples |
|---|---|---|
| **Immobilisations incorporelles** | 20xx | Fonds commercial (2071), logiciels (2051), brevets (2051), droit au bail (2061) |
| **Immobilisations corporelles** | 21xx | Terrains (211), constructions (213), matériel industriel (2154), matériel de bureau (2183), véhicules (2182) |
| **Immobilisations financières** | 26xx / 27xx | Titres de participation (261), prêts (274), dépôts et cautionnements (275) |

### Les comptes d'amortissement associés

| Bien immobilisé | Compte immo | Compte amortissement | Durée usuelle |
|---|---|---|---|
| Logiciels | 2051 | 28051 | 1 à 3 ans |
| Fonds commercial | 2071 | Non amortissable (sauf cas) | — |
| Constructions | 213 | 2813 | 20 à 50 ans |
| Agencements | 2181 | 28181 | 5 à 10 ans |
| Matériel industriel | 2154 | 28154 | 5 à 10 ans |
| Matériel de bureau | 2183 | 28183 | 3 à 5 ans |
| Matériel informatique | 2183 | 28183 | 3 ans |
| Véhicules de tourisme | 2182 | 28182 | 4 à 5 ans |
| Mobilier | 2184 | 28184 | 5 à 10 ans |

---

## Partie 3 — Les modes d'amortissement

### Linéaire (le plus courant)

Amortissement **constant** chaque année sur la durée d'utilisation.

> Taux = 100 % / durée    |    Annuité = Base × Taux

### Dégressif (optionnel, uniquement pour certains biens)

Amortissement **plus élevé les premières années**, décroissant ensuite. Réservé aux biens d'équipement neufs (matériel industriel, informatique…).

> Taux dégressif = Taux linéaire × Coefficient (1,25 / 1,75 / 2,25 selon durée)

### Unités d'œuvre (composants)

Amortissement proportionnel à l'**utilisation réelle** (kilomètres, heures machine…).

---

## Sommaire des scénarios

1. [Acquisition d'une immobilisation corporelle](#1-acquisition-dune-immobilisation-corporelle)
2. [Acquisition au comptant (sans 404)](#2-acquisition-au-comptant--sans-passage-par-le-404)
3. [Acquisition avec frais accessoires](#3-acquisition-avec-frais-accessoires)
4. [Immobilisation produite en interne](#4-immobilisation-produite-en-interne)
5. [Amortissement linéaire](#5-amortissement-linéaire)
6. [Amortissement dégressif](#6-amortissement-dégressif)
7. [Amortissement proratisé (acquisition en cours d'année)](#7-amortissement-proratisé--acquisition-en-cours-dannée)
8. [Composants — méthode par composants](#8-composants--méthode-par-composants)
9. [Dépréciation d'une immobilisation](#9-dépréciation-dune-immobilisation)
10. [Reprise de dépréciation](#10-reprise-de-dépréciation)
11. [Cession d'une immobilisation — plus-value](#11-cession-dune-immobilisation--plus-value)
12. [Cession d'une immobilisation — moins-value](#12-cession-dune-immobilisation--moins-value)
13. [Mise au rebut (destruction / réforme)](#13-mise-au-rebut--destruction--réforme)
14. [Acquisition d'une immobilisation incorporelle (logiciel)](#14-acquisition-dune-immobilisation-incorporelle--logiciel)
15. [Acquisition d'un véhicule de tourisme (TVA non déductible)](#15-acquisition-dun-véhicule-de-tourisme--tva-non-déductible)
16. [Immobilisation financière — titre de participation](#16-immobilisation-financière--titre-de-participation)
17. [Crédit-bail (leasing)](#17-crédit-bail--leasing)
18. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
19. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Acquisition d'une immobilisation corporelle

### Contexte
Achat d'une machine industrielle **10 000 € HT** (TVA 20 %), réglée à 60 jours.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 10 000,00 € | 2 000,00 € | 12 000,00 € |

### Écriture à la réception de la facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2154 | Matériel industriel | 10 000,00 | |
| 01/03/2026 | 44562 | TVA déductible sur immobilisations | 2 000,00 | |
| 01/03/2026 | 404 | Fournisseurs d'immobilisations | | 12 000,00 |

### Paiement à 60 jours

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 404 | Fournisseurs d'immobilisations | 12 000,00 | |
| 30/04/2026 | 512 | Banque | | 12 000,00 |

> Le compte **404** est distinct du 401 (fournisseurs courants) : il est réservé aux fournisseurs d'immobilisations. La TVA déductible utilise le **44562** (et non 44566). Le bien est inscrit au bilan à sa **valeur HT**.

---

## 2. Acquisition au comptant — Sans passage par le 404

### Contexte
Achat d'un ordinateur **1 200 € HT** (TVA 20 %), réglé immédiatement par virement.

### Écriture unique

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2183 | Matériel de bureau et informatique | 1 200,00 | |
| 01/03/2026 | 44562 | TVA déductible sur immobilisations | 240,00 | |
| 01/03/2026 | 512 | Banque | | 1 440,00 |

> Quand le paiement est **immédiat**, on peut créditer directement la banque sans passer par le 404.

---

## 3. Acquisition avec frais accessoires

### Contexte
Achat d'une machine **8 000 € HT** (TVA 20 %) + **500 € HT de frais de transport et d'installation** (TVA 20 %). Les frais accessoires font partie du **coût d'entrée** du bien.

| Poste | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Machine | 8 000,00 € | 1 600,00 € | 9 600,00 € |
| Transport + installation | 500,00 € | 100,00 € | 600,00 € |
| **Total** | **8 500,00 €** | **1 700,00 €** | **10 200,00 €** |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2154 | Matériel industriel (coût complet) | 8 500,00 | |
| 01/03/2026 | 44562 | TVA déductible sur immobilisations | 1 700,00 | |
| 01/03/2026 | 404 | Fournisseurs d'immobilisations | | 10 200,00 |

> Les frais directement liés à la **mise en service** du bien (transport, montage, installation, essais) sont **incorporés dans le coût d'entrée** de l'immobilisation. Ils seront amortis avec le bien. Ils ne sont donc pas comptabilisés en charges (6241 ou 615).

---

## 4. Immobilisation produite en interne

### Contexte
L'entreprise développe en interne un logiciel de gestion. Coût de développement du mois : **3 000 €** de salaires + **600 €** de charges patronales.

### Écriture de production immobilisée

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 2051 | Logiciels (production interne) | 3 600,00 | |
| 31/03/2026 | 721 | Production immobilisée — incorporelle | | 3 600,00 |

> Le compte **721** est utilisé pour les **immobilisations incorporelles produites en interne** (logiciels, brevets, frais de développement). Le compte **722** est réservé aux immobilisations **corporelles** produites en interne (bâtiments construits par l'entreprise, machines fabriquées en atelier…). Un logiciel (2051) étant incorporel, c'est bien le 721 qui s'applique ici.

---

## 5. Amortissement linéaire

### Contexte
La machine du scénario 1 (**10 000 € HT**) est amortie en **linéaire sur 5 ans**.

| Calcul | Valeur |
|---|---|
| Base amortissable | 10 000,00 € |
| Durée | 5 ans |
| Taux linéaire | 20 % |
| Annuité | 2 000,00 €/an |

### Plan d'amortissement

| Année | Annuité | Amort. cumulé | Valeur nette |
|---|---|---|---|
| 2026 | 2 000,00 € | 2 000,00 € | 8 000,00 € |
| 2027 | 2 000,00 € | 4 000,00 € | 6 000,00 € |
| 2028 | 2 000,00 € | 6 000,00 € | 4 000,00 € |
| 2029 | 2 000,00 € | 8 000,00 € | 2 000,00 € |
| 2030 | 2 000,00 € | 10 000,00 € | 0,00 € |

### Écriture annuelle (identique chaque année)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6811 | Dotations aux amortissements — immo corp. | 2 000,00 | |
| 31/12/2026 | 28154 | Amortissement du matériel industriel | | 2 000,00 |

> Le compte **28154** accumule les amortissements au fil des exercices. Il figure à l'actif du bilan **en déduction** de la valeur brute. La **valeur nette comptable (VNC)** = valeur brute − amortissement cumulé.

---

## 6. Amortissement dégressif

### Contexte
Même machine **10 000 €**, durée 5 ans, mais amortissement **dégressif**. Coefficient pour 5 ans = **1,75**.

| Calcul | Valeur |
|---|---|
| Taux linéaire | 20 % |
| Taux dégressif | 20 % × 1,75 = **35 %** |

### Plan d'amortissement dégressif

| Année | Base | Taux | Annuité | Amort. cumulé | VNC |
|---|---|---|---|---|---|
| 2026 | 10 000,00 € | 35 % | 3 500,00 € | 3 500,00 € | 6 500,00 € |
| 2027 | 6 500,00 € | 35 % | 2 275,00 € | 5 775,00 € | 4 225,00 € |
| 2028 | 4 225,00 € | 35 % | 1 478,75 € | 7 253,75 € | 2 746,25 € |
| 2029 * | 2 746,25 € | Lin. | 1 373,13 € | 8 626,88 € | 1 373,13 € |
| 2030 * | 1 373,13 € | Lin. | 1 373,13 € | 10 000,00 € | 0,00 € |

> *Quand le taux linéaire résiduel dépasse le taux dégressif, on **bascule en linéaire** pour les années restantes.

### Écriture année 1

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6811 | Dotations aux amortissements | 3 500,00 | |
| 31/12/2026 | 28154 | Amortissement du matériel industriel | | 3 500,00 |

---

## 7. Amortissement proratisé — Acquisition en cours d'année

### Contexte
La machine **10 000 €** est acquise le **01/09/2026** (et non en début d'année). Amortissement linéaire 5 ans. Pour l'exercice 2026, seuls **4 mois** sont à amortir (sept., oct., nov., déc.).

| Calcul | Valeur |
|---|---|
| Annuité pleine | 2 000,00 € |
| Prorata 2026 | 4/12 × 2 000 = **666,67 €** |
| Annuités 2027-2030 | 2 000,00 €/an |
| Dernière annuité 2031 | 8/12 × 2 000 = **1 333,33 €** |

### Écriture au 31/12/2026 (prorata)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6811 | Dotations aux amortissements | 666,67 | |
| 31/12/2026 | 28154 | Amortissement du matériel industriel | | 666,67 |

> Le prorata temporis s'applique **au mois** (et non au jour) pour les biens corporels en règle générale. La durée totale reste 5 ans, mais le plan déborde sur un **6e exercice** pour la fraction non amortie la première année.

---

## 8. Composants — Méthode par composants

### Contexte
Acquisition d'un **bâtiment 200 000 € HT** décomposé en composants selon leurs durées de vie distinctes.

| Composant | Valeur HT | Durée | Annuité |
|---|---|---|---|
| Structure (gros œuvre) | 120 000,00 € | 50 ans | 2 400,00 € |
| Toiture | 30 000,00 € | 20 ans | 1 500,00 € |
| Installations électriques | 25 000,00 € | 15 ans | 1 666,67 € |
| Agencements intérieurs | 25 000,00 € | 10 ans | 2 500,00 € |
| **Total** | **200 000,00 €** | | **8 066,67 €/an** |

### Acquisition

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2026 | 2131 | Bâtiments — structure | 120 000,00 | |
| 01/01/2026 | 2131 | Bâtiments — toiture | 30 000,00 | |
| 01/01/2026 | 2135 | Installations électriques | 25 000,00 | |
| 01/01/2026 | 2181 | Agencements et aménagements | 25 000,00 | |
| 01/01/2026 | 404 | Fournisseurs d'immobilisations | | 200 000,00 |

### Amortissement annuel (4 dotations distinctes)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6811 | Dotations — structure | 2 400,00 | |
| 31/12/2026 | 28131 | Amort. bâtiment — structure | | 2 400,00 |
| 31/12/2026 | 6811 | Dotations — toiture | 1 500,00 | |
| 31/12/2026 | 28131 | Amort. bâtiment — toiture | | 1 500,00 |
| 31/12/2026 | 6811 | Dotations — installations élec. | 1 666,67 | |
| 31/12/2026 | 28135 | Amort. installations électriques | | 1 666,67 |
| 31/12/2026 | 6811 | Dotations — agencements | 2 500,00 | |
| 31/12/2026 | 28181 | Amort. agencements | | 2 500,00 |

> La méthode par composants est **obligatoire** pour les grandes entreprises et recommandée pour toutes. Quand un composant est remplacé (ex : nouvelle toiture), on sort le composant usé et on entre le nouveau. Cela évite d'amortir des biens déjà renouvelés.

---

## 9. Dépréciation d'une immobilisation

### Contexte
En fin d'exercice, la **valeur actuelle** d'une machine (VNC = 6 000 €) est estimée à **4 500 €** suite à l'apparition d'un concurrent. Une dépréciation de **1 500 €** est constatée.

> La dépréciation s'applique quand la **valeur actuelle < valeur nette comptable**, et que la perte de valeur est jugée **réversible** (sinon c'est une sortie de bilan). Elle est distincte de l'amortissement (usure normale).

### Écriture de dépréciation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6816 | Dotations aux dépréciations — immo corp. | 1 500,00 | |
| 31/12/2026 | 29154 | Dépréciation du matériel industriel | | 1 500,00 |

> Le compte **29154** est distinct du 28154 (amortissement). La dépréciation est **potentiellement réversible** — si la valeur remonte, on la reprend. L'amortissement, lui, est définitif et non repris.

---

## 10. Reprise de dépréciation

### Contexte
L'année suivante, la machine reprend de la valeur. La valeur actuelle est désormais supérieure à la VNC. La dépréciation de **1 500 €** devient sans objet.

### Écriture de reprise

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2027 | 29154 | Dépréciation du matériel industriel | 1 500,00 | |
| 31/12/2027 | 7816 | Reprises sur dépréciations — immo corp. | | 1 500,00 |

> La reprise **augmente le résultat**. On ne peut pas reprendre plus que ce qui avait été déprécié. Si la valeur dépasse la VNC amortie sans dépréciation, l'excédent n'est pas comptabilisé (principe de prudence).

---

## 11. Cession d'une immobilisation — Plus-value

### Contexte
Cession d'une machine le 01/07/2026 pour **5 000 €** HT (TVA 20 %). Valeur brute : **10 000 €**. Amortissement cumulé au 01/07/2026 : **7 000 €**. VNC = **3 000 €**.

| Calcul | Valeur |
|---|---|
| Prix de cession HT | 5 000,00 € |
| VNC à la cession | 3 000,00 € |
| **Plus-value** | **2 000,00 €** |

### Étape 1 — Amortissement complémentaire jusqu'à la cession (01/01 → 01/07 = 6 mois)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/07/2026 | 6811 | Dotations aux amortissements (6 mois) | 1 000,00 | |
| 01/07/2026 | 28154 | Amortissement du matériel industriel | | 1 000,00 |

> Amort. cumulé mis à jour : 6 000 + 1 000 = **7 000 €** → VNC = 10 000 - 7 000 = **3 000 €**

### Étape 2 — Constatation de la cession

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/07/2026 | 462 | Créances sur cession d'immobilisations | 6 000,00 | |
| 01/07/2026 | 775 | Produits de cession d'éléments d'actif | | 5 000,00 |
| 01/07/2026 | 44571 | TVA collectée | | 1 000,00 |

### Étape 3 — Sortie du bien du patrimoine

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/07/2026 | 28154 | Amortissement cumulé | 7 000,00 | |
| 01/07/2026 | 675 | Valeur nette comptable cédée | 3 000,00 | |
| 01/07/2026 | 2154 | Matériel industriel | | 10 000,00 |

### Résultat de cession

| | Montant |
|---|---|
| Produit de cession (775) | 5 000,00 € |
| VNC cédée (675) | -3 000,00 € |
| **Plus-value nette** | **2 000,00 €** |

### Étape 4 — Encaissement du prix de cession

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/07/2026 | 512 | Banque | 6 000,00 | |
| 15/07/2026 | 462 | Créances sur cession d'immobilisations | | 6 000,00 |

---

## 12. Cession d'une immobilisation — Moins-value

### Contexte
Même machine, mais cession à **1 500 € HT**. VNC à la cession : **3 000 €**.

| Calcul | Valeur |
|---|---|
| Prix de cession HT | 1 500,00 € |
| VNC à la cession | 3 000,00 € |
| **Moins-value** | **-1 500,00 €** |

### Constatation de la cession

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/07/2026 | 462 | Créances sur cession d'immobilisations | 1 800,00 | |
| 01/07/2026 | 775 | Produits de cession d'éléments d'actif | | 1 500,00 |
| 01/07/2026 | 44571 | TVA collectée | | 300,00 |

### Sortie du bien

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/07/2026 | 28154 | Amortissement cumulé | 7 000,00 | |
| 01/07/2026 | 675 | Valeur nette comptable cédée | 3 000,00 | |
| 01/07/2026 | 2154 | Matériel industriel | | 10 000,00 |

> La **moins-value** (675 > 775) de 1 500 € vient **réduire le résultat exceptionnel**. Elle est déductible fiscalement sous conditions.

---

## 13. Mise au rebut — Destruction / Réforme

### Contexte
Une machine totalement amortie (valeur brute **5 000 €**, amort. cumulé **5 000 €**, VNC = **0 €**) est mise au rebut. Aucun produit de cession.

### Écriture de sortie

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 28154 | Amortissement cumulé | 5 000,00 | |
| 01/03/2026 | 2154 | Matériel industriel | | 5 000,00 |

> Quand le bien est **totalement amorti**, la sortie est neutre (pas de 675 ni de 775). Le bien disparaît du bilan sans impact sur le résultat. Si le bien est partiellement amorti lors de la mise au rebut, le solde de VNC est constaté en **675 (perte exceptionnelle)**.

### Mise au rebut d'un bien partiellement amorti (VNC résiduelle = 800 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 28154 | Amortissement cumulé | 4 200,00 | |
| 01/03/2026 | 675 | VNC des éléments d'actif cédés | 800,00 | |
| 01/03/2026 | 2154 | Matériel industriel | | 5 000,00 |

---

## 14. Acquisition d'une immobilisation incorporelle — Logiciel

### Contexte
Achat d'un logiciel de comptabilité **2 400 € HT** (TVA 20 %), amorti en **linéaire sur 3 ans**.

### Acquisition

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2026 | 2051 | Logiciels et droits similaires | 2 400,00 | |
| 01/01/2026 | 44562 | TVA déductible sur immobilisations | 480,00 | |
| 01/01/2026 | 404 | Fournisseurs d'immobilisations | | 2 880,00 |

### Amortissement annuel (800 €/an)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6812 | Dotations aux amort. — immo incorp. | 800,00 | |
| 31/12/2026 | 28051 | Amortissement des logiciels | | 800,00 |

> Les immobilisations **incorporelles** utilisent le compte **6812** (et non 6811 réservé aux corporelles). Durée maximale fiscale pour les logiciels : **3 ans** (parfois 1 an en déduction immédiate selon les règles fiscales).

---

## 15. Acquisition d'un véhicule de tourisme — TVA non déductible

### Contexte
Achat d'un véhicule de tourisme **18 000 € HT** (TVA 20 % = 3 600 €). La TVA sur les véhicules de tourisme est **totalement non déductible**.

### Acquisition — TVA incorporée dans le coût

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2182 | Matériel de transport | 21 600,00 | |
| 01/03/2026 | 404 | Fournisseurs d'immobilisations | | 21 600,00 |

> La TVA non déductible (3 600 €) est **incorporée dans la valeur brute** : le bien est inscrit à son coût TTC (21 600 €). Il sera amorti sur cette base plus élevée.

### Amortissement (linéaire 5 ans, base TTC = 21 600 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6811 | Dotations aux amortissements | 4 320,00 | |
| 31/12/2026 | 28182 | Amortissement du matériel de transport | | 4 320,00 |

> **Attention fiscale :** Pour les véhicules de tourisme, la base amortissable est **plafonnée fiscalement** à 30 000 € TTC (véhicule non polluant) ou 9 900 € TTC (véhicule émettant plus de 165 g CO2/km). L'excédent donne lieu à une réintégration fiscale extra-comptable.

---

## 16. Immobilisation financière — Titre de participation

### Contexte
Acquisition de **30 % du capital** d'une filiale pour **50 000 €**, payés par virement.

### Acquisition

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 261 | Titres de participation | 50 000,00 | |
| 01/03/2026 | 512 | Banque | | 50 000,00 |

> Les titres de participation ne s'amortissent **pas** (ils ne s'usent pas). En revanche, ils peuvent faire l'objet d'une **dépréciation** si leur valeur d'inventaire (quote-part des capitaux propres de la filiale) devient inférieure au coût d'acquisition.

### Dépréciation des titres (si valeur estimée tombe à 40 000 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6816 | Dotations aux dépréciations — immo fin. | 10 000,00 | |
| 31/12/2026 | 2961 | Dépréciation des titres de participation | | 10 000,00 |

---

## 17. Crédit-bail — Leasing

### Contexte
L'entreprise utilise une machine en **crédit-bail (leasing)** pour 4 ans. Loyer mensuel : **500 € HT** (TVA 20 %). En fin de contrat, option d'achat levée pour **1 000 € HT**.

> En comptabilité française (PCG), le crédit-bail n'est **pas inscrit à l'actif** pendant la durée du contrat (contrairement aux normes IFRS). Les loyers sont des **charges**.

### Écriture mensuelle — Loyer de crédit-bail

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 6122 | Redevances de crédit-bail | 500,00 | |
| 31/03/2026 | 44566 | TVA déductible | 100,00 | |
| 31/03/2026 | 401 | Fournisseur (société de leasing) | | 600,00 |

### Levée d'option d'achat en fin de contrat

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2030 | 2154 | Matériel industriel (valeur résiduelle) | 1 000,00 | |
| 01/01/2030 | 44562 | TVA déductible sur immobilisations | 200,00 | |
| 01/01/2030 | 404 | Fournisseurs d'immobilisations | | 1 200,00 |

> À la levée de l'option, le bien **entre au patrimoine** pour sa valeur résiduelle (1 000 €). Il sera amorti sur sa durée d'utilisation restante estimée. Une information en **annexe** sur les engagements de crédit-bail est obligatoire.

---

## Partie finale — Réconciliation du schéma simplifié

### Ce que dit le schéma simplifié

```
2xxx / 404    →  Acquisition du bien
681  / 28xx   →  Amortissement
```

### Ce qu'il regroupe et ce qu'il oublie

| Écriture simplifiée | Ce qu'elle regroupe | Ce qu'elle oublie |
|---|---|---|
| **2xxx / 404** | Achat corporel ou incorporel à crédit | TVA sur immo (44562), frais accessoires dans le coût, achat au comptant (512), immo incorporelle (6812 ≠ 6811), TVA non déductible (véhicule), prorata temporis |
| **681 / 28xx** | Dotation annuelle simple | Amortissement dégressif, composants, prorata 1re année, dépréciation (6816/29xx ≠ 681/28xx) |
| *(oubliée)* | — | **Cession (675/775)**, mise au rebut, crédit-bail (6122), immo financière (261), production interne (722) |

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 2051 | Logiciels | Actif |
| 2131 | Bâtiments | Actif |
| 2154 | Matériel industriel | Actif |
| 2182 | Matériel de transport | Actif |
| 2183 | Matériel de bureau et informatique | Actif |
| 261 | Titres de participation | Actif |
| 28051 | Amortissement des logiciels | Actif (-) |
| 28131 | Amortissement des bâtiments | Actif (-) |
| 28154 | Amortissement matériel industriel | Actif (-) |
| 29154 | Dépréciation matériel industriel | Actif (-) |
| 2961 | Dépréciation titres de participation | Actif (-) |
| 404 | Fournisseurs d'immobilisations | Passif |
| 44562 | TVA déductible sur immobilisations | Actif |
| 462 | Créances sur cession d'immobilisations | Actif |
| 512 | Banque | Actif |
| 6122 | Redevances de crédit-bail | Charge |
| 6811 | Dotations amort. — immo corporelles | Charge |
| 6812 | Dotations amort. — immo incorporelles | Charge |
| 6816 | Dotations aux dépréciations — immo | Charge |
| 675 | VNC des éléments d'actif cédés | Charge exceptionnelle |
| 722 | Production immobilisée | Produit |
| 775 | Produits de cession d'éléments d'actif | Produit exceptionnel |
| 7816 | Reprises sur dépréciations — immo | Produit |

---

## Points clés à retenir

- **Activer vs charger :** Un bien durable (> 1 exercice, > 500 € HT en pratique) s'active en 2xxx. En dessous, on peut passer directement en charge (606/615…).
- **404 ≠ 401 :** Les fournisseurs d'immobilisations ont leur propre compte. La TVA associée va en **44562** (pas 44566).
- **28xx ≠ 29xx :** Le 28xx est l'amortissement (usure normale, irréversible). Le 29xx est la dépréciation (perte conjoncturelle, réversible).
- **6811 ≠ 6812 ≠ 6816 :** Amortissements corporels, incorporels et dépréciations ont chacun leur compte de charge.
- **675 / 775 :** La cession génère toujours deux mouvements — sortie du bien (675 + solde 28xx + solde 2xxx) ET constatation du produit (775). Les omettre laisse le bilan avec des biens fantômes.
- **Prorata temporis :** Obligatoire l'année d'acquisition et l'année de sortie. Le plan déborde souvent sur n+1 exercices.
- **Crédit-bail :** Les loyers sont des charges (6122), le bien n'est pas au bilan jusqu'à la levée de l'option. Une information en annexe est obligatoire.
- **Composants :** Obligatoire dès que des parties d'un bien ont des durées de vie significativement différentes (bâtiments notamment).
- **Véhicule de tourisme :** TVA totalement non déductible → incorporée dans la valeur brute → base d'amortissement plus élevée.
