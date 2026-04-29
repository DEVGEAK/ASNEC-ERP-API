# Cycle de Vente — SYSCOHADA

> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 701–707 | Ventes (produits, services, travaux, accessoires) |
| 4111 | Clients |
| 4431 | TVA facturée sur ventes |
| 4432 | TVA facturée sur prestations de services |
| 4433 | TVA facturée sur travaux BTP |
| 673 | Escomptes accordés (charge financière) |
| 477 | Produits constatés d'avance |
| 4181 | Clients, factures à établir |
| 812 | Valeur comptable des cessions d'immob. corporelles |
| 822 | Produits des cessions d'immobilisations corporelles |
| 485 | Créances sur cessions d'immobilisations |

---

## 1. Ventes de biens

Les ventes sont enregistrées au **crédit des comptes de produits (classe 7)** et au **débit du compte client 4111**. Montant HT ; TVA collectée isolée en 4431. La contrepartie client est systématiquement le compte **4111 Clients**.

### 1.1 Ventes de marchandises — compte 701

Ventes de biens achetés et revendus sans transformation. Crédité dès l'émission de la facture, indépendamment de l'encaissement.

**Étape 1 — Émission de la facture**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients (TTC) | 1 320 | |
| 701x | Ventes de marchandises (HT) | | 1 200 |
| 4431 | TVA facturée sur ventes (10%) | | 120 |

**Étape 2 — Encaissement client (par banque)**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | 1 320 | |
| 4111 | Clients | | 1 320 |

**Étape 3 — Sortie de stock (inventaire intermittent, fin d'exercice)**

_Annulation stock initial :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6031 | Variation de stocks marchandises | 200 | |
| 311 | Marchandises — stock début d'exercice | | 200 |

_Constatation stock final :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 311 | Marchandises — stock fin d'exercice | 150 | |
| 6031 | Variation de stocks marchandises | | 150 |

> Variation nette = -50 (déstockage) : le 6031 est débiteur net de 50 → augmente les charges.

### 1.2 Ventes de produits finis — compte 702

Ventes de biens fabriqués par l'entité. La variation de stock utilise le compte **736** (classe 7 = produit), non une charge.

**Étape 1 — Facture**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients (TTC) | 2 200 | |
| 702x | Ventes de produits finis (HT) | | 2 000 |
| 4431 | TVA facturée sur ventes (10%) | | 200 |

**Étape 3 — Régularisation stock produits finis (fin d'exercice)**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 736 | Variation stocks produits finis — annulation SI | 500 | |
| 36 | Produits finis — stock début | | 500 |
| 36 | Produits finis — stock fin d'exercice | 380 | |
| 736 | Variation stocks produits finis — SF | | 380 |

> Si SF < SI : déstockage → 736 débiteur net (soustraction de produits). Si SF > SI : stockage → 736 créditeur net (produit supplémentaire).

### 1.3 Ventes de produits intermédiaires et résiduels — comptes 703 et 704

- **703** : Demi-produits, semi-finis vendus avant transformation finale.
- **704** : Chutes, déchets, rebuts ayant une valeur marchande.
- Stocks : compte **37**. Variation : **737**.

### 1.4 Ventes de travaux — compte 705

Chiffre d'affaires des entreprises BTP (construction, rénovation, terrassement, génie civil).

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients (TTC) | 5 500 | |
| 705x | Ventes de travaux (HT) | | 5 000 |
| 4431 | TVA facturée sur travaux (10%) | | 500 |

### 1.5 Ventes de services — compte 706

Prestations constituant l'activité principale (conseils, formations, études, maintenance...).

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients (TTC) | 1 100 | |
| 706x | Ventes de services (HT) | | 1 000 |
| 4431 | TVA facturée sur prestations (10%) | | 100 |

> Pas de compte de stock pour les services. Services en cours non facturés → compte **35**.

### 1.6 Produits et services accessoires — compte 707

Sous-comptes :
- **7071** : Ports et emballages facturés
- **7073** : Locations
- **7074** : Bonis sur reprises d'emballages
- **7078** : Autres produits accessoires

---

## 2. Éléments soustractifs de la facture

Enregistrés séparément uniquement sur **facture d'avoir**. Sur facture initiale (DOIT), ils réduisent directement le montant net sans écriture séparée.

### 2.1 Retours sur ventes

Contre-passation exacte de l'écriture de vente initiale.

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 701x | Ventes de marchandises (annulation HT) | 200 | |
| 4431 | TVA facturée (annulation) | 20 | |
| 4111 | Clients (avoir à accorder) | | 220 |

### 2.2 Réductions commerciales (RRR) accordées

Le SYSCOHADA ne prévoit pas de comptes spécifiques de RRR accordés chez le vendeur. Les réductions sont **toujours contre-passées directement au débit du compte de vente concerné**.

**Remise sur vente précise :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 701x | Ventes de marchandises (remise) | 50 | |
| 4431 | TVA facturée (annulation) | 5 | |
| 4111 | Clients | | 55 |

**Ristourne promise en fin d'exercice (charge à payer) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 701x | Ventes de marchandises (ristourne à accorder) | 200 | |
| 4435 | TVA sur factures à établir | 20 | |
| 4198 | R.R.R. et autres avoirs à accorder aux clients | | 220 |

> Le compte 4198 est soldé à l'émission effective de la facture d'avoir en N+1 : débit 4198 / crédit 4111.

### 2.3 Escomptes de règlement accordés — compte 673

Réduction financière pour règlement anticipé. Enregistré **uniquement lors du règlement effectif**. La TVA est recalculée sur la base nette après escompte.

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque (net reçu) | 1 078 | |
| 673 | Escomptes accordés (2% de 1 000) | 20 | |
| 4431 | TVA facturée (recalculée sur escompte) | 2 | |
| 4111 | Clients (soldé) | | 1 100 |

> Escompte accordé = **charge financière (673)** pour le vendeur / **produit financier (773)** pour le client.

---

## 3. Éléments additifs de la facture

### 3.1 Ports et emballages facturés — compte 7071

Frais de port avancés par le vendeur et refacturés au client. Enregistrés en **7071** (produit accessoire), même si le transport a été enregistré en 61 (**principe de non-compensation**).

### 3.2 Emballages consignés — compte 4194

| Opération | Débit | Crédit |
|-----------|-------|--------|
| Facturation avec consignation | 4111 (TTC + consignation) | 701x + 4431 + 4194 |
| Retour emballage (avec boni) | 4194 (brut) | 7074 (boni) + 4111 (net remboursé) |
| Non-retour (vendu) | 4194 | 7074 |

---

## 4. TVA sur ventes

### 4.1 TVA facturée sur ventes — compte 4431

Dette envers l'administration fiscale, pas un produit. Comptes spécifiques :
- **4431** : TVA sur ventes de biens
- **4432** : TVA sur prestations de services
- **4433** : TVA sur travaux BTP
- **4434** : TVA sur production livrée à soi-même

**Centralisation TVA en fin de période :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4431 | TVA facturée sur ventes | 35 | |
| 4432 | TVA facturée sur prestations | 19 | |
| 4441 | État, TVA due (total collecté) | | 60 |
| 4441 | État, TVA due | 44 | |
| 4451 | TVA récupérable sur immobilisations | | 15 |
| 4452 | TVA récupérable sur achats | | 18 |
| 4453 | TVA récupérable sur transport | | 11 |

> Solde TVA à payer = 60 - 44 = 16. Si TVA récupérable > TVA collectée → solde débiteur de 4441 viré au compte **4449 Crédit de TVA à reporter**.

---

## 5. Régularisations périodiques liées aux ventes

### 5.1 Produits constatés d'avance — compte 477

Neutraliser en fin d'exercice la partie des produits enregistrés qui se rapporte à l'exercice suivant.

**Au 31/12/N — Constatation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 706x | Ventes de services (partie N+1) | 9 | |
| 7713 | Intérêts sur créances (partie N+1) | 4 | |
| 477 | Produits constatés d'avance | | 13 |

**Au 01/01/N+1 — Contre-passation :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 477 | Produits constatés d'avance (reprise) | 13 | |
| 706x | Ventes de services | | 9 |
| 7713 | Intérêts sur créances | | 4 |

### 5.2 Produits à recevoir — compte 4181 / 4186

Produits certains rattachés à l'exercice mais non encore comptabilisés (ventes livrées mais non facturées, intérêts courus, ristournes promises, subventions attribuées).

**Vente livrée, facture non encore émise :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4181 | Clients, factures à établir | 44 | |
| 702x | Ventes de produits finis (HT) | | 40 |
| 4435 | TVA sur factures à établir (10%) | | 4 |

---

## 6. Cession d'immobilisations

Logique en **deux temps** : sortir la VNC (compte 812) + constater le produit de cession (compte 822).

**Étape 1 — Sortie de l'immobilisation**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 812 | Valeur comptable des cessions d'immob. corp. (VNC) | 700 | |
| 2845 | Amortissements cumulés mat. transport | 500 | |
| 2451 | Matériel automobile (valeur brute) | | 1 200 |

**Étape 2 — Constatation du produit de cession**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4851 | Créances sur cessions d'immobilisations (TTC) | 990 | |
| 822 | Produits de cession des immob. corporelles (HT) | | 900 |
| 4431 | TVA facturée sur cession (10%) | | 90 |

**Étape 3 — Encaissement**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | 990 | |
| 4851 | Créances sur cessions d'immobilisations | | 990 |

> Résultat de cession = 900 (produit) - 700 (VNC) = **plus-value de 200**.
> Comptes HAO : 811/821 pour les incorporelles, 812/822 pour les corporelles.

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
