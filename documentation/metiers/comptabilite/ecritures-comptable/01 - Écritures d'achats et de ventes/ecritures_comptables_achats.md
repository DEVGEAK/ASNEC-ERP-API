# Écritures Comptables — Achats de Marchandises et Matières Premières
### Tous les cas de figure

---

## Sommaire

1. [Achat à crédit (règlement différé)](#1-achat-à-crédit--règlement-différé)
2. [Achat au comptant](#2-achat-au-comptant)
3. [Achat avec acompte fournisseur](#3-achat-avec-acompte-fournisseur)
4. [Achat avec escompte de règlement](#4-achat-avec-escompte-de-règlement)
5. [Avoir fournisseur (retour de marchandises)](#5-avoir-fournisseur--retour-de-marchandises)
6. [Achat en devises étrangères](#6-achat-en-devises-étrangères)
7. [Achat hors TVA](#7-achat-hors-tva)
8. [Achat intracommunautaire (UE)](#8-achat-intracommunautaire-ue)
9. [Achat avec frais annexes](#9-achat-avec-frais-annexes)
10. [Facture non parvenue (FNP)](#10-facture-non-parvenue-fnp--écriture-dinventaire)
11. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
12. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Achat à crédit — Règlement différé

### Contexte
Un artisan boulanger achète **500 € de farine (matières premières)**, TVA 5,5 %, règlement à 30 jours.

| | HT | TVA (5,5 %) | TTC |
|---|---|---|---|
| | 500,00 € | 27,50 € | 527,50 € |

### Réception de la facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 601 | Achats de matières premières | 500,00 | |
| 01/03/2026 | 44566 | TVA déductible | 27,50 | |
| 01/03/2026 | 401 | Fournisseurs | | 527,50 |

### Paiement à 30 jours

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs | 527,50 | |
| 31/03/2026 | 512 | Banque | | 527,50 |

> Le compte 401 est ouvert à la facture et soldé au paiement.

---

## 2. Achat au comptant

### Contexte
Une SARL achète **2 000 € de marchandises**, TVA 20 %, réglées immédiatement par virement.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 2 000,00 € | 400,00 € | 2 400,00 € |

### Écriture unique (facture + paiement simultané)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 2 000,00 | |
| 01/03/2026 | 44566 | TVA déductible | 400,00 | |
| 01/03/2026 | 512 | Banque | | 2 400,00 |

> Quand le paiement est immédiat, on peut créditer directement la banque sans transiter par le 401.

---

## 3. Achat avec acompte fournisseur

### Contexte
Une entreprise commande **3 000 € de marchandises** (TVA 20 %). Elle verse un acompte de **30 %** à la commande, le solde à la livraison.

| | Montant HT | TVA (20 %) | TTC |
|---|---|---|---|
| Acompte (30 %) | 900,00 € | 180,00 € | 1 080,00 € |
| Solde (70 %) | 2 100,00 € | 420,00 € | 2 520,00 € |
| **Total** | **3 000,00 €** | **600,00 €** | **3 600,00 €** |

### Étape 1 — Versement de l'acompte (avant livraison)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4091 | Fournisseurs — acomptes versés | 1 080,00 | |
| 01/03/2026 | 512 | Banque | | 1 080,00 |

> Le compte **4091** est un actif : il représente une créance sur le fournisseur tant que la marchandise n'est pas livrée. La TVA n'est pas encore déductible à ce stade.

### Étape 2 — Réception de la facture définitive (à la livraison)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 607 | Achats de marchandises | 3 000,00 | |
| 15/03/2026 | 44566 | TVA déductible | 600,00 | |
| 15/03/2026 | 401 | Fournisseurs | | 3 600,00 |

### Étape 3 — Imputation de l'acompte et paiement du solde

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 401 | Fournisseurs (solde TTC) | 3 600,00 | |
| 15/03/2026 | 4091 | Fournisseurs — acomptes versés | | 1 080,00 |
| 15/03/2026 | 512 | Banque (paiement du solde) | | 2 520,00 |

> L'acompte vient en déduction de la dette fournisseur. Seul le solde (2 520 €) est prélevé sur le compte bancaire.

---

## 4. Achat avec escompte de règlement

### Contexte
Achat de **1 000 € HT** de marchandises (TVA 20 %). Le fournisseur accorde un **escompte de 2 %** pour paiement comptant.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Prix brut | 1 000,00 € | 200,00 € | 1 200,00 € |
| Escompte (2 %) | -20,00 € | -4,00 € | -24,00 € |
| **Net à payer** | **980,00 €** | **196,00 €** | **1 176,00 €** |

### Réception de la facture avec escompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 1 000,00 | |
| 01/03/2026 | 44566 | TVA déductible (sur net) | 196,00 | |
| 01/03/2026 | 765 | Escomptes obtenus | | 20,00 |
| 01/03/2026 | 401 | Fournisseurs | | 1 176,00 |

### Paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 401 | Fournisseurs | 1 176,00 | |
| 01/03/2026 | 512 | Banque | | 1 176,00 |

> L'escompte obtenu est un **produit financier** (compte 765). La TVA déductible se calcule sur le montant net après escompte.

---

## 5. Avoir fournisseur — Retour de marchandises

### Contexte
Suite à une livraison défectueuse, l'entreprise retourne **500 € HT** de marchandises (TVA 20 %). Le fournisseur émet un avoir.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Avoir | 500,00 € | 100,00 € | 600,00 € |

### Réception de l'avoir

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/03/2026 | 401 | Fournisseurs | 600,00 | |
| 10/03/2026 | 607 | Achats de marchandises (annulation) | | 500,00 |
| 10/03/2026 | 44566 | TVA déductible (annulation) | | 100,00 |

> L'avoir est l'écriture inverse de la facture d'achat. Il réduit la dette fournisseur et annule la charge et la TVA initialement constatées.

### Si l'avoir est remboursé en espèces

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 512 | Banque | 600,00 | |
| 15/03/2026 | 401 | Fournisseurs | | 600,00 |

---

## 6. Achat en devises étrangères

### Contexte
Achat de **2 000 USD** de marchandises auprès d'un fournisseur américain (importation hors TVA). Taux à la facture : **1 USD = 0,92 €**. Taux au paiement : **1 USD = 0,95 €**.

| | USD | EUR |
|---|---|---|
| À la facture | 2 000 $ | 1 840,00 € |
| Au paiement | 2 000 $ | 1 900,00 € |
| Perte de change | | 60,00 € |

### Réception de la facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 1 840,00 | |
| 01/03/2026 | 401 | Fournisseurs (2 000 $ × 0,92) | | 1 840,00 |

### Paiement (taux différent → écart de change)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs | 1 840,00 | |
| 31/03/2026 | 666 | Pertes de change | 60,00 | |
| 31/03/2026 | 512 | Banque (2 000 $ × 0,95) | | 1 900,00 |

> Si le taux est plus favorable au paiement, on utilise le compte **766 — Gains de change** au crédit à la place.

---

## 7. Achat hors TVA

### Contexte
Achat de **800 €** auprès d'un fournisseur en franchise de TVA (micro-entrepreneur, association, certains produits exonérés comme médicaments remboursables, presse…).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 800,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 800,00 |

> Aucun compte de TVA n'est mouvementé. Le montant HT = TTC.

---

## 8. Achat intracommunautaire (UE)

### Contexte
Achat de **5 000 € HT** de marchandises auprès d'un fournisseur allemand (numéros de TVA intracommunautaires valides des deux côtés). TVA française autoliquidée à 20 %.

> Le fournisseur ne facture pas de TVA. C'est l'acheteur français qui la déclare et la déduit simultanément : c'est l'**autoliquidation**.

| | HT | TVA autoliquidée (20 %) |
|---|---|---|
| | 5 000,00 € | 1 000,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 5 000,00 | |
| 01/03/2026 | 44566 | TVA déductible (autoliquidée) | 1 000,00 | |
| 01/03/2026 | 4452 | TVA due intracommunautaire | | 1 000,00 |
| 01/03/2026 | 401 | Fournisseurs (montant HT) | | 5 000,00 |

> Les comptes 44566 et 4452 se compensent : l'impact trésorerie TVA est nul pour une entreprise pleinement assujettie. La TVA doit néanmoins figurer sur la déclaration CA3.

---

## 9. Achat avec frais annexes

### Contexte
Achat de **1 500 € HT** de marchandises (TVA 20 %) + **80 € HT** de frais de transport facturés séparément (TVA 20 %).

| Poste | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Marchandises | 1 500,00 € | 300,00 € | 1 800,00 € |
| Transport | 80,00 € | 16,00 € | 96,00 € |
| **Total** | **1 580,00 €** | **316,00 €** | **1 896,00 €** |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 1 500,00 | |
| 01/03/2026 | 6241 | Transports sur achats | 80,00 | |
| 01/03/2026 | 44566 | TVA déductible | 316,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 1 896,00 |

> Le transport est enregistré en **6241** et non en 607. S'il est inclus dans le prix sur la même ligne de facture, il peut être intégré directement en 607.

---

## 10. Facture non parvenue (FNP) — Écriture d'inventaire

### Contexte
Au 31/12, une livraison de **2 000 € HT** de marchandises (TVA 20 %) a été reçue mais la facture du fournisseur n'est pas encore arrivée.

### Écriture de régularisation au 31/12

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 607 | Achats de marchandises | 2 000,00 | |
| 31/12/2026 | 44586 | TVA à régulariser (FNP) | 400,00 | |
| 31/12/2026 | 408 | Fournisseurs — FNP | | 2 400,00 |

### Contre-passation au 01/01 (début d'exercice suivant)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2027 | 408 | Fournisseurs — FNP | 2 400,00 | |
| 01/01/2027 | 607 | Achats de marchandises | | 2 000,00 |
| 01/01/2027 | 44586 | TVA à régulariser | | 400,00 |

> À réception de la vraie facture en janvier, on passe l'écriture normale via le 401. La contre-passation évite de comptabiliser la charge deux fois.

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 601 | Achats de matières premières | Charge |
| 607 | Achats de marchandises | Charge |
| 6241 | Transports sur achats | Charge |
| 401 | Fournisseurs | Passif |
| 4091 | Fournisseurs — acomptes versés | Actif |
| 408 | Fournisseurs — factures non parvenues | Passif |
| 44566 | TVA déductible sur biens et services | Actif |
| 44586 | TVA sur FNP | Actif transitoire |
| 4452 | TVA due intracommunautaire | Passif |
| 512 | Banque | Actif |
| 765 | Escomptes obtenus | Produit financier |
| 666 | Pertes de change | Charge financière |
| 766 | Gains de change | Produit financier |

---

## Points clés à retenir

- **601 vs 607 :** Le 601 est pour les matières transformées (production), le 607 pour les biens revendus en l'état.
- **Acompte (4091) :** C'est une créance sur le fournisseur, pas une charge. Elle devient charge à la livraison.
- **TVA déductible :** Elle naît à la livraison (ou à la facturation pour les services), jamais à l'acompte.
- **Autoliquidation (intracommunautaire) :** La TVA est à la fois déductible (44566) et due (4452) : impact nul si l'entreprise est pleinement assujettie.
- **FNP :** Permet de rattacher les charges à l'exercice concerné, conformément au principe d'indépendance des exercices.
- **Escompte :** C'est un produit financier (765), pas une réduction du coût d'achat. La TVA se calcule sur le net après escompte.
- **Écart de change :** La dette fournisseur est réévaluée au taux du jour du paiement ; la différence passe en 666 (perte) ou 766 (gain).
