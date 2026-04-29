# Opérations de Trésorerie — SYSCOHADA

> Basé sur le Guide d'application du SYSCOHADA

## Comptes clés

| Compte | Libellé |
|--------|---------|
| 571 | Caisse (espèces monnaie locale) |
| 572 | Caisse devises |
| 513 | Chèques à encaisser |
| 514 | Chèques à l'encaissement |
| 515 | Cartes de crédit à encaisser |
| 521 | Banque |
| 402 | Fournisseurs, effets à payer |
| 412 | Clients, effets à recevoir en portefeuille |
| 415 | Clients, effets escomptés non échus |
| 512 | Effets à l'encaissement |
| 565 | Banques, escompte de crédit ordinaire |
| 55x | Instruments de monnaie électronique |
| 554 | Porte-monnaie électronique |
| 6315 | Commissions sur cartes de crédit |
| 6317 | Frais sur instruments de monnaie électronique |
| 6318 | Autres frais bancaires (impayés) |
| 675 | Escomptes des effets de commerce (agios) |
| 773 | Escomptes obtenus |
| 673 | Escomptes accordés |
| 4131/4132 | Clients chèques/effets impayés |
| 7078 | Autres produits accessoires (frais récupérés) |

---

## 1. Règlement en espèces (caisse) — compte 57

Le compte 57 est **débité** pour toute entrée de fonds et **crédité** pour toute sortie.

**Encaissement d'un client en espèces :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 571 | Caisse | 50 000 | |
| 4111 | Clients | | 50 000 |

**Paiement d'un fournisseur en espèces :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 15 000 | |
| 571 | Caisse | | 15 000 |

**Approvisionnement caisse depuis banque :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 571 | Caisse (entrée de fonds) | 100 000 | |
| 521 | Banque | | 100 000 |

---

## 2. Règlement par chèque — comptes 513 / 514 / 521

**Chez le créancier (bénéficiaire)** — le chèque transite par deux comptes transitoires :
1. **513** Chèques à encaisser → réception du chèque
2. **514** Chèques à l'encaissement → remise à la banque
3. **521** Banque → à réception de l'avis de crédit uniquement

**Chez le débiteur (émetteur)** — enregistré dès l'émission.

**Chez le créancier — Réception du chèque :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 513 | Chèques à encaisser | 42 500 000 | |
| 4111 | Clients | | 42 500 000 |

**Chez le créancier — Remise à la banque :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 514 | Chèques à l'encaissement | 42 500 000 | |
| 513 | Chèques à encaisser | | 42 500 000 |

**Chez le créancier — Réception de l'avis de crédit :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | 42 500 000 | |
| 514 | Chèques à l'encaissement | | 42 500 000 |

**Chez le débiteur — Émission du chèque :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 42 500 000 | |
| 521 | Banque | | 42 500 000 |

> Le SYSCOHADA admet que la ventilation en 513/514 ne soit effectuée qu'en fin de période. En cours d'exercice, l'entité peut enregistrer directement en 521.

---

## 3. Règlement par carte bancaire — compte 515

Même mécanisme qu'un chèque. Des commissions bancaires (6315) sont déduites lors de l'avis de crédit.

**Étape 1 — Passage de la carte :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 515 | Cartes de crédit à encaisser | 110 000 | |
| 4111 | Clients | | 110 000 |

**Étape 2 — Réception de l'avis de crédit (net de commissions) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque (montant net crédité) | 108 900 | |
| 6315 | Commissions sur cartes de crédit (1%) | 1 100 | |
| 515 | Cartes de crédit à encaisser (brut) | | 110 000 |

> La commission (6315) est enregistrée **séparément**, non déduite du produit de vente (principe de non-compensation).

---

## 4. Règlement par virement — compte 521

- **Chez le débiteur** : enregistré dès la signature de l'ordre de virement.
- **Chez le créancier** : enregistré **uniquement à la réception de l'avis de virement** (pas sur l'annonce du débiteur).
- **Aucun compte transitoire** n'est requis pour les virements reçus.

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 500 000 | |
| 521 | Banque | | 500 000 |

---

## 5. Effets de commerce — comptes 402 / 412

Créances et dettes formalisées par des titres négociables : **traite** (établie par le créancier/tireur, acceptée par le débiteur/tiré) et **billet à ordre** (établi par le débiteur/souscripteur).

### 5.1 Émission et acceptation de l'effet

**Chez le débiteur — Acceptation de la traite :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs, dettes en compte | 300 000 | |
| 402 | Fournisseurs, effets à payer | | 300 000 |

**Chez le créancier — Réception de l'effet signé :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 412 | Clients, effets à recevoir en portefeuille | 300 000 | |
| 4111 | Clients | | 300 000 |

### 5.2 Règlement à l'échéance

**Chez le débiteur :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 402 | Fournisseurs, effets à payer | 300 000 | |
| 521 | Banque | | 300 000 |

**Chez le créancier — Remise à l'encaissement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 512 | Effets à l'encaissement | 300 000 | |
| 412 | Clients, effets à recevoir | | 300 000 |

**Chez le créancier — Avis de crédit (bonne fin) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque (net reçu) | 295 000 | |
| 6312 | Frais sur effets (commissions banque) | 5 000 | |
| 512 | Effets à l'encaissement | | 300 000 |

### 5.3 Escompte de l'effet avant échéance — compte 415 / 565

L'effet escomptés non échu reste inscrit en **415** (actif). Le crédit bancaire figure au passif en **565**. Les agios HT sont enregistrés en **675**.

**Étape 1 — Remise à l'escompte :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 415 | Clients, effets escomptés non échus | 300 000 | |
| 412 | Clients, effets à recevoir | | 300 000 |

**Étape 2 — Réception des fonds :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque (net : 300 000 - agios) | 291 000 | |
| 675 | Escomptes des effets de commerce (agios HT) | 9 000 | |
| 565 | Banques, escompte de crédit ordinaire (brut) | | 300 000 |

**Étape 3 — Bonne fin à l'échéance :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 565 | Banques, escompte de crédit ordinaire | 300 000 | |
| 415 | Clients, effets escomptés non échus | | 300 000 |

---

## 6. Effets impayés — comptes 413 / 6318

**Étape 1 — Réception du bordereau d'impayé (frais bancaires) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6318 | Autres frais bancaires (frais d'impayé) | 50 000 | |
| 521 | Banque | | 50 000 |

**Étape 2 — Imputation du montant principal + frais au client :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4131 | Clients, chèques impayés (principal + frais) | 42 550 000 | |
| 514 | Chèques à l'encaissement (principal) | | 42 500 000 |
| 7078 | Autres produits accessoires (frais récupérés) | | 50 000 |

> Le SYSCOHADA n'admet pas la compensation des frais en classe 6. Le produit de récupération est enregistré en **7078**.

**Étape 3 — Intérêts de retard facturés au client :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4131 | Clients, chèques impayés (intérêts ajoutés) | 125 000 | |
| 7713 | Intérêts sur créances diverses | | 125 000 |

---

## 7. Monnaie électronique — compte 55x

Mobile Money (Orange Money, MTN Money, Airtel Money...), porte-monnaie électronique, cartes prépayées.

**Étape 1 — Chargement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 55x | Instruments de monnaie électronique | 200 000 | |
| 521 | Banque (ou 571 Caisse) | | 200 000 |

**Étape 2 — Frais de chargement :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6317 | Frais sur instruments de monnaie électronique | 2 000 | |
| 521 | Banque | | 2 000 |

**Étape 3 — Paiement d'un fournisseur :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs d'exploitation | 150 000 | |
| 55x | Instruments de monnaie électronique | | 150 000 |

**Étape 4 — Encaissement client :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 55x | Instruments de monnaie électronique | 75 000 | |
| 4111 | Clients | | 75 000 |

> En fin de période : solde 55x à rapprocher du relevé électronique fourni par l'émetteur.

---

## 8. Délais de règlement

### 8.1 Règlement anticipé — escompte

| Sens | Compte | Nature |
|------|--------|--------|
| Client paye avant échéance | 773 Escomptes obtenus | Produit financier |
| Fournisseur accorde escompte | 673 Escomptes accordés | Charge financière |
| Sur immobilisation | Déduction coût acquisition (crédit 2x) | Pas de compte 773 |

**Chez le client débiteur (biens d'exploitation) :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs dettes en compte | 1 100 000 | |
| 773 | Escomptes obtenus (2%) | | 20 000 |
| 4452 | TVA récupérable (ajustée sur escompte) | | 2 000 |
| 521 | Banque (net versé) | | 1 078 000 |

**Pour immobilisation — escompte déduit du coût :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 481 | Fournisseurs d'investissements | 3 300 000 | |
| 2443 | Matériel informatique (déduction escompte) | | 60 000 |
| 4451 | TVA récupérable (ajustée) | | 6 000 |
| 521 | Banque (net versé) | | 3 234 000 |

### 8.2 Règlement retardé — intérêts de retard

**Chez le débiteur — intérêts de retard supportés :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 6744 | Intérêts sur dettes commerciales (retard) | 18 000 | |
| 4011 | Fournisseurs (dette en compte majorée) | | 18 000 |

---

## 9. Synthèse — Exemple complet (Application 12 SYSCOHADA)

Créance/dette de **1 200 000 TTC** (1 000 000 HT, TVA 20%) réglée par plusieurs modes successifs.

### Chez le client débiteur

**a — Règlement 50% au comptant par monnaie électronique avec escompte 2% :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs dettes en compte | 600 000 | |
| 773 | Escomptes obtenus (500 000 × 2%) | | 10 000 |
| 4452 | TVA récupérable (10 000 × 20%) | | 2 000 |
| 554 | Porte-monnaie électronique | | 588 000 |

**b — Acceptation de deux traites A et B de 300 000 chacune :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs dettes en compte | 600 000 | |
| 402.1 | Fournisseurs effets à payer — traite A (30j) | | 300 000 |
| 402.3 | Fournisseurs effets à payer — traite B (90j) | | 300 000 |

### Chez le fournisseur créancier

**a — Réception du paiement par monnaie électronique :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 554 | Porte-monnaie électronique (net reçu) | 588 000 | |
| 673 | Escomptes accordés | 10 000 | |
| 4431 | TVA facturée | 2 000 | |
| 4111 | Clients | | 600 000 |

**b — Réception des deux traites signées :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 412.1 | Clients, effets à recevoir — traite A | 300 000 | |
| 412.3 | Clients, effets à recevoir — traite B | 300 000 | |
| 4111 | Clients | | 600 000 |

**c — Remise traite A à l'encaissement et bonne fin :**

| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque (net) | 295 000 | |
| 6312 | Frais sur effets | 5 000 | |
| 512 | Effets à l'encaissement | | 300 000 |

---

*Document établi sur la base du Guide d'application du SYSCOHADA.*
