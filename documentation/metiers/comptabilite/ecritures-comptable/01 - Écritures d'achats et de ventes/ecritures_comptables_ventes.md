# Écritures Comptables — Ventes de Marchandises et Prestations de Services
### Tous les cas de figure

---

## Sommaire

1. [Vente à crédit (règlement différé)](#1-vente-à-crédit--règlement-différé)
2. [Vente au comptant](#2-vente-au-comptant)
3. [Vente avec acompte client](#3-vente-avec-acompte-client)
4. [Vente avec escompte de règlement](#4-vente-avec-escompte-de-règlement)
5. [Avoir client (retour ou geste commercial)](#5-avoir-client--retour-ou-geste-commercial)
6. [Vente en devises étrangères](#6-vente-en-devises-étrangères)
7. [Vente hors TVA (exonération ou franchise)](#7-vente-hors-tva)
8. [Vente intracommunautaire (UE)](#8-vente-intracommunautaire-ue)
9. [Vente avec frais de port refacturés](#9-vente-avec-frais-de-port-refacturés)
10. [Prestation de services — Avancement partiel](#10-prestation-de-services--avancement-partiel)
11. [Produit constaté d'avance (PCA) — écriture d'inventaire](#11-produit-constaté-davance-pca--écriture-dinventaire)
12. [Produit à recevoir (FAE) — écriture d'inventaire](#12-produit-à-recevoir-fae--écriture-dinventaire)
13. [Créance douteuse et dépréciation](#13-créance-douteuse-et-dépréciation)
14. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
15. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Vente à crédit — Règlement différé

### Contexte
Une SARL de distribution vend **2 000 € HT** de marchandises à un client (TVA 20 %), règlement à 30 jours.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 2 000,00 € | 400,00 € | 2 400,00 € |

### Émission de la facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 2 400,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 2 000,00 |
| 01/03/2026 | 44571 | TVA collectée | | 400,00 |

### Encaissement à 30 jours

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 512 | Banque | 2 400,00 | |
| 31/03/2026 | 411 | Clients | | 2 400,00 |

> Le compte 411 est ouvert à la facturation et soldé à l'encaissement.

---

## 2. Vente au comptant

### Contexte
Une boutique vend **500 € HT** de marchandises (TVA 20 %), payées immédiatement en espèces.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 500,00 € | 100,00 € | 600,00 € |

### Écriture unique

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse | 600,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 500,00 |
| 01/03/2026 | 44571 | TVA collectée | | 100,00 |

> Paiement par carte ou virement immédiat → on utilise le **512 Banque** à la place du 530.

---

## 3. Vente avec acompte client

### Contexte
Une entreprise reçoit une commande de **5 000 € HT** (TVA 20 %). Le client verse un acompte de **40 %** à la commande, le solde à la livraison.

| | Montant HT | TVA (20 %) | TTC |
|---|---|---|---|
| Acompte (40 %) | 2 000,00 € | 400,00 € | 2 400,00 € |
| Solde (60 %) | 3 000,00 € | 600,00 € | 3 600,00 € |
| **Total** | **5 000,00 €** | **1 000,00 €** | **6 000,00 €** |

### Étape 1 — Réception de l'acompte (avant livraison)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 2 400,00 | |
| 01/03/2026 | 4191 | Clients — acomptes reçus | | 2 400,00 |

> Le compte **4191** est un passif : c'est une dette envers le client tant que la prestation ou livraison n'est pas effectuée. La TVA est due dès l'encaissement de l'acompte.

### Émission de la facture d'acompte (avec TVA)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4191 | Clients — acomptes reçus | 400,00 | |
| 01/03/2026 | 44571 | TVA collectée | | 400,00 |

### Étape 2 — Facturation finale à la livraison

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 411 | Clients | 6 000,00 | |
| 15/03/2026 | 707 | Ventes de marchandises | | 5 000,00 |
| 15/03/2026 | 44571 | TVA collectée | | 1 000,00 |

### Étape 3 — Imputation de l'acompte et encaissement du solde

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 4191 | Clients — acomptes reçus | 2 000,00 | |
| 15/03/2026 | 44571 | TVA collectée (annulation doublon acompte) | 400,00 | |
| 15/03/2026 | 512 | Banque (solde TTC) | 3 600,00 | |
| 15/03/2026 | 411 | Clients | | 6 000,00 |

> L'acompte TTC déjà encaissé (2 400 €) se décompose : 2 000 € soldent le 4191 (HT) et 400 € de TVA annulent le doublon (la facture finale d'étape 2 a déjà collecté 1 000 € de TVA sur la totalité). Sans cette ligne, la TVA serait comptabilisée deux fois sur la part acompte.

---

## 4. Vente avec escompte de règlement

### Contexte
Vente de **1 000 € HT** de marchandises (TVA 20 %). L'entreprise accorde un **escompte de 2 %** pour paiement comptant.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Prix brut | 1 000,00 € | 200,00 € | 1 200,00 € |
| Escompte (2 %) | -20,00 € | -4,00 € | -24,00 € |
| **Net à recevoir** | **980,00 €** | **196,00 €** | **1 176,00 €** |

### Émission de la facture avec escompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 1 176,00 | |
| 01/03/2026 | 665 | Escomptes accordés | 20,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 1 000,00 |
| 01/03/2026 | 44571 | TVA collectée (sur net) | | 196,00 |

### Encaissement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 1 176,00 | |
| 01/03/2026 | 411 | Clients | | 1 176,00 |

> L'escompte accordé est une **charge financière** (compte 665). La TVA collectée se calcule sur le montant net après escompte.

---

## 5. Avoir client — Retour ou geste commercial

### Contexte
Un client retourne **300 € HT** de marchandises défectueuses (TVA 20 %). L'entreprise émet un avoir.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Avoir | 300,00 € | 60,00 € | 360,00 € |

### Émission de l'avoir

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/03/2026 | 707 | Ventes de marchandises (annulation) | 300,00 | |
| 10/03/2026 | 44571 | TVA collectée (annulation) | 60,00 | |
| 10/03/2026 | 411 | Clients | | 360,00 |

> L'avoir est l'écriture inverse de la facture. Il réduit la créance client et annule le chiffre d'affaires et la TVA initialement constatés.

### Si l'avoir est remboursé au client

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 411 | Clients | 360,00 | |
| 15/03/2026 | 512 | Banque | | 360,00 |

---

## 6. Vente en devises étrangères

### Contexte
Vente de **3 000 USD** de marchandises à un client américain (exportation, hors TVA). Taux à la facture : **1 USD = 0,92 €**. Taux à l'encaissement : **1 USD = 0,89 €**.

| | USD | EUR |
|---|---|---|
| À la facture | 3 000 $ | 2 760,00 € |
| À l'encaissement | 3 000 $ | 2 670,00 € |
| Perte de change | | 90,00 € |

### Émission de la facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients (3 000 $ × 0,92) | 2 760,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 2 760,00 |

### Encaissement (taux différent → écart de change)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 512 | Banque (3 000 $ × 0,89) | 2 670,00 | |
| 31/03/2026 | 666 | Pertes de change | 90,00 | |
| 31/03/2026 | 411 | Clients | | 2 760,00 |

> Si le taux est plus favorable à l'encaissement, on crédite le **766 — Gains de change** à la place.

---

## 7. Vente hors TVA

### Contexte
Vente de **1 200 €** par un micro-entrepreneur en franchise de TVA, ou vente d'un produit exonéré (exportation hors UE, médicaments remboursables…).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 1 200,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 1 200,00 |

> Aucun compte de TVA. Le montant HT = TTC. La mention **"TVA non applicable — article 293 B du CGI"** doit figurer sur la facture pour la franchise.

---

## 8. Vente intracommunautaire (UE)

### Contexte
Vente de **8 000 € HT** de marchandises à un client allemand assujetti à la TVA (numéros de TVA intracommunautaires valides). La vente est **exonérée de TVA française**.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 8 000,00 | |
| 01/03/2026 | 7071 | Ventes intracommunautaires | | 8 000,00 |

> Pas de TVA collectée : la TVA est due par le client dans son pays (autoliquidation côté acheteur). Le chiffre d'affaires doit être déclaré en **CA3 ligne E2** (livraisons intracommunautaires).

---

## 9. Vente avec frais de port refacturés

### Contexte
Vente de **1 500 € HT** de marchandises (TVA 20 %) + **50 € HT** de frais de port refacturés au client (TVA 20 %).

| Poste | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Marchandises | 1 500,00 € | 300,00 € | 1 800,00 € |
| Port | 50,00 € | 10,00 € | 60,00 € |
| **Total** | **1 550,00 €** | **310,00 €** | **1 860,00 €** |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 1 860,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 1 500,00 |
| 01/03/2026 | 7085 | Ports et frais accessoires facturés | | 50,00 |
| 01/03/2026 | 44571 | TVA collectée | | 310,00 |

> Les frais de port refacturés sont un **produit accessoire** (7085), distinct du chiffre d'affaires principal.

---

## 10. Prestation de services — Avancement partiel

### Contexte
Une agence signe un contrat de **10 000 € HT** (TVA 20 %) pour une mission de 3 mois. À la fin du mois 1, elle facture **30 %** d'avancement.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Facture d'avancement (30 %) | 3 000,00 € | 600,00 € | 3 600,00 € |

### Facturation d'avancement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 411 | Clients | 3 600,00 | |
| 31/03/2026 | 706 | Prestations de services | | 3 000,00 |
| 31/03/2026 | 44571 | TVA collectée | | 600,00 |

> Pour les prestations de services, la TVA est exigible **à l'encaissement** (régime des débits sur option). Sans option, on ne collecte la TVA qu'au paiement effectif. Ici on présente le régime des débits (le plus courant en B2B).

---

## 11. Produit constaté d'avance (PCA) — Écriture d'inventaire

### Contexte
Au 31/12, une entreprise a facturé un abonnement annuel de **1 200 € HT** (TVA 20 %) le 1er octobre. La part concernant les 9 mois de l'exercice suivant (900 €) doit être neutralisée.

| Période | Montant HT |
|---|---|
| Oct–Déc (exercice N) | 300,00 € |
| Jan–Sep (exercice N+1) | 900,00 € |

### Écriture initiale — facturation le 01/10

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/10/2026 | 411 | Clients | 1 440,00 | |
| 01/10/2026 | 706 | Prestations de services | | 1 200,00 |
| 01/10/2026 | 44571 | TVA collectée | | 240,00 |

### Régularisation au 31/12 — constatation du PCA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 706 | Prestations de services | 900,00 | |
| 31/12/2026 | 487 | Produits constatés d'avance | | 900,00 |

### Contre-passation au 01/01

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2027 | 487 | Produits constatés d'avance | 900,00 | |
| 01/01/2027 | 706 | Prestations de services | | 900,00 |

> Le PCA respecte le principe d'indépendance des exercices : on ne rattache au résultat que la part du produit acquise sur l'exercice.

---

## 12. Produit à recevoir (FAE) — Écriture d'inventaire

### Contexte
Au 31/12, une prestation de **4 000 € HT** (TVA 20 %) a été réalisée mais la facture n'a pas encore été émise.

### Régularisation au 31/12

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 418 | Clients — FAE (factures à établir) | 4 800,00 | |
| 31/12/2026 | 706 | Prestations de services | | 4 000,00 |
| 31/12/2026 | 44571 | TVA collectée | | 800,00 |

### Contre-passation au 01/01

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2027 | 706 | Prestations de services | 4 000,00 | |
| 01/01/2027 | 44571 | TVA collectée | 800,00 | |
| 01/01/2027 | 418 | Clients — FAE | | 4 800,00 |

> À l'émission de la vraie facture en janvier, on passe l'écriture normale via le 411. La contre-passation évite de comptabiliser le produit deux fois.

---

## 13. Créance douteuse et dépréciation

### Contexte
Un client ne règle pas sa facture de **2 400 € TTC** (2 000 € HT + 400 € TVA). L'entreprise le classe en client douteux et provisionne **80 %** du risque de perte.

### Étape 1 — Transfert en client douteux

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 416 | Clients douteux ou litigieux | 2 400,00 | |
| 01/03/2026 | 411 | Clients | | 2 400,00 |

### Étape 2 — Dépréciation de la créance (80 % du HT)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6817 | Dotation aux dépréciations créances | 1 600,00 | |
| 31/12/2026 | 4916 | Dépréciation des comptes clients | | 1 600,00 |

> La dépréciation se calcule sur le **montant HT** (la TVA est récupérable sur créances irrécouvrables avérées).

### Étape 3a — Créance irrécouvrables (perte définitive)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/2027 | 654 | Pertes sur créances irrécouvrables | 2 000,00 | |
| 15/06/2027 | 44571 | TVA collectée (récupération) | 400,00 | |
| 15/06/2027 | 4916 | Reprise dépréciation | 1 600,00 | |
| 15/06/2027 | 416 | Clients douteux | | 2 400,00 |
| 15/06/2027 | 7817 | Reprise sur dépréciation | | 1 600,00 |

> La TVA est récupérable uniquement si la créance est officiellement irrécouvrable (procédure collective, attestation…).

### Étape 3b — Client finalement paie (recouvrement)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/2027 | 512 | Banque | 2 400,00 | |
| 15/06/2027 | 416 | Clients douteux | | 2 400,00 |
| 15/06/2027 | 4916 | Dépréciation clients | 1 600,00 | |
| 15/06/2027 | 7817 | Reprises sur dépréciations | | 1 600,00 |

> Si le client paie finalement, on reprend la provision en produit (7817).

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 411 | Clients | Actif |
| 4191 | Clients — acomptes reçus | Passif |
| 416 | Clients douteux ou litigieux | Actif |
| 418 | Clients — factures à établir (FAE) | Actif |
| 4916 | Dépréciation des comptes clients | Actif (-)  |
| 512 | Banque | Actif |
| 530 | Caisse | Actif |
| 706 | Prestations de services | Produit |
| 707 | Ventes de marchandises | Produit |
| 7071 | Ventes intracommunautaires | Produit |
| 7085 | Ports et frais accessoires facturés | Produit |
| 7817 | Reprises sur dépréciations créances | Produit |
| 44571 | TVA collectée | Passif |
| 487 | Produits constatés d'avance (PCA) | Passif |
| 654 | Pertes sur créances irrécouvrables | Charge |
| 665 | Escomptes accordés | Charge financière |
| 666 | Pertes de change | Charge financière |
| 6817 | Dotations aux dépréciations créances | Charge |
| 766 | Gains de change | Produit financier |

---

## Points clés à retenir

- **706 vs 707 :** Le 706 est pour les **prestations de services**, le 707 pour les **ventes de biens** (marchandises).
- **Acompte reçu (4191) :** C'est un passif (dette envers le client). La TVA est exigible dès l'encaissement de l'acompte pour les livraisons de biens.
- **TVA sur les services :** Exigible à l'encaissement (régime de droit commun) ou à la facturation (option pour les débits).
- **PCA :** Neutralise les produits facturés mais non encore acquis sur l'exercice (principe d'indépendance des exercices).
- **FAE :** Permet de rattacher les produits acquis mais non encore facturés à l'exercice concerné.
- **Créance douteuse :** La dépréciation se calcule sur le HT uniquement ; la TVA peut être récupérée si la perte est définitivement avérée.
- **Escompte accordé :** Charge financière (665), pas une réduction du chiffre d'affaires. La TVA se calcule sur le net.
- **Vente intracommunautaire :** Exonérée de TVA française si les deux parties sont assujetties et disposent de numéros intracommunautaires valides.
