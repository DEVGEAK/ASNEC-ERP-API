# Écritures Comptables — Trésorerie Fournisseur (Paiement Fournisseur)
### Tous les cas de figure

---

## Qu'est-ce que la trésorerie fournisseur ?

La trésorerie fournisseur désigne l'**ensemble des opérations comptables qui constatent les décaissements effectués par l'entreprise en règlement de ses dettes envers ses fournisseurs**, qu'il s'agisse de marchandises, de services, d'immobilisations ou de charges diverses.

### But

Enregistrer de manière fiable et chronologique **toutes les sorties de trésorerie liées aux achats et aux charges**, en soldant les dettes fournisseurs au fur et à mesure des paiements effectués.

### Importance

La trésorerie fournisseur est un levier stratégique de la **gestion financière de l'entreprise** :
- Elle transforme une dette (une obligation à payer) en décaissement réel (argent sorti du compte).
- Elle permet de suivre les **délais de paiement fournisseurs** et d'optimiser le besoin en fonds de roulement (BFR).
- Elle détermine le **crédit fournisseur**, une forme de financement gratuit dont dispose l'entreprise tant qu'elle n'a pas payé.
- Elle constitue une **pièce justificative obligatoire** pour l'administration fiscale et pour les audits internes.

### À quoi elle sert

- Solder le **compte fournisseur (401)** après règlement d'une facture.
- Diminuer les comptes de **trésorerie** (512 Banque, 530 Caisse, 5112 Chèques…).
- Détecter les **écarts de paiement** (escomptes obtenus, différences de change, litiges).
- Alimenter le **lettrage** des comptes fournisseurs pour distinguer les dettes soldées des dettes en attente.
- Piloter le **budget de trésorerie** en anticipant les échéances à venir.

### À quel moment elle intervient

| Moment | Déclencheur |
|---|---|
| **À la commande** | Versement d'un acompte avant livraison |
| **À la livraison** | Règlement comptant lors de la réception de la marchandise |
| **À l'échéance** | Virement ou chèque émis à la date convenue (30, 45, 60 jours…) |
| **En avance** | Paiement anticipé pour bénéficier d'un escompte fournisseur |
| **En retard** | Paiement après dépassement de l'échéance (avec pénalités potentielles) |
| **Partiellement** | Règlement partiel, solde restant en attente |
| **Par compensation** | Dette fournisseur soldée par un avoir ou une créance croisée |

---

## Sommaire des scénarios

1. [Paiement simple — règlement d'une facture fournisseur](#1-paiement-simple--règlement-dune-facture-fournisseur)
2. [Paiement au comptant (sans passage par le 401)](#2-paiement-au-comptant--sans-passage-par-le-401)
3. [Paiement par chèque](#3-paiement-par-chèque)
4. [Paiement partiel](#4-paiement-partiel)
5. [Acompte versé avant livraison](#5-acompte-versé-avant-livraison)
6. [Paiement avec escompte de règlement obtenu](#6-paiement-avec-escompte-de-règlement-obtenu)
7. [Paiement en retard avec pénalités](#7-paiement-en-retard-avec-pénalités)
8. [Paiement en devises étrangères](#8-paiement-en-devises-étrangères)
9. [Paiement par compensation — avoir fournisseur](#9-paiement-par-compensation--avoir-fournisseur)
10. [Paiement d'une immobilisation](#10-paiement-dune-immobilisation)
11. [Paiement via lettre de change (effet de commerce)](#11-paiement-via-lettre-de-change--effet-de-commerce)
12. [Chèque émis mais non encaissé par le fournisseur](#12-chèque-émis-mais-non-encaissé-par-le-fournisseur)
13. [Litige fournisseur — contestation de facture](#13-litige-fournisseur--contestation-de-facture)
14. [Facture non parvenue (FNP) — paiement ultérieur](#14-facture-non-parvenue-fnp--paiement-ultérieur)
15. [Paiement fournisseur intracommunautaire](#15-paiement-fournisseur-intracommunautaire)
16. [Remboursement d'un trop-perçu fournisseur](#16-remboursement-dun-trop-perçu-fournisseur)
17. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
18. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Paiement simple — Règlement d'une facture fournisseur

### Contexte
Une facture d'achat de **1 800 € TTC** (1 500 € HT + 300 € TVA 20 %) a été enregistrée le 01/03. Le fournisseur est réglé par virement à l'échéance le 31/03.

### Écriture à la réception de la facture (01/03)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 1 500,00 | |
| 01/03/2026 | 44566 | TVA déductible | 300,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 1 800,00 |

### Écriture au paiement (31/03)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs | 1 800,00 | |
| 31/03/2026 | 512 | Banque | | 1 800,00 |

> Le compte 401 est **soldé** : la dette est éteinte. Le lettrage dans le grand livre permet de relier la facture à son paiement.

---

## 2. Paiement au comptant — Sans passage par le 401

### Contexte
Achat de fournitures de bureau **240 € TTC** (200 € HT + 40 € TVA 20 %), réglées immédiatement en espèces.

### Écriture unique

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 606 | Achats de fournitures | 200,00 | |
| 01/03/2026 | 44566 | TVA déductible | 40,00 | |
| 01/03/2026 | 530 | Caisse | | 240,00 |

> Quand le paiement est **simultané à l'achat**, on ne passe pas par le 401 : on crédite directement la trésorerie. Paiement par virement immédiat → utiliser le **512 Banque**.

---

## 3. Paiement par chèque

### Contexte
L'entreprise règle une facture de **960 € TTC** par chèque remis au fournisseur le 01/03.

### Écriture à l'émission du chèque

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 401 | Fournisseurs | 960,00 | |
| 01/03/2026 | 5141 | Chèques émis non encore débités | | 960,00 |

### Débit effectif sur le relevé bancaire

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 5141 | Chèques émis non encore débités | 960,00 | |
| 05/03/2026 | 512 | Banque | | 960,00 |

> Le compte **5141** est un compte de transit entre l'émission du chèque (dette soldée côté fournisseur) et le débit effectif sur le relevé bancaire. Il permet de fiabiliser le rapprochement bancaire.

---

## 4. Paiement partiel

### Contexte
Facture de **3 600 € TTC**. L'entreprise règle **2 000 €** à l'échéance et négocie de payer le solde dans 15 jours.

### Premier paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs | 2 000,00 | |
| 31/03/2026 | 512 | Banque | | 2 000,00 |

> Le compte 401 reste ouvert avec un **solde créditeur de 1 600 €**. La dette n'est que partiellement éteinte.

### Paiement du solde (15 jours plus tard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/04/2026 | 401 | Fournisseurs | 1 600,00 | |
| 15/04/2026 | 512 | Banque | | 1 600,00 |

---

## 5. Acompte versé avant livraison

### Contexte
L'entreprise commande pour **6 000 € TTC** (5 000 € HT + 1 000 € TVA 20 %) et verse un acompte de **30 %** à la commande, le solde à la livraison.

| | Montant HT | TVA (20 %) | TTC |
|---|---|---|---|
| Acompte (30 %) | 1 500,00 € | 300,00 € | 1 800,00 € |
| Solde (70 %) | 3 500,00 € | 700,00 € | 4 200,00 € |
| **Total** | **5 000,00 €** | **1 000,00 €** | **6 000,00 €** |

### Versement de l'acompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4091 | Fournisseurs — acomptes versés | 1 800,00 | |
| 01/03/2026 | 512 | Banque | | 1 800,00 |

> Le compte **4091** est un **actif** : il représente une créance sur le fournisseur tant que la marchandise n'est pas livrée. La TVA n'est pas encore déductible à ce stade (elle le devient à la livraison).

### Réception de la facture définitive à la livraison

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 607 | Achats de marchandises | 5 000,00 | |
| 15/03/2026 | 44566 | TVA déductible | 1 000,00 | |
| 15/03/2026 | 401 | Fournisseurs | | 6 000,00 |

### Imputation de l'acompte et paiement du solde

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 401 | Fournisseurs | 6 000,00 | |
| 15/03/2026 | 4091 | Fournisseurs — acomptes versés | | 1 800,00 |
| 15/03/2026 | 512 | Banque (solde) | | 4 200,00 |

> L'acompte vient en déduction de la dette fournisseur. Seul le solde restant est prélevé sur la banque.

---

## 6. Paiement avec escompte de règlement obtenu

### Contexte
Facture de **1 200 € TTC** (1 000 € HT + 200 € TVA 20 %). Le fournisseur accorde un **escompte de 2 %** pour paiement immédiat, soit **24 € TTC** (20 € HT + 4 € TVA).

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Facture initiale | 1 000,00 € | 200,00 € | 1 200,00 € |
| Escompte (2 %) | -20,00 € | -4,00 € | -24,00 € |
| **Net à payer** | **980,00 €** | **196,00 €** | **1 176,00 €** |

### Paiement avec constatation de l'escompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 401 | Fournisseurs | 1 200,00 | |
| 01/03/2026 | 512 | Banque | | 1 176,00 |
| 01/03/2026 | 765 | Escomptes obtenus | | 20,00 |
| 01/03/2026 | 44566 | TVA déductible (ajustement -4 €) | | 4,00 |

> L'escompte obtenu est un **produit financier** (765). La TVA déductible est réduite du montant correspondant à l'escompte.

---

## 7. Paiement en retard avec pénalités

### Contexte
Facture de **2 400 € TTC** réglée avec **45 jours de retard**. Le fournisseur facture des **pénalités de retard de 72 € HT** (TVA 20 % = 14,40 €, soit **86,40 € TTC**).

### Paiement de la facture initiale (en retard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/05/2026 | 401 | Fournisseurs | 2 400,00 | |
| 15/05/2026 | 512 | Banque | | 2 400,00 |

### Réception et paiement de la facture de pénalités

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/05/2026 | 6815 | Pénalités sur achats | 72,00 | |
| 15/05/2026 | 44566 | TVA déductible | 14,40 | |
| 15/05/2026 | 401 | Fournisseurs | | 86,40 |
| 15/05/2026 | 401 | Fournisseurs | 86,40 | |
| 15/05/2026 | 512 | Banque | | 86,40 |

> Les pénalités de retard subies sont des **charges financières** (6815). Elles sont déductibles fiscalement et récupérables en TVA si le fournisseur les facture avec TVA.

---

## 8. Paiement en devises étrangères

### Contexte
Facture enregistrée le 01/03 pour **2 000 USD** (taux : 1 USD = 0,92 € → **1 840 €**). Le paiement intervient le 31/03 (taux : 1 USD = 0,95 € → **1 900 €**).

| | USD | EUR |
|---|---|---|
| Dette à la facture | 2 000 $ | 1 840,00 € |
| Paiement réel | 2 000 $ | 1 900,00 € |
| Perte de change | | +60,00 € |

### Écriture au paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs | 1 840,00 | |
| 31/03/2026 | 666 | Pertes de change | 60,00 | |
| 31/03/2026 | 512 | Banque (2 000 $ × 0,95) | | 1 900,00 |

> Si le taux est plus favorable au paiement (dollar moins cher), on crédite le **766 — Gains de change** à la place du 666.

---

## 9. Paiement par compensation — Avoir fournisseur

### Contexte
L'entreprise doit **1 800 € TTC** à un fournisseur, mais ce dernier lui a accordé un avoir de **540 € TTC** suite à un retour. Elle règle le solde net par virement.

| | Montant TTC |
|---|---|
| Facture due | 1 800,00 € |
| Avoir reçu | -540,00 € |
| **Net à payer** | **1 260,00 €** |

### Écriture de compensation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs (facture) | 1 800,00 | |
| 31/03/2026 | 401 | Fournisseurs (avoir) | | 540,00 |
| 31/03/2026 | 512 | Banque (solde net) | | 1 260,00 |

> Le compte 401 doit être **lettré** : la facture et l'avoir sont rapprochés, le solde payé solde le tout.

---

## 10. Paiement d'une immobilisation

### Contexte
Acquisition d'un équipement pour **12 000 € TTC** (10 000 € HT + 2 000 € TVA 20 %) auprès d'un fournisseur d'immobilisations, réglé à 60 jours.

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

> Le compte **404** est distinct du 401 : il est réservé aux fournisseurs d'immobilisations. La TVA déductible utilise le compte **44562** (et non 44566).

---

## 11. Paiement via lettre de change (effet de commerce)

### Contexte
Facture de **5 000 € TTC**. Le fournisseur tire une **lettre de change** (traite) à 60 jours. L'entreprise accepte la traite et la règle à l'échéance.

### Acceptation de la traite

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 401 | Fournisseurs | 5 000,00 | |
| 01/03/2026 | 403 | Fournisseurs — effets à payer | | 5 000,00 |

> Le transfert du 401 vers le **403** matérialise l'engagement formel de paiement à une date précise. La dette reste mais change de nature juridique.

### Paiement à l'échéance

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 403 | Fournisseurs — effets à payer | 5 000,00 | |
| 30/04/2026 | 512 | Banque | | 5 000,00 |

---

## 12. Chèque émis mais non encaissé par le fournisseur

### Contexte
Un chèque de **800 €** a été émis et comptabilisé le 01/03, mais il n'apparaît pas encore sur le relevé bancaire au 31/03 (fournisseur n'a pas encore encaissé).

### Écriture à l'émission du chèque (01/03)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 401 | Fournisseurs | 800,00 | |
| 01/03/2026 | 5141 | Chèques émis non encore débités | | 800,00 |

> Le compte 401 est soldé dès l'émission du chèque. Le **5141** reste en suspens jusqu'au débit effectif sur le relevé.

### Au rapprochement bancaire (31/03) — Chèque toujours en circulation

> Aucune écriture supplémentaire : le compte 5141 reste ouvert. Il constitue un **écart de rapprochement** à surveiller et à justifier.

### Débit sur le relevé bancaire (en avril)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/04/2026 | 5141 | Chèques émis non encore débités | 800,00 | |
| 10/04/2026 | 512 | Banque | | 800,00 |

---

## 13. Litige fournisseur — Contestation de facture

### Contexte
L'entreprise reçoit une facture de **2 400 € TTC** mais conteste **600 € TTC** (500 € HT) pour marchandises non conformes. Elle règle la partie non contestée.

### Enregistrement de la facture initiale

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 2 000,00 | |
| 01/03/2026 | 44566 | TVA déductible | 400,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 2 400,00 |

### Transfert de la partie litigieuse

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 401 | Fournisseurs | 600,00 | |
| 05/03/2026 | 4018 | Fournisseurs — factures litigieuses | | 600,00 |

### Paiement de la partie non contestée

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 401 | Fournisseurs | 1 800,00 | |
| 05/03/2026 | 512 | Banque | | 1 800,00 |

### Résolution du litige — Avoir accordé par le fournisseur

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 20/03/2026 | 4018 | Fournisseurs — factures litigieuses | 600,00 | |
| 20/03/2026 | 607 | Achats de marchandises (annulation) | | 500,00 |
| 20/03/2026 | 44566 | TVA déductible (annulation) | | 100,00 |

> Le compte **4018** isole la partie contestée du compte 401 courant, permettant un suivi distinct jusqu'à la résolution du litige.

---

## 14. Facture non parvenue (FNP) — Paiement ultérieur

### Contexte
Au 31/12, une livraison de **1 800 € TTC** (1 500 € HT + 300 € TVA 20 %) a été reçue mais la facture n'est pas encore arrivée. Elle parvient et est payée en janvier.

### Régularisation au 31/12

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 607 | Achats de marchandises | 1 500,00 | |
| 31/12/2026 | 44586 | TVA à régulariser (FNP) | 300,00 | |
| 31/12/2026 | 408 | Fournisseurs — FNP | | 1 800,00 |

### Contre-passation au 01/01

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2027 | 408 | Fournisseurs — FNP | 1 800,00 | |
| 01/01/2027 | 607 | Achats de marchandises | | 1 500,00 |
| 01/01/2027 | 44586 | TVA à régulariser | | 300,00 |

### Réception de la vraie facture et paiement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/01/2027 | 607 | Achats de marchandises | 1 500,00 | |
| 10/01/2027 | 44566 | TVA déductible | 300,00 | |
| 10/01/2027 | 401 | Fournisseurs | | 1 800,00 |
| 10/01/2027 | 401 | Fournisseurs | 1 800,00 | |
| 10/01/2027 | 512 | Banque | | 1 800,00 |

---

## 15. Paiement fournisseur intracommunautaire

### Contexte
Achat de **5 000 € HT** auprès d'un fournisseur allemand (TVA autoliquidée 20 %). Paiement par virement SEPA à 30 jours.

### Réception de la facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 5 000,00 | |
| 01/03/2026 | 44566 | TVA déductible (autoliquidée) | 1 000,00 | |
| 01/03/2026 | 4452 | TVA due intracommunautaire | | 1 000,00 |
| 01/03/2026 | 401 | Fournisseurs (montant HT) | | 5 000,00 |

### Paiement à 30 jours (montant HT uniquement)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 401 | Fournisseurs | 5 000,00 | |
| 31/03/2026 | 512 | Banque | | 5 000,00 |

> Le fournisseur étranger est payé **hors TVA** (il ne la collecte pas). La TVA autoliquidée est une opération purement déclarative entre l'entreprise et l'État français.

---

## 16. Remboursement d'un trop-perçu fournisseur

### Contexte
L'entreprise a payé par erreur **300 € en trop** à un fournisseur. Ce dernier rembourse la somme par virement.

### Constatation du trop-versé (au moment du double paiement)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 401 | Fournisseurs | 300,00 | |
| 01/03/2026 | 512 | Banque | | 300,00 |

> Le compte 401 passe en **solde débiteur** : c'est maintenant le fournisseur qui doit de l'argent à l'entreprise.

### Réception du remboursement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/03/2026 | 512 | Banque | 300,00 | |
| 10/03/2026 | 401 | Fournisseurs | | 300,00 |

> Le compte 401 retrouve un **solde nul** après le remboursement. Un solde débiteur prolongé sur le 401 doit alerter : soit un trop-payé, soit un avoir non encore comptabilisé.

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 401 | Fournisseurs | Passif |
| 4018 | Fournisseurs — factures litigieuses | Passif |
| 4091 | Fournisseurs — acomptes versés | Actif |
| 403 | Fournisseurs — effets à payer | Passif |
| 404 | Fournisseurs d'immobilisations | Passif |
| 408 | Fournisseurs — factures non parvenues (FNP) | Passif |
| 512 | Banque | Actif |
| 530 | Caisse | Actif |
| 5141 | Chèques émis non encore débités | Actif transitoire |
| 44562 | TVA déductible sur immobilisations | Actif |
| 44566 | TVA déductible sur ABS | Actif |
| 44586 | TVA à régulariser (FNP) | Actif transitoire |
| 4452 | TVA due intracommunautaire | Passif |
| 607 | Achats de marchandises | Charge |
| 606 | Achats de fournitures | Charge |
| 6815 | Pénalités sur achats | Charge financière |
| 666 | Pertes de change | Charge financière |
| 765 | Escomptes obtenus | Produit financier |
| 766 | Gains de change | Produit financier |

---

## Points clés à retenir

- **401 → 512 :** Le schéma de base de tout paiement fournisseur : on solde la dette (401) par un crédit de la trésorerie (512 ou 530).
- **Lettrage :** Chaque paiement doit être **lettré** avec la facture correspondante dans le grand livre fournisseur pour identifier les dettes encore ouvertes.
- **Acompte (4091) :** Actif tant que la livraison n'a pas eu lieu. Il vient en déduction de la facture définitive à la livraison.
- **404 vs 401 :** Les fournisseurs d'immobilisations ont leur propre compte (404). La TVA déductible associée utilise le 44562.
- **Chèque (5141) :** Compte de transit entre l'émission du chèque et son débit sur le relevé bancaire. Clé pour le rapprochement bancaire.
- **Escompte obtenu (765) :** Produit financier, pas une réduction du coût d'achat. La TVA déductible est ajustée en conséquence.
- **Lettre de change (403) :** Le passage du 401 au 403 matérialise l'engagement formel de paiement. La dette change de nature juridique.
- **Litige (4018) :** Isole la partie contestée pour un suivi distinct jusqu'à résolution. Évite de bloquer le compte 401 courant.
- **FNP (408) :** Rattache la charge à l'exercice de livraison. Contre-passée en début d'exercice suivant avant enregistrement de la vraie facture.
- **Solde débiteur du 401 :** Signal d'alerte — trop-payé ou avoir non comptabilisé à investiguer sans délai.
