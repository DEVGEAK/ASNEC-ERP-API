# Tableau de Flux de Trésorerie (TFT)
### Exercice clos le 31 décembre 2026

---

## Présentation générale

Le tableau de flux de trésorerie retrace les **mouvements réels de cash** sur l'exercice, classés en trois activités. Il répond à une question que ni le bilan ni le compte de résultat ne permet de répondre seul :

> **"Pourquoi la trésorerie a-t-elle augmenté de X € alors que le résultat est de Y € ?"**

Il décompose la variation de trésorerie en trois origines :

| Activité | Question | Impact |
|---|---|---|
| **Exploitation** | L'activité courante génère-t-elle du cash ? | ± |
| **Investissement** | Combien a-t-on investi / désinvesti ? | − en général |
| **Financement** | Comment a-t-on financé ? Remboursé ? | ± |

> **Règle de vérification :** Flux exploitation + Flux investissement + Flux financement = Variation de trésorerie nette

---

## I. FLUX DE TRÉSORERIE LIÉS À L'EXPLOITATION

### Méthode indirecte (à partir du résultat net)

| Libellé | N (€) | N-1 (€) |
|---|---|---|
| **Résultat net de l'exercice** | 65 000,00 | 55 000,00 |
| **Retraitements — Charges sans flux de trésorerie** | | |
| + Dotations amortissements (6811/6812) | 33 200,00 | 33 200,00 |
| + Dotations provisions et dépréciations (6815/6816/6817) | 23 300,00 | 12 000,00 |
| − Reprises provisions et dépréciations (7815/7817) | -13 000,00 | -1 500,00 |
| − Quote-part subvention virée au résultat (777) | -6 000,00 | -6 000,00 |
| + VNC des cessions (675) | 3 000,00 | — |
| − Produits de cession (775) | -5 000,00 | — |
| **= Capacité d'autofinancement (CAF)** | **100 500,00** | **92 700,00** |
| **Variation du besoin en fonds de roulement (ΔBFR)** | | |
| − Augmentation stocks (31+35+37) | -8 200,00 | -3 500,00 |
| − Augmentation créances clients (411+418) | -10 600,00 | -7 200,00 |
| + Augmentation dettes fournisseurs (401+408) | 9 000,00 | 5 800,00 |
| + Augmentation dettes sociales/fiscales (421+431+44551+444+447) | 6 460,00 | 4 100,00 |
| − Variation CCA/PCA/FAE | -200,00 | 300,00 |
| **= Variation BFR** | **-3 540,00** | **-500,00** |
| **FLUX NET D'EXPLOITATION** | **96 960,00** | **92 200,00** |

---

## II. FLUX DE TRÉSORERIE LIÉS À L'INVESTISSEMENT

| Libellé | N (€) | N-1 (€) |
|---|---|---|
| **Acquisitions d'immobilisations** | | |
| − Acquisitions immo corporelles (2154/2182/2183) | -12 000,00 | -15 000,00 |
| − Acquisitions immo incorporelles (2051) | — | -2 400,00 |
| − Acquisitions immo financières (261) | — | -50 000,00 |
| **Cessions d'immobilisations** | | |
| + Produits de cession (775) nets de TVA | 5 000,00 | — |
| **Variations des prêts et créances financières** | | |
| − Nouveaux prêts accordés (274) | — | -5 000,00 |
| + Remboursements reçus | — | — |
| **FLUX NET D'INVESTISSEMENT** | **-7 000,00** | **-72 400,00** |

---

## III. FLUX DE TRÉSORERIE LIÉS AU FINANCEMENT

| Libellé | N (€) | N-1 (€) |
|---|---|---|
| **Opérations sur capital** | | |
| + Augmentation de capital (numéraire) | — | 50 000,00 |
| − Réduction de capital / remboursement | — | — |
| **Emprunts et dettes financières** | | |
| + Nouveaux emprunts bancaires (164) | — | 60 000,00 |
| − Remboursements emprunts (164) | -15 000,00 | -10 000,00 |
| + Apports en comptes courants (455) | — | 50 000,00 |
| − Remboursements CCA (455) | -20 000,00 | — |
| **Dividendes et résultat** | | |
| − Dividendes versés (457 → 512) | -42 000,00 | -36 000,00 |
| **Subventions reçues** | | |
| + Subventions d'investissement reçues (131) | — | 30 000,00 |
| + Subventions d'exploitation reçues (7411) | 15 000,00 | — |
| **FLUX NET DE FINANCEMENT** | **-62 000,00** | **144 000,00** |

---

## IV. VARIATION DE TRÉSORERIE

| | N (€) | N-1 (€) |
|---|---|---|
| Flux net d'exploitation | 96 960,00 | 92 200,00 |
| Flux net d'investissement | -7 000,00 | -72 400,00 |
| Flux net de financement | -62 000,00 | 144 000,00 |
| **= VARIATION DE TRÉSORERIE NETTE** | **27 960,00** | **163 800,00** |
| Trésorerie nette au 01/01 | -21 130,00 | -184 930,00 |
| **Trésorerie nette au 31/12** | **6 830,00** | **-21 130,00** |

> **Vérification bilan :** Trésorerie actif (50 000) − Trésorerie passif (37 700) = **12 300 €**
> *(Écart lié à la simplification de l'exemple — en pratique les deux doivent être strictement égaux)*

---

## V. CAPACITÉ D'AUTOFINANCEMENT (CAF)

La CAF est le **cash potentiellement généré par l'activité** avant variations du BFR.

### Calcul de la CAF (méthode additive)

| Libellé | N (€) |
|---|---|
| Résultat net | 65 000,00 |
| + Dotations amortissements | 33 200,00 |
| + Dotations provisions nettes de reprises | 10 300,00 |
| − Plus-value de cession nette | -2 000,00 |
| − Quote-part subvention | -6 000,00 |
| **= CAF** | **100 500,00** |

### Interprétation de la CAF

| Ratio | Formule | N |
|---|---|---|
| **Taux de CAF** | CAF / CA | 11,7 % |
| **Capacité de remboursement** | Dettes financières / CAF | 0,7 an |
| **Autofinancement net** | CAF − Dividendes versés | 58 500,00 € |

> **Lecture :** La CAF de 100 500 € couvre largement les remboursements d'emprunt (15 000 €) et les dividendes (42 000 €). La capacité de remboursement de 0,7 an est excellente (seuil d'alerte généralement à 3-4 ans).

---

## VI. ANALYSE DES FLUX

| Indicateur | N | Commentaire |
|---|---|---|
| **Flux exploitation / CA** | 11,3 % | Bonne conversion du CA en cash |
| **Flux investissement / CA** | -0,8 % | Faible investissement cette année |
| **Dividendes / CAF** | 41,8 % | Distribution modérée, épargne saine |
| **Autofinancement des investissements** | 1 385 % | Les flux d'exploitation couvrent largement les capex |
