# Écritures Comptables — Encaissement Client
### Tous les cas de figure

---

## Qu'est-ce que l'encaissement client ?

L'encaissement client désigne l'**opération comptable qui constate la réception effective d'un paiement de la part d'un client**, en règlement total ou partiel d'une créance détenue par l'entreprise.

### But

Enregistrer de manière fiable et chronologique **toutes les entrées de trésorerie provenant de l'activité commerciale**, qu'il s'agisse du règlement d'une facture, d'un acompte, d'un remboursement ou d'un virement tardif.

### Importance

L'encaissement client est au cœur de la **santé financière de l'entreprise** :
- Il transforme une créance (un droit à recevoir) en trésorerie réelle (de l'argent disponible).
- Il permet de suivre les **délais de paiement clients** et d'anticiper les risques d'impayés.
- Il alimente les **tableaux de flux de trésorerie** et les prévisions de trésorerie.
- Il constitue une **pièce justificative obligatoire** pour l'administration fiscale en cas de contrôle.

### À quoi il sert

- Solder le **compte client (411)** après règlement d'une facture.
- Alimenter les comptes de **trésorerie** (512 Banque, 530 Caisse, 514 Chèques à encaisser…).
- Détecter les **écarts de règlement** (escomptes, litiges, différences de change).
- Alimenter le **lettrage** des comptes clients pour distinguer les créances soldées des créances en attente.

### À quel moment il intervient

| Moment | Déclencheur |
|---|---|
| **À la commande** | Réception d'un acompte avant livraison |
| **À la livraison** | Règlement comptant lors de la remise de la marchandise |
| **À l'échéance** | Virement ou chèque reçu à la date convenue (30, 45, 60 jours…) |
| **En retard** | Paiement après relance (avec ou sans pénalités) |
| **Partiellement** | Règlement partiel, solde restant en attente |
| **Par compensation** | Créance client soldée par un avoir ou une dette croisée |

---

## Sommaire des scénarios

1. [Encaissement simple — règlement d'une facture](#1-encaissement-simple--règlement-dune-facture)
2. [Encaissement au comptant (sans facture préalable)](#2-encaissement-au-comptant--sans-passage-par-le-411)
3. [Encaissement par chèque](#3-encaissement-par-chèque)
4. [Encaissement partiel](#4-encaissement-partiel)
5. [Acompte reçu avant facturation](#5-acompte-reçu-avant-facturation)
6. [Encaissement avec escompte de règlement](#6-encaissement-avec-escompte-de-règlement)
7. [Encaissement en retard avec pénalités](#7-encaissement-en-retard-avec-pénalités)
8. [Encaissement en devises étrangères](#8-encaissement-en-devises-étrangères)
9. [Encaissement par compensation (avoir)](#9-encaissement-par-compensation--avoir)
10. [Encaissement via affacturage](#10-encaissement-via-affacturage)
11. [Impayé — chèque sans provision](#11-impayé--chèque-sans-provision)
12. [Impayé — virement non reçu à l'échéance](#12-impayé--virement-non-reçu-à-léchéance)
13. [Passage en client douteux et dépréciation](#13-passage-en-client-douteux-et-dépréciation)
14. [Recouvrement après provision](#14-recouvrement-après-provision)
15. [Créance définitivement irrécouvrable](#15-créance-définitivement-irrécouvrable)
16. [Produit à recevoir (FAE) — Encaissement ultérieur](#16-produit-à-recevoir-fae--encaissement-ultérieur)
17. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
18. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Encaissement simple — Règlement d'une facture

### Contexte
Une facture de **2 400 € TTC** (2 000 € HT + 400 € TVA 20 %) a été émise le 01/03. Le client règle par virement à l'échéance le 31/03.

### Écriture à la facturation (01/03)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 2 400,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 2 000,00 |
| 01/03/2026 | 44571 | TVA collectée | | 400,00 |

### Écriture à l'encaissement (31/03)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 512 | Banque | 2 400,00 | |
| 31/03/2026 | 411 | Clients | | 2 400,00 |

> Le compte 411 est **soldé** : la créance est éteinte. L'opération de lettrage dans le grand livre permet de relier la facture à son paiement.

---

## 2. Encaissement au comptant — Sans passage par le 411

### Contexte
Vente au comptant de **600 € TTC** (500 € HT + 100 € TVA 20 %) payée immédiatement par carte bancaire.

### Écriture unique

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 600,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 500,00 |
| 01/03/2026 | 44571 | TVA collectée | | 100,00 |

> Quand le paiement est **simultané à la vente**, on ne passe pas par le 411 : on crédite directement le produit et la TVA. En espèces → utiliser le **530 Caisse**.

---

## 3. Encaissement par chèque

### Contexte
Réception d'un chèque de **1 200 € TTC** en règlement d'une facture. Le chèque est remis à l'encaissement le lendemain.

### Étape 1 — Réception du chèque (avant remise en banque)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 5112 | Chèques à encaisser | 1 200,00 | |
| 01/03/2026 | 411 | Clients | | 1 200,00 |

### Étape 2 — Remise en banque

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 02/03/2026 | 512 | Banque | 1 200,00 | |
| 02/03/2026 | 5112 | Chèques à encaisser | | 1 200,00 |

> Le compte **5112** est un compte de transit entre la réception physique du chèque et sa comptabilisation sur le relevé bancaire. Il permet de réconcilier les décalages de valeur.

---

## 4. Encaissement partiel

### Contexte
Facture de **3 600 € TTC**. Le client règle **2 000 €** à l'échéance et annonce payer le solde dans 15 jours.

### Encaissement partiel

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 512 | Banque | 2 000,00 | |
| 31/03/2026 | 411 | Clients | | 2 000,00 |

> Le compte 411 reste ouvert avec un **solde débiteur de 1 600 €**. Le règlement du solde interviendra plus tard.

### Encaissement du solde (15 jours plus tard)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/04/2026 | 512 | Banque | 1 600,00 | |
| 31/03/2026 | 411 | Clients | | 1 600,00 |

---

## 5. Acompte reçu avant facturation

### Contexte
Un client verse **1 200 € TTC** d'acompte (1 000 € HT + 200 € TVA 20 %) avant la livraison d'une commande de **6 000 € TTC**.

### Réception de l'acompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 1 200,00 | |
| 01/03/2026 | 4191 | Clients — acomptes reçus | | 1 000,00 |
| 01/03/2026 | 44571 | TVA collectée | | 200,00 |

> Le compte **4191** est un **passif** : c'est une dette envers le client tant que la livraison n'a pas eu lieu. La TVA est exigible dès l'encaissement.

### Facturation finale à la livraison

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 411 | Clients | 6 000,00 | |
| 15/03/2026 | 707 | Ventes de marchandises | | 5 000,00 |
| 15/03/2026 | 44571 | TVA collectée | | 1 000,00 |

### Imputation de l'acompte et encaissement du solde

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/03/2026 | 4191 | Clients — acomptes reçus | 1 000,00 | |
| 15/03/2026 | 44571 | TVA collectée (annulation doublon acompte) | 200,00 | |
| 15/03/2026 | 512 | Banque (solde) | 4 800,00 | |
| 15/03/2026 | 411 | Clients | | 6 000,00 |

---

## 6. Encaissement avec escompte de règlement

### Contexte
Facture de **1 200 € TTC** (1 000 € HT + 200 € TVA). Le client bénéficie d'un **escompte de 2 %** pour paiement immédiat, soit **24 € TTC** de remise (20 € HT + 4 € TVA).

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| Facture initiale | 1 000,00 € | 200,00 € | 1 200,00 € |
| Escompte (2 %) | -20,00 € | -4,00 € | -24,00 € |
| **Net encaissé** | **980,00 €** | **196,00 €** | **1 176,00 €** |

### Encaissement avec constatation de l'escompte

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 1 176,00 | |
| 01/03/2026 | 665 | Escomptes accordés | 20,00 | |
| 01/03/2026 | 44571 | TVA collectée (annulation 4 €) | 4,00 | |
| 01/03/2026 | 411 | Clients | | 1 200,00 |

> L'escompte accordé est une **charge financière** (665), et non une réduction de chiffre d'affaires. La TVA collectée est ajustée du montant correspondant à l'escompte.

---

## 7. Encaissement en retard avec pénalités

### Contexte
Facture de **2 400 € TTC** réglée avec **30 jours de retard**. Des pénalités de retard de **48 € HT** (TVA 20 % = 9,60 €, soit **57,60 € TTC**) sont facturées conformément aux CGV.

### Encaissement de la facture initiale

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 512 | Banque | 2 400,00 | |
| 30/04/2026 | 411 | Clients | | 2 400,00 |

### Facturation des pénalités de retard

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 411 | Clients (pénalités) | 57,60 | |
| 30/04/2026 | 7635 | Pénalités sur créances | | 48,00 |
| 30/04/2026 | 44571 | TVA collectée | | 9,60 |

### Encaissement des pénalités

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/05/2026 | 512 | Banque | 57,60 | |
| 05/05/2026 | 411 | Clients | | 57,60 |

> Les pénalités de retard sont des **produits financiers** (7635). Elles sont soumises à TVA et doivent figurer dans les CGV ou sur la facture.

---

## 8. Encaissement en devises étrangères

### Contexte
Facture émise le 01/03 pour **3 000 USD** (taux : 1 USD = 0,92 € → **2 760 €**). Le client règle le 31/03 (taux : 1 USD = 0,89 € → **2 670 €**).

| | USD | EUR |
|---|---|---|
| Créance à la facture | 3 000 $ | 2 760,00 € |
| Encaissement réel | 3 000 $ | 2 670,00 € |
| Perte de change | | -90,00 € |

### Écriture à l'encaissement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 512 | Banque (3 000 $ × 0,89) | 2 670,00 | |
| 31/03/2026 | 666 | Pertes de change | 90,00 | |
| 31/03/2026 | 411 | Clients | | 2 760,00 |

> Si le taux est plus favorable à l'encaissement → **766 Gains de change** au crédit à la place du 666.

---

## 9. Encaissement par compensation — Avoir

### Contexte
Le client a une facture de **1 200 € TTC** à régler, mais l'entreprise lui a également émis un avoir de **360 € TTC** pour un retour. Le client règle le solde net par virement.

| | Montant TTC |
|---|---|
| Facture due | 1 200,00 € |
| Avoir accordé | -360,00 € |
| **Net à encaisser** | **840,00 €** |

### Écriture de compensation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 512 | Banque (solde net) | 840,00 | |
| 31/03/2026 | 411 | Clients (avoir) | 360,00 | |
| 31/03/2026 | 411 | Clients (facture) | | 1 200,00 |

> Le compte 411 doit être **lettré** : la facture et l'avoir sont rapprochés, le solde encaissé solde le tout.

---

## 10. Encaissement via affacturage

### Contexte
L'entreprise cède une créance de **10 000 € TTC** à un factor (société d'affacturage). Le factor verse **95 %** immédiatement (9 500 €) et retient **5 %** en garantie (500 €). Des frais d'affacturage de **150 € HT** sont prélevés.

| | Montant |
|---|---|
| Créance cédée | 10 000,00 € |
| Avance versée (95 %) | 9 500,00 € |
| Retenue de garantie (5 %) | 500,00 € |
| Frais d'affacturage | 150,00 € HT |

### Cession de la créance au factor

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4671 | Factor — compte courant | 10 000,00 | |
| 01/03/2026 | 411 | Clients | | 10 000,00 |

### Réception de l'avance (95 %)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 9 500,00 | |
| 01/03/2026 | 4671 | Factor — compte courant | | 9 500,00 |

### Déduction des frais d'affacturage

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 6225 | Frais d'affacturage | 150,00 | |
| 01/03/2026 | 44566 | TVA déductible (si applicable) | 30,00 | |
| 01/03/2026 | 4671 | Factor — compte courant | | 180,00 |

### Déblocage de la retenue de garantie (après paiement client au factor)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 512 | Banque | 320,00 | |
| 30/04/2026 | 4671 | Factor — compte courant | | 320,00 |

> Le compte **4671** centralise toutes les opérations avec le factor. Le solde correspond aux fonds encore détenus par ce dernier.

---

## 11. Impayé — Chèque sans provision

### Contexte
Un chèque de **1 200 €** encaissé en banque est **retourné impayé** par la banque (provision insuffisante).

### Retour du chèque impayé par la banque

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 411 | Clients (réouverture de la créance) | 1 200,00 | |
| 05/03/2026 | 512 | Banque | | 1 200,00 |

### Frais bancaires liés au rejet

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 6278 | Autres frais bancaires | 30,00 | |
| 05/03/2026 | 512 | Banque | | 30,00 |

> La créance est **réouverte** : le client doit de nouveau la totalité de la facture. On peut ensuite lui refacturer les frais de rejet selon les CGV.

---

## 12. Impayé — Virement non reçu à l'échéance

### Contexte
Facture de **3 600 € TTC** arrivée à échéance le 31/03, aucun virement reçu. L'entreprise envoie une première relance.

> Aucune écriture comptable n'est nécessaire à ce stade : la créance reste en **411** avec son solde initial. La relance est une action de gestion, pas une opération comptable.

### Si des frais de relance sont facturés au client

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/04/2026 | 411 | Clients | 60,00 | |
| 05/04/2026 | 7635 | Pénalités sur créances | | 50,00 |
| 05/04/2026 | 44571 | TVA collectée | | 10,00 |

---

## 13. Passage en client douteux et dépréciation

### Contexte
Après plusieurs relances infructueuses, la créance de **3 600 € TTC** (3 000 € HT) est classée douteuse. L'entreprise déprécie **70 %** du montant HT.

### Transfert en client douteux

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 416 | Clients douteux ou litigieux | 3 600,00 | |
| 30/04/2026 | 411 | Clients | | 3 600,00 |

### Dotation à la dépréciation (70 % du HT)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 6817 | Dotation aux dépréciations créances | 2 100,00 | |
| 31/12/2026 | 4916 | Dépréciation des comptes clients | | 2 100,00 |

> La dépréciation se calcule sur le **montant HT uniquement**. La TVA reste récupérable si la perte est avérée officiellement.

---

## 14. Recouvrement après provision

### Contexte
Le client classé douteux règle finalement la totalité de sa créance (**3 600 € TTC**).

### Encaissement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/2027 | 512 | Banque | 3 600,00 | |
| 15/06/2027 | 416 | Clients douteux | | 3 600,00 |

### Reprise de la dépréciation devenue sans objet

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/06/2027 | 4916 | Dépréciation clients | 2 100,00 | |
| 15/06/2027 | 7817 | Reprises sur dépréciations | | 2 100,00 |

> La reprise de provision **augmente le résultat** de l'exercice au moment du recouvrement.

---

## 15. Créance définitivement irrécouvrable

### Contexte
Le client est déclaré en **liquidation judiciaire**. La créance de **3 600 € TTC** (3 000 € HT + 600 € TVA) est officiellement irrécouvrable.

### Constatation de la perte et récupération de la TVA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/06/2027 | 654 | Pertes sur créances irrécouvrables | 3 000,00 | |
| 30/06/2027 | 44571 | TVA collectée (récupérée) | 600,00 | |
| 30/06/2027 | 4916 | Reprise dépréciation | 2 100,00 | |
| 30/06/2027 | 416 | Clients douteux | | 3 600,00 |
| 30/06/2027 | 7817 | Reprises sur dépréciations | | 2 100,00 |

> La TVA collectée initialement déclarée peut être **récupérée** si la créance est officiellement irrécouvrable (certificat d'irrécouvrabilité ou procédure collective). Il faut envoyer une facture rectificative avec la mention "Créance irrécouvrable" au client.

---

## 16. Produit à recevoir (FAE) — Encaissement ultérieur

### Contexte
Au 31/12, une **Facture à Établir (FAE)** de **4 800 € TTC** (4 000 € HT + 800 € TVA) a été constatée pour une prestation réalisée mais non facturée. La facture est émise et encaissée en janvier.

### Rappel — écriture de régularisation au 31/12

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 418 | Clients — FAE | 4 800,00 | |
| 31/12/2026 | 706 | Prestations de services | | 4 000,00 |
| 31/12/2026 | 44571 | TVA collectée | | 800,00 |

### Contre-passation au 01/01 et émission de la vraie facture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/01/2027 | 706 | Prestations de services | 4 000,00 | |
| 01/01/2027 | 44571 | TVA collectée | 800,00 | |
| 01/01/2027 | 418 | Clients — FAE | | 4 800,00 |
| 01/01/2027 | 411 | Clients | 4 800,00 | |
| 01/01/2027 | 706 | Prestations de services | | 4 000,00 |
| 01/01/2027 | 44571 | TVA collectée | | 800,00 |

### Encaissement en janvier

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 20/01/2027 | 512 | Banque | 4 800,00 | |
| 20/01/2027 | 411 | Clients | | 4 800,00 |

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 411 | Clients | Actif |
| 4191 | Clients — acomptes reçus | Passif |
| 416 | Clients douteux ou litigieux | Actif |
| 418 | Clients — factures à établir (FAE) | Actif |
| 4916 | Dépréciation des comptes clients | Actif (-) |
| 4671 | Factor — compte courant | Variable |
| 5112 | Chèques à encaisser | Actif |
| 512 | Banque | Actif |
| 530 | Caisse | Actif |
| 44571 | TVA collectée | Passif |
| 665 | Escomptes accordés | Charge financière |
| 666 | Pertes de change | Charge financière |
| 6225 | Frais d'affacturage | Charge |
| 6278 | Autres frais bancaires | Charge |
| 6817 | Dotation aux dépréciations créances | Charge |
| 654 | Pertes sur créances irrécouvrables | Charge exceptionnelle |
| 706 | Prestations de services | Produit |
| 707 | Ventes de marchandises | Produit |
| 7635 | Pénalités sur créances | Produit financier |
| 766 | Gains de change | Produit financier |
| 7817 | Reprises sur dépréciations | Produit |

---

## Points clés à retenir

- **411 → 512 :** Le schéma de base de tout encaissement : on solde la créance client (411) par un débit de la trésorerie (512 ou 530).
- **Lettrage :** Chaque encaissement doit être **lettré** avec la facture correspondante dans le grand livre client pour suivre les créances encore ouvertes.
- **Acompte (4191) :** Passif tant que la livraison n'est pas effectuée. La TVA est exigible dès l'encaissement de l'acompte pour les ventes de biens.
- **Chèque (5112) :** Compte de transit entre réception physique et inscription sur le relevé bancaire.
- **Escompte de règlement (665) :** Charge financière, pas une réduction de CA. La TVA collectée est ajustée en conséquence.
- **Impayé :** La créance est réouverte en 411 (ou transférée en 416 si douteux). Aucune écriture pour une simple relance.
- **Créance douteuse :** Dépréciation sur le montant HT uniquement. La TVA reste récupérable en cas d'irrécouvrabilité officielle.
- **Affacturage :** La créance est transférée au factor via un compte de liaison (4671). Les frais sont enregistrés en charges (6225).
- **FAE :** Permet de rattacher le produit à l'exercice de réalisation, indépendamment de la date de facturation.
