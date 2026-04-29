# Investissements et Amortissements — SYSCOHADA

> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 21x | Immobilisations incorporelles |
| 22x–24x | Immobilisations corporelles (terrains, bâtiments, matériels) |
| 25x–27x | Immobilisations financières |
| 252 | Avances et acomptes sur immobilisations corporelles |
| 481 / 4812 | Fournisseurs d'investissements |
| 4451 | TVA récupérable sur immobilisations |
| 72x | Production immobilisée |
| 681 | Dotations aux amortissements d'exploitation |
| 28x | Amortissements des immobilisations |
| 851 | Dotations HAO aux provisions réglementées |
| 861 | Reprises HAO de provisions réglementées |
| 151 | Amortissements dérogatoires |
| 152 | Plus-values de cession à réinvestir |
| 811/812 | Valeur comptable des cessions d'immob. HAO |
| 821/822 | Produits des cessions d'immobilisations HAO |
| 485 | Créances sur cessions d'immobilisations |

---

## 1. Classification des immobilisations

| Catégorie | Comptes | Exemples |
|-----------|---------|---------|
| Incorporelles | 21x | Frais de développement, brevets, logiciels, fonds commercial, droits au bail |
| Corporelles | 22x–24x | Terrains (221/222/223), bâtiments (23x), matériels et outillages (24x) |
| Financières | 25x–27x | Titres de participation, titres immobilisés, prêts, dépôts et cautionnements |

---

## 2. Entrée de l'immobilisation

### 2.1 Coût d'entrée

Le coût comprend :
- Prix d'achat net de remises et d'escomptes
- Frais accessoires (transport, assurance, droits de douane, commissions, honoraires, droits d'enregistrement, montage et mise en route)
- Estimation initiale des coûts de démantèlement (si obligation de l'entité)
- Coûts d'emprunt pour actifs qualifiés jusqu'à leur réception définitive

> Coût **HT** si TVA récupérable, **TTC** sinon.

### 2.2 Acquisition auprès d'un tiers

**Cas 1 — Achat sans acompte :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2451 | Matériel automobile (coût HT + frais) | 1 200 000 | |
| 4451 | TVA récupérable sur immobilisations (20%) | 240 000 | |
| 481 | Fournisseurs d'investissements | | 1 440 000 |

**Cas 2 — Achat précédé d'un acompte :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 252 | Avances et acomptes sur immobilisations | 500 000 | |
| 521 | Banque | | 500 000 |

_Réception facture définitive :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2443 | Matériel informatique (valeur totale HT) | 2 000 000 | |
| 4451 | TVA récupérable sur immobilisations | 200 000 | |
| 252 | Avances versées (soldé) | | 500 000 |
| 481 | Fournisseurs d'investissements (solde dû) | | 1 700 000 |

### 2.3 Production immobilisée — compte 72x

En cours de production (N) : dépenses en **219/229/239/249** (immobilisations en cours) par le crédit de **72 Production immobilisée**. À l'achèvement : transfert vers le compte d'immobilisation définitif.

**En cours d'exercice N :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 239 | Bâtiments en cours de construction | 900 000 | |
| 721 | Production immobilisée — immob. corporelles | | 900 000 |

**À l'achèvement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 232 | Bâtiments (valeur finale) | 1 080 000 | |
| 4451 | TVA récupérable sur immobilisations | 216 000 | |
| 239 | Bâtiments en cours (soldé) | | 900 000 |
| 721 | Production immobilisée (complément N+1) | | 180 000 |
| 4434 | TVA facturée sur production livrée à soi-même | | 216 000 |

### 2.4 Acquisition à titre gratuit

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 2xx | Immobilisation (valeur actuelle estimée) | 500 000 | |
| 148 | Autres subventions d'investissement | | 500 000 |

---

## 3. Amortissements

### 3.1 Principes généraux

Le SYSCOHADA préconise **l'amortissement indirect** :
- Dotation → débit **681x** (charge)
- Contrepartie → crédit **28x** (solde créditeur, en soustraction à l'actif)

**Écriture annuelle de dotation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6813 | Dotations aux amortissements des immob. corp. | 180 000 | |
| 2845 | Amortissements du matériel de transport | | 180 000 |

> VNC (Valeur Nette Comptable) = Valeur brute − Amortissements cumulés.

### 3.2 Amortissement linéaire

**Taux** = 1 / durée d'utilité. **Annuité** = base amortissable × taux.
**Prorata temporis** pour la première et dernière annuité si acquisition en cours d'année.

**Exemple — Matériel de transport : 1 200 000 HT, durée 5 ans, taux 20%**
(acquisition mise en service le 01/04/N = 9 mois)

| Date | Base | Taux | Annuité | Amort. cumulés | VNC |
|------|------|------|---------|----------------|-----|
| 31/12/N | 1 200 000 | 20% | 180 000 (9/12) | 180 000 | 1 020 000 |
| 31/12/N+1 | 1 200 000 | 20% | 240 000 | 420 000 | 780 000 |
| 31/12/N+2 | 1 200 000 | 20% | 240 000 | 660 000 | 540 000 |
| 31/12/N+3 | 1 200 000 | 20% | 240 000 | 900 000 | 300 000 |
| 31/12/N+4 | 1 200 000 | 20% | 240 000 | 1 140 000 | 60 000 |
| 31/12/N+5 | 1 200 000 | 20% | 60 000 (3/12) | 1 200 000 | 0 |

### 3.3 Amortissement dégressif à taux décroissant — méthode SOFTY

**Sum Of The Year's Digits** : taux décroissant (TD) = nombre d'années restant / somme des rangs.
Pour 5 ans : somme = 1+2+3+4+5 = 15. Année 1 = 5/15, année 2 = 4/15, etc.

**Formule générale** : Annuité p = 2V(n+1-p) / n(n+1), où V = base amortissable, n = durée, p = rang.

> Aucun prorata temporis pour ce mode.

**Exemple — Machine-outil : coût 550 000, valeur résiduelle 50 000, durée 5 ans**
Base amortissable = 500 000. Somme des rangs = 15.

| Date | Base | TD | Annuité | Amort. cumulés | VNC |
|------|------|----|---------|----------------|-----|
| 31/12/N | 500 000 | 5/15 | 166 667 | 166 667 | 383 333 |
| 31/12/N+1 | 500 000 | 4/15 | 133 333 | 300 000 | 250 000 |
| 31/12/N+2 | 500 000 | 3/15 | 100 000 | 400 000 | 150 000 |
| 31/12/N+3 | 500 000 | 2/15 | 66 667 | 466 667 | 83 333 |
| 31/12/N+4 | 500 000 | 1/15 | 33 333 | 500 000 | 50 000 |

### 3.4 Amortissement par unités d'œuvre

Annuité = base amortissable × (unités consommées / total unités prévues). Aucun prorata temporis.

**Exemple — Machine-outil : base 500 000, total 750 000 unités prévues**

| Exercice | Base | Unités consommées | Taux | Annuité | Amort. cumulés | VNC |
|----------|------|--------------------|------|---------|----------------|-----|
| N | 500 000 | 150 000 | 150/750 | 100 000 | 100 000 | 450 000 |
| N+1 | 500 000 | 250 000 | 250/750 | 166 667 | 266 667 | 283 333 |
| N+2 | 500 000 | 250 000 | 250/750 | 166 667 | 433 334 | 116 666 |
| N+3 | 500 000 | 50 000 | 50/750 | 33 333 | 466 667 | 83 333 |
| N+4 | 500 000 | 50 000 | 50/750 | 33 333 | 500 000 | 50 000 |

### 3.5 Amortissements dérogatoires — comptes 851 / 151

Quand la dotation **fiscale** dépasse la dotation **économique** (normale) → différence enregistrée en provision réglementée.

| Sens | Écriture |
|------|---------|
| Dotation économique | 6813 / 28x (amortissement normal) |
| Excédent fiscal (dérogatoire) | 851 (dotation HAO) / 151 (provision réglementée) |
| Reprise (fiscal < économique) | 151 / 861 (reprise HAO) |

**Exercice N — Dotation économique (annuité 150 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6813 | Dotations amortissements exploitation | 150 000 | |
| 284x | Amortissements du bien | | 150 000 |

**Exercice N — Part dérogatoire (excédent fiscal 90 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 851 | Dotations HAO aux provisions réglementées | 90 000 | |
| 151 | Amortissements dérogatoires (excédent fiscal) | | 90 000 |

**Exercice N+2 — Reprise dérogatoire (fiscal < économique) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 151 | Amortissements dérogatoires (reprise partielle) | 42 000 | |
| 861 | Reprises HAO de provisions réglementées | | 42 000 |

---

## 4. Décomptabilisation (sortie) de l'immobilisation

### 4.1 Mise au rebut (aucune contrepartie)

**Étape 1 — Amortissement complémentaire (prorata jusqu'à la date) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6813 | Dotations aux amortissements (prorata cession) | 50 000 | |
| 284x | Amortissements du bien | | 50 000 |

**Étape 2 — Sortie de l'immobilisation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 812 | Valeur comptable des cessions d'immob. corp. (VNC) | 200 000 | |
| 284x | Amortissements cumulés | 800 000 | |
| 2451 | Matériel automobile (valeur brute d'origine) | | 1 000 000 |

> Si VNC = 0 (bien totalement amorti) → le compte 812 n'est pas débité. Aucune perte.

### 4.2 Vente de l'immobilisation

**Étape 1 — Facturation du prix de cession :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4851 | Créances sur cessions d'immobilisations (TTC) | 1 326 000 | |
| 822 | Produits des cessions d'immob. corporelles (HT) | | 1 105 000 |
| 4431 | TVA facturée sur cession | | 221 000 |

**Étape 2 — Dotation complémentaire (01/01 à date de cession) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6813 | Dotations aux amortissements (9 mois) | 135 000 | |
| 2845 | Amortissements matériel de transport | | 135 000 |

**Étape 3 — Sortie de l'immobilisation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 812 | Valeur comptable des cessions d'immob. corp. | 705 000 | |
| 2845 | Amortissements cumulés (180+180+135) | 495 000 | |
| 2451 | Matériel automobile (valeur brute) | | 1 200 000 |

**Étape 4 — Encaissement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | 1 326 000 | |
| 4851 | Créances sur cessions d'immobilisations | | 1 326 000 |

> **Plus-value** = 1 105 000 (822) − 705 000 (812) = **400 000**. Elle est déterminée par comparaison des soldes 82 et 81, non directement dans les écritures.

### 4.3 Plus-value de cession à réinvestir — compte 152

Si la législation exonère la plus-value sous condition de réinvestissement, une provision réglementée est constituée.

**Constitution de la provision :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 851 | Dotations HAO aux provisions réglementées | 400 000 | |
| 152 | Plus-values de cession à réinvestir | | 400 000 |

**Reprise au rythme des amortissements du bien de remplacement (25% × 400 000) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 152 | Plus-values de cession à réinvestir (reprise annuelle) | 100 000 | |
| 861 | Reprises HAO de provisions réglementées | | 100 000 |

### 4.4 Échange d'immobilisation avec soulte

Deux opérations séparées : **cession** de l'ancien bien (traitement comme une vente) + **acquisition** du nouveau bien (prix de reprise + soulte).

> L'escompte obtenu sur l'immobilisation vient en déduction du coût d'acquisition, pas en 773.

---

## 5. Récapitulatif des comptes HAO

| Opération | Charge HAO | Produit HAO |
|-----------|-----------|------------|
| Cession d'immob. incorporelle | 811 | 821 |
| Cession d'immob. corporelle | 812 | 822 |
| Cession d'immob. financière | 816 | 826 |
| Provisions réglementées (dérogatoire, PV réinvestir) | 851 | 861 |

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
