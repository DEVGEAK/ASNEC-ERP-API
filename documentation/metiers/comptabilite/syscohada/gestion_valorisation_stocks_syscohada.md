# Gestion et Valorisation des Stocks — SYSCOHADA

> Évaluation · Méthodes · Inventaire permanent · Dépréciations
> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 311 | Marchandises |
| 321 | Matières premières |
| 33 | Autres approvisionnements |
| 34 | Produits en cours |
| 35 | Services en cours |
| 36 | Produits finis |
| 37 | Produits intermédiaires et résiduels |
| 38 | Emballages |
| 381 | Marchandises en cours de route / en consignation / en dépôt |
| 6031 | Variation de stocks de marchandises |
| 6032 | Variation de stocks de matières premières |
| 6033 | Variation de stocks autres approvisionnements |
| 6038 | Variation de stocks d'emballages |
| 734 | Variation de stocks produits en cours |
| 735 | Variation de stocks services en cours |
| 736 | Variation de stocks produits finis |
| 737 | Variation de stocks produits intermédiaires/résiduels |
| 6593 | Charges pour dépréciations sur stocks |
| 391–398 | Dépréciations des stocks |
| 7593 | Reprises de charges pour dépréciations sur stocks |

---

## 1. Classification des stocks

| Compte | Libellé | Obligation de stockage |
|--------|---------|------------------------|
| 31 | Marchandises (achat 601 / vente 701) | **Obligatoire** |
| 32 | Matières premières (achat 602) | **Obligatoire** |
| 33 | Autres approvisionnements (achat 604 si stocké) | **Optionnel** (choix de l'entité) |
| 34 | Produits en cours (variation 734) | — |
| 35 | Services en cours (variation 735) | — |
| 36 | Produits finis (variation 736) | — |
| 37 | Produits intermédiaires et résiduels (variation 737) | — |
| 38 | Emballages (variation 6038) | — |
| 381 | Stocks en cours de route | Bien facturé, non encore livré |

---

## 2. Méthodes de valorisation des stocks

Le SYSCOHADA autorise **deux méthodes** de sortie (Art. 44 AUDCIF) :

| Méthode | Description | Quand utiliser |
|---------|-------------|----------------|
| **PEPS / FIFO** | Premier Entré, Premier Sorti — sorties au coût le plus ancien | Inventaire intermittent ou permanent |
| **CMUP fin de période** | Coût Moyen Unitaire Pondéré calculé en fin d'exercice | Inventaire intermittent |
| **CMUP après chaque entrée** | CMUP recalculé à chaque achat | Inventaire permanent |

> Le choix de la méthode est une **option comptable** soumise au principe de permanence des méthodes.

---

## 3. Valorisation au coût de production (produits finis)

### Éléments inclus et exclus

| Inclus ✅ | Exclus ❌ |
|-----------|----------|
| Matières premières | Frais d'administration générale |
| Main d'œuvre directe | Frais de stockage des produits finis |
| Frais généraux variables de production | Coûts de distribution |
| Frais généraux fixes × coeff. d'imputation rationnelle | Coûts de sous-activité |

**Coefficient d'imputation rationnelle** = production réelle / production normale

**Coût de sous-activité** = charges fixes × (1 − coefficient) → enregistré en charge de période

**Exemple — Produit P1 : 4 000 unités produites / capacité normale 5 000**

| Élément de coût | Montant | Observation |
|-----------------|---------|-------------|
| Matières premières | 3 500 000 | Coût direct |
| Main d'œuvre directe | 2 200 000 | Coût direct |
| Frais généraux variables | 1 500 000 | Inclus 100% |
| Frais généraux fixes × 80% | 800 000 | 1 000 000 × (4 000/5 000) |
| **Coût total de production** | **8 000 000** | Base de valorisation |
| Frais d'admin. générale | 500 000 | **EXCLUS** — charge de période |
| Frais de stockage | 100 000 | **EXCLUS** — charge de période |
| Coût sous-activité | 200 000 | 1 000 000 × 20% — charge de période |

Coût unitaire = 8 000 000 / 4 000 = **2 000 F**. Stock final (1 000 unités) = **2 000 000 F**.

**31/12/N — Régularisation du stock de produits finis :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 736 | Variation de stocks produits finis (annulation SI) | 2 750 000 | |
| 36 | Stocks de produits finis — stock début | | 2 750 000 |
| 36 | Stocks de produits finis — stock fin | 2 000 000 | |
| 736 | Variation de stocks produits finis (SF) | | 2 000 000 |

---

## 4. Inventaire intermittent

Régularisation uniquement **en fin d'exercice** sur la base d'un inventaire physique. Pas de mouvement des comptes 3x en cours d'exercice.

**Cas 1 — Stockage de marchandises (SI=10 000, SF=11 000, variation=+1 000)**

_Méthode en 2 écritures séparées :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6031 | Variation de stocks marchandises (annulation SI) | 10 000 | |
| 311 | Marchandises — stock début d'exercice | | 10 000 |
| 311 | Marchandises — stock fin d'exercice | 11 000 | |
| 6031 | Variation de stocks marchandises (constatation SF) | | 11 000 |

_Méthode en 1 seule écriture (variation nette +1 000) :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 311 | Marchandises (ajustement variation nette +1 000) | 1 000 | |
| 6031 | Variation de stocks marchandises | | 1 000 |

**Cas 2 — Déstockage de matières premières (SI=8 000, SF=6 500, variation=−1 500)**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6032 | Variation de stocks matières premières (SI) | 8 000 | |
| 321 | Matières premières — stock début | | 8 000 |
| 321 | Matières premières — stock fin | 6 500 | |
| 6032 | Variation de stocks matières premières (SF) | | 6 500 |

> **Déstockage** : compte 6032 débiteur net de 1 500 → augmentation des charges.

**Interprétation des soldes des comptes 603x :**

| Sens du solde | Type | Impact résultat |
|--------------|------|-----------------|
| Créditeur net | Stockage (SF > SI) | Soustraction de charges |
| Débiteur net | Déstockage (SF < SI) | Augmentation de charges |

---

## 5. Inventaire permanent

Chaque **entrée** et chaque **sortie** de stock est enregistrée au moment où elle se produit.

> Le SYSCOHADA maintient les comptes d'achats (601, 602...) même en inventaire permanent : les achats restent en 60x et les mouvements de stock sont enregistrés séparément via 603x/73x.

### Exemple CMUP recalculé

**Stock initial : 3 820 kg à 800 F = 3 056 000 F**

| Date | Opération | Qté | CMUP | Valeur | Stock (kg) | Valeur stock |
|------|-----------|-----|------|--------|------------|--------------|
| 01/01 | Stock initial | 3 820 | 800 | — | 3 820 | 3 056 000 |
| 05/01 | Vente 80 kg | -80 | 800 | -64 000 | 3 740 | 2 992 000 |
| 07/01 | Achat 820 kg (513 300+31 500) | +820 | — | +544 800 | 4 560 | 3 536 800 |
| 07/01 | Nouveau CMUP 2 | — | 775,614 | — | 4 560 | 3 536 800 |
| 08/01 | Vente 4 041 kg | -4 041 | 775,614 | -3 134 519 | 519 | 402 281 |

> **CMUP2** = (2 992 000 + 544 800) / (3 740 + 820) = 3 536 800 / 4 560 = **775,614 F/kg**. Le CMUP est recalculé après CHAQUE entrée.

**05/01/N — Vente et sortie de stock (80 kg à CMUP1 = 800)**

_Facturation :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 571 | Caisse (93 000 - escompte 1 860) | 91 140 | |
| 673 | Escomptes accordés (93 000 × 2%) | 1 860 | |
| 7011 | Ventes de marchandises | | 93 000 |

_Sortie de stock (inventaire permanent) :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6031 | Variation de stocks marchandises (sortie 80 kg × 800) | 64 000 | |
| 311 | Stocks de marchandises | | 64 000 |

**07/01/N — Achat et entrée en stock (820 kg)**

_Achat :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6011 | Achats de marchandises (513 300 HT) | 513 300 | |
| 6015 | Frais sur achats — transports (31 500) | 31 500 | |
| 4011 | Fournisseurs | | 544 800 |

_Entrée en stock :_

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 311 | Stocks de marchandises (entrée 820 kg = 544 800) | 544 800 | |
| 6031 | Variation de stocks marchandises | | 544 800 |

**Achat avec emballages consignés :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6011 | Achats de marchandises net commercial | 114 000 | |
| 4094 | Fournisseurs — créances pour emballages à rendre | 28 000 | |
| 773 | Escomptes obtenus (114 000 × 2%) | | 2 280 |
| 4011 | Fournisseurs | | 139 720 |

> L'escompte de règlement (773) n'est **pas intégré dans le coût d'entrée du stock**. Seul le montant HT net commercial constitue le coût d'achat.

**Écart d'inventaire (stock théorique 629 kg, réel 625 kg — manquant 4 kg) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6031 | Variation de stocks marchandises (manquant 4 kg × 811,42) | 3 246 | |
| 311 | Stocks de marchandises (ajustement au réel) | | 3 246 |

> En cas d'excédent : écriture inversée — débit 311 / crédit 6031.

---

## 6. Dépréciation des stocks

Un stock doit être déprécié quand sa **valeur actuelle (valeur nette de réalisation)** est inférieure à son **coût d'entrée**.

**Valeur nette de réalisation** = Prix de vente estimé − Coûts d'achèvement − Frais de commercialisation

> Si contrat de vente ferme existe → c'est son prix qui est retenu (pas le prix de marché général).
> Plus-value latente : **jamais constatée** (convention de prudence).

### 6.1 Dépréciation du stock de marchandises

**Hypothèse 1 — Contrat ferme à 11 500 000, coût d'entrée 10 000 000, frais commerciaux 2 000 000**
VNR = 11 500 000 − 2 000 000 = 9 500 000. Dépréciation = 10 000 000 − 9 500 000 = **500 000**.

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6593 | Charges pour dépréciations de stocks | 500 000 | |
| 391 | Dépréciations des stocks de marchandises | | 500 000 |

**Hypothèse 2 — Contrat ferme à 13 500 000**
VNR = 13 500 000 − 2 000 000 = 11 500 000 > 10 000 000 → **Aucune dépréciation**. La plus-value latente de 1 500 000 n'est pas constatée.

### 6.2 Dépréciation du stock de matières premières

| Situation | Valeur actuelle retenue |
|-----------|------------------------|
| Continuit é d'exploitation, produits vendus sans perte | Pas de dépréciation |
| Vente déficitaire prévue | Coût actuel de remplacement (prix achat + frais directs) |
| Absence de continuité d'exploitation | Valeur nette probable de réalisation (cession) |

**Exemple : 9 600 unités, coût d'entrée 10 000 F/u, prix remplacement 7 000 F/u**
Valeur actuelle = 7 000 + 12% frais directs = 7 840 F/u × 9 600 = 75 264 000.
Dépréciation = 96 000 000 − 75 264 000 = **20 736 000 F**.

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6593 | Charges pour dépréciations de stocks | 20 736 000 | |
| 392 | Dépréciations des stocks de matières premières | | 20 736 000 |

**Reprise de dépréciation en N+1 :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 392 | Dépréciations des stocks de matières premières | 5 000 000 | |
| 7593 | Reprises de charges pour dépréciations sur stocks | | 5 000 000 |

---

## 7. Stocks en cours de route — compte 381

Les achats **déjà enregistrés sur facture** mais dont le bien n'est pas encore livré à l'entité **ne sont pas** des charges constatées d'avance : le bien appartient déjà à l'acheteur.

**31/12/N — Constatation des marchandises en cours de route :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 381 | Marchandises en cours de route (valeur HT facturée) | 20 000 | |
| 6031 | Variation de stocks marchandises (neutralisation charge) | | 20 000 |

**01/01/N+1 — Réception de la marchandise :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 311 | Stocks de marchandises (réception physique) | 20 000 | |
| 381 | Marchandises en cours de route (soldé) | | 20 000 |

---

## 8. Synthèse — Règles clés SYSCOHADA pour les stocks

| Règle | Description | Compte(s) |
|-------|-------------|-----------|
| Obligation de stockage | Marchandises, mat. premières, produits finis : TOUJOURS en classe 3 | 31, 32, 34–37 |
| Option de stockage | Autres approvisionnements : l'entité choisit | 33 ou 605 |
| Méthodes de sortie | PEPS ou CMUP (fin de période ou après chaque entrée) | Art. 44 AUDCIF |
| Inventaire intermittent | Régularisation uniquement en fin d'exercice | 603x / 73x |
| Inventaire permanent | Mouvement à chaque entrée/sortie | 603x / 73x |
| Coût de production | Exclure : admin. générale, stockage, sous-activité | 36 / 736 |
| Imputation rationnelle | Charges fixes × (prod. réelle / prod. normale) | Coeff. d'imputation |
| Dépréciation | VNR < Coût d'entrée → 6593 / 39x. Plus-value latente jamais constatée | 6593 / 391–398 |
| Cours de route | Bien facturé non livré → 381, **non 476** | 381 / 6031 |

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
