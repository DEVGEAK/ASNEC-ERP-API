# Écritures Comptables — Opérations de Caisse
### Tous les cas de figure

---

## Qu'est-ce que la caisse en comptabilité ?

La caisse désigne l'**ensemble des opérations effectuées en espèces (billets et pièces)** détenues physiquement par l'entreprise. Elle est enregistrée dans le compte **530 — Caisse** du plan comptable général.

Contrairement au compte bancaire (512) qui est alimenté et contrôlé par des relevés de l'établissement bancaire, la caisse repose entièrement sur une **gestion physique et manuelle** : chaque billet entrant ou sortant doit correspondre à une pièce justificative et à une écriture comptable.

### But

Enregistrer de manière exhaustive, chronologique et justifiée **tous les mouvements d'espèces** de l'entreprise : encaissements en billets, paiements en liquide, avances, remboursements et versements en banque.

### Importance

- Le solde du compte 530 doit **toujours correspondre au montant physiquement présent** dans la caisse. Tout écart est une anomalie à investiguer immédiatement.
- La caisse est un point de **contrôle interne critique** : les espèces étant le moyen de paiement le plus risqué (vol, erreur, fraude), sa tenue rigoureuse est indispensable.
- Elle alimente le **journal de caisse**, pièce comptable obligatoire retracant chaque mouvement avec sa date, son montant et sa justification.
- Les entreprises soumises à la **TVA** doivent enregistrer chaque vente en espèces avec son détail TVA, notamment via un **logiciel de caisse certifié** (obligation légale depuis 2018 pour les assujettis à la TVA réalisant des ventes aux particuliers).

### À quoi elle sert

- Régler des **petites dépenses courantes** sans passer par le compte bancaire (fournitures, frais de déplacement, pourboires…).
- Encaisser des **paiements en espèces** des clients (commerces de détail, marchés, restauration…).
- Gérer les **avances sur frais** accordées aux salariés.
- Effectuer des **versements en banque** lorsque le solde de caisse devient trop important.
- Suivre les **fonds de caisse** (monnaie de départ mise à disposition pour rendre la monnaie).

### À quel moment elle intervient

| Moment | Déclencheur |
|---|---|
| **À chaque vente** | Encaissement immédiat en espèces d'un client |
| **À chaque achat courant** | Règlement en liquide d'une petite dépense |
| **En début de journée** | Vérification et comptage du fonds de caisse |
| **En fin de journée** | Arrêté de caisse : comptage physique vs solde comptable |
| **Lors d'une avance** | Remise d'espèces à un salarié pour une dépense professionnelle |
| **Lors d'un versement en banque** | Transfert des espèces excédentaires vers le compte bancaire |
| **Lors d'un approvisionnement** | Retrait bancaire pour alimenter la caisse |

---

## Comment se synchronisent encaissements et décaissements ?

Comprendre la caisse, c'est comprendre comment elle s'articule avec les **autres comptes** de l'entreprise. Voici la logique de synchronisation :

```
ENCAISSEMENTS (entrées d'espèces)          DÉCAISSEMENTS (sorties d'espèces)
─────────────────────────────────          ──────────────────────────────────
Client paie en espèces                     Achat payé en espèces
  → 530 Caisse  DÉBIT                        → 530 Caisse  CRÉDIT
  → 707 Ventes  CRÉDIT                       → 607 Achats  DÉBIT

Retrait bancaire (alimente la caisse)      Versement bancaire (vide la caisse)
  → 530 Caisse  DÉBIT                        → 530 Caisse  CRÉDIT
  → 512 Banque  CRÉDIT                       → 512 Banque  DÉBIT

Remboursement de frais avancés             Avance sur frais à un salarié
  → 530 Caisse  DÉBIT                        → 530 Caisse  CRÉDIT
  → 467 Débiteurs CRÉDIT                     → 467 Débiteurs DÉBIT
```

**Règle fondamentale :**
- La caisse est **débitée** (augmente) à chaque **entrée d'espèces**.
- La caisse est **créditée** (diminue) à chaque **sortie d'espèces**.
- Le solde du compte 530 ne peut **jamais être négatif** : on ne peut pas sortir plus d'espèces qu'il n'y en a physiquement.

**Synchronisation avec les autres flux :**

| Opération | Caisse (530) | Compte associé | Sens |
|---|---|---|---|
| Vente en espèces | Débit ↑ | 707 Ventes | Crédit ↓ |
| Achat en espèces | Crédit ↓ | 607/606... Charges | Débit ↑ |
| Retrait bancaire | Débit ↑ | 512 Banque | Crédit ↓ |
| Versement en banque | Crédit ↓ | 512 Banque | Débit ↑ |
| Avance salarié | Crédit ↓ | 467 Débiteurs | Débit ↑ |
| Remboursement salarié | Débit ↑ | 467 Débiteurs | Crédit ↓ |
| Paiement fournisseur | Crédit ↓ | 401 Fournisseurs | Débit ↑ |
| Encaissement client | Débit ↑ | 411 Clients | Crédit ↓ |

---

## Sommaire des scénarios

1. [Vente au comptant en espèces](#1-vente-au-comptant-en-espèces)
2. [Vente journalière — Z de caisse](#2-vente-journalière--z-de-caisse)
3. [Achat payé en espèces](#3-achat-payé-en-espèces)
4. [Règlement d'un fournisseur en espèces](#4-règlement-dun-fournisseur-en-espèces)
5. [Encaissement d'un client en espèces (facture préalable)](#5-encaissement-dun-client-en-espèces--facture-préalable)
6. [Retrait bancaire pour alimenter la caisse](#6-retrait-bancaire-pour-alimenter-la-caisse)
7. [Versement en banque (excédent de caisse)](#7-versement-en-banque--excédent-de-caisse)
8. [Avance sur frais à un salarié](#8-avance-sur-frais-à-un-salarié)
9. [Remboursement de frais par le salarié](#9-remboursement-de-frais-par-le-salarié)
10. [Note de frais réglée en caisse](#10-note-de-frais-réglée-en-caisse)
11. [Fonds de caisse initial](#11-fonds-de-caisse-initial)
12. [Écart de caisse — excédent](#12-écart-de-caisse--excédent)
13. [Écart de caisse — manquant](#13-écart-de-caisse--manquant)
14. [Caisse avec TVA — ticket de caisse détaillé](#14-caisse-avec-tva--ticket-de-caisse-détaillé)
15. [Remboursement client en espèces (avoir)](#15-remboursement-client-en-espèces--avoir)
16. [Petite caisse (fonds fixe)](#16-petite-caisse--fonds-fixe)
17. [Arrêté de caisse journalier](#17-arrêté-de-caisse-journalier)
18. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
19. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Vente au comptant en espèces

### Contexte
Un client règle **120 € TTC** (100 € HT + 20 € TVA 20 %) en espèces dans un commerce de détail.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 100,00 € | 20,00 € | 120,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse | 120,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 100,00 |
| 01/03/2026 | 44571 | TVA collectée | | 20,00 |

> La caisse est **débitée** : les espèces entrent physiquement dans le tiroir-caisse. Le produit et la TVA sont constatés simultanément car le paiement est immédiat.

---

## 2. Vente journalière — Z de caisse

### Contexte
En fin de journée, le **ticket Z** (récapitulatif journalier) d'une caisse enregistreuse indique :
- Ventes TTC : **1 560,00 €**
- dont TVA 20 % : **260,00 €** (sur ventes HT 1 300 €)

> En commerce de détail, on ne comptabilise pas chaque vente unitaire mais le **total journalier** issu du Z de caisse. C'est le document de référence pour l'écriture comptable.

### Écriture journalière

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse | 1 560,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 1 300,00 |
| 01/03/2026 | 44571 | TVA collectée | | 260,00 |

> Le ticket Z doit être **conservé comme pièce justificative**. Depuis 2018, les logiciels de caisse des assujettis TVA réalisant des ventes aux particuliers doivent être certifiés NF525 ou équivalent.

---

## 3. Achat payé en espèces

### Contexte
Achat de fournitures de bureau **48 € TTC** (40 € HT + 8 € TVA 20 %) réglé immédiatement en espèces.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 40,00 € | 8,00 € | 48,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 606 | Achats de fournitures | 40,00 | |
| 01/03/2026 | 44566 | TVA déductible | 8,00 | |
| 01/03/2026 | 530 | Caisse | | 48,00 |

> La caisse est **créditée** : les espèces sortent physiquement. La facture ou le ticket de caisse du fournisseur est **obligatoire** comme pièce justificative, même pour de petits montants.

---

## 4. Règlement d'un fournisseur en espèces

### Contexte
Une facture fournisseur de **300 € TTC** (250 € HT + 50 € TVA 20 %) préalablement enregistrée est réglée en espèces.

### Écriture à la réception de la facture (déjà enregistrée)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 250,00 | |
| 01/03/2026 | 44566 | TVA déductible | 50,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 300,00 |

### Paiement en espèces

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 401 | Fournisseurs | 300,00 | |
| 05/03/2026 | 530 | Caisse | | 300,00 |

> **Attention :** Le paiement en espèces entre professionnels est **plafonné à 1 000 € TTC** en France (décret fiscal). Au-delà, le règlement doit obligatoirement se faire par virement ou chèque.

---

## 5. Encaissement d'un client en espèces (facture préalable)

### Contexte
Un client règle en espèces une facture de **480 € TTC** préalablement enregistrée en compte client (411).

### Écriture à la facturation (déjà enregistrée)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 480,00 | |
| 01/03/2026 | 706 | Prestations de services | | 400,00 |
| 01/03/2026 | 44571 | TVA collectée | | 80,00 |

### Encaissement en espèces

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/03/2026 | 530 | Caisse | 480,00 | |
| 10/03/2026 | 411 | Clients | | 480,00 |

> La **synchronisation** ici est double : le compte 411 (créance client) est soldé, et le compte 530 (caisse) augmente du même montant. Le flux physique des espèces correspond exactement au flux comptable.

---

## 6. Retrait bancaire pour alimenter la caisse

### Contexte
L'entreprise retire **500 €** en espèces au distributeur ou au guichet de banque pour approvisionner la caisse.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse | 500,00 | |
| 01/03/2026 | 512 | Banque | | 500,00 |

> C'est un simple **transfert de trésorerie** entre deux comptes de la classe 5. Aucun produit, aucune charge : l'argent change juste de support physique. Le total de la trésorerie de l'entreprise reste identique.

**Synchronisation 512 ↔ 530 :**
- Le compte 512 (Banque) **diminue** : l'argent quitte le compte bancaire.
- Le compte 530 (Caisse) **augmente** : les espèces arrivent physiquement dans le tiroir.

---

## 7. Versement en banque (excédent de caisse)

### Contexte
En fin de semaine, la caisse contient **2 000 €** d'espèces. L'entreprise verse **1 700 €** en banque pour ne garder que **300 €** de fonds de caisse.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 06/03/2026 | 512 | Banque | 1 700,00 | |
| 06/03/2026 | 530 | Caisse | | 1 700,00 |

> Même logique que le retrait, mais dans le sens inverse. **Synchronisation 530 ↔ 512 :**
> - Le compte 530 (Caisse) **diminue** : les espèces quittent le tiroir.
> - Le compte 512 (Banque) **augmente** : le versement apparaîtra sur le relevé bancaire.

> Il est conseillé de ne pas laisser des montants importants en caisse pour des raisons de **sécurité** et de **contrôle interne**.

---

## 8. Avance sur frais à un salarié

### Contexte
L'entreprise remet **150 €** en espèces à un salarié pour couvrir des frais professionnels (déplacements, repas) lors d'un déplacement.

### Écriture au versement de l'avance

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4256 | Personnel — avances et acomptes | 150,00 | |
| 01/03/2026 | 530 | Caisse | | 150,00 |

> Le compte **4256** constate une **créance sur le salarié** : l'entreprise lui a prêté de l'argent qu'il devra justifier par des justificatifs (tickets, factures) ou rembourser.

**Synchronisation :** La caisse diminue (530 crédité), et une créance interne apparaît (4256 débité). L'argent n'a pas disparu : il est chez le salarié en attente de justification.

---

## 9. Remboursement de frais par le salarié

### Contexte
Suite à son déplacement, le salarié remet **30 €** non utilisés en espèces et présente des justificatifs pour **120 €**.

### Retour des espèces non utilisées

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 530 | Caisse | 30,00 | |
| 05/03/2026 | 4256 | Personnel — avances et acomptes | | 30,00 |

### Comptabilisation des frais justifiés (120 €)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 6251 | Voyages et déplacements | 100,00 | |
| 05/03/2026 | 44566 | TVA déductible (si applicable) | 20,00 | |
| 05/03/2026 | 4256 | Personnel — avances et acomptes | | 120,00 |

> Le compte 4256 est **soldé** : 30 € rendus en caisse + 120 € justifiés = 150 € d'avance initiale. La charge de frais est maintenant enregistrée correctement.

---

## 10. Note de frais réglée en caisse

### Contexte
Un salarié présente une note de frais de **85 € TTC** (repas client : 70,83 € HT + 14,17 € TVA 20 %) et est remboursé immédiatement en espèces.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 05/03/2026 | 6257 | Réceptions et frais de représentation | 70,83 | |
| 05/03/2026 | 44566 | TVA déductible | 14,17 | |
| 05/03/2026 | 530 | Caisse | | 85,00 |

> Contrairement à l'avance (scénario 8), ici le salarié a **avancé lui-même** les frais et est remboursé directement. Pas de passage par le 4256 : on débite directement la charge et on crédite la caisse.

---

## 11. Fonds de caisse initial

### Contexte
À l'ouverture d'un commerce, l'entreprise constitue un **fonds de caisse de 200 €** (monnaie de départ pour rendre la monnaie) en retirant la somme de la banque.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse (fonds de caisse) | 200,00 | |
| 01/03/2026 | 512 | Banque | | 200,00 |

> Le fonds de caisse est un **transfert de trésorerie** comme un retrait ordinaire (scénario 6). Ce montant doit être retrouvé intégralement dans la caisse à tout moment, en dehors des mouvements journaliers.

---

## 12. Écart de caisse — Excédent

### Contexte
En fin de journée, le comptage physique de la caisse révèle **1 250 €** alors que le solde comptable du compte 530 est de **1 230 €**. Il y a un **excédent de 20 €**.

### Écriture de régularisation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse | 20,00 | |
| 01/03/2026 | 7588 | Produits divers de gestion courante | | 20,00 |

> Un excédent peut résulter d'une **erreur de rendu de monnaie** (trop peu rendu au client) ou d'une **recette non enregistrée**. Il est comptabilisé en produit. Une investigation est recommandée avant régularisation.

---

## 13. Écart de caisse — Manquant

### Contexte
En fin de journée, le comptage révèle **870 €** alors que le solde comptable est de **900 €**. Il manque **30 €**.

### Écriture de régularisation

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 6588 | Charges diverses de gestion courante | 30,00 | |
| 01/03/2026 | 530 | Caisse | | 30,00 |

> Un manquant peut résulter d'un **vol, d'une erreur de rendu de monnaie** (trop rendu au client) ou d'une **dépense non enregistrée**. Des écarts récurrents ou importants doivent déclencher un **audit de caisse** et potentiellement une déclaration de sinistre.

---

## 14. Caisse avec TVA — Ticket de caisse détaillé

### Contexte
Une journée de ventes produit un Z de caisse mixte :
- Ventes soumises à TVA 20 % : **800 € HT** → TVA : **160 €** → TTC : **960 €**
- Ventes soumises à TVA 5,5 % : **200 € HT** → TVA : **11 €** → TTC : **211 €**
- Total encaissé : **1 171 €**

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse | 1 171,00 | |
| 01/03/2026 | 707 | Ventes de marchandises (TVA 20 %) | | 800,00 |
| 01/03/2026 | 707 | Ventes de marchandises (TVA 5,5 %) | | 200,00 |
| 01/03/2026 | 44571 | TVA collectée 20 % | | 160,00 |
| 01/03/2026 | 44571 | TVA collectée 5,5 % | | 11,00 |

> Chaque **taux de TVA est distingué** sur la déclaration CA3. Le logiciel de caisse certifié génère automatiquement la ventilation. Si plusieurs produits à taux différents, on ventile les lignes en conséquence.

---

## 15. Remboursement client en espèces (avoir)

### Contexte
Un client retourne un article acheté en espèces le même jour. Remboursement de **60 € TTC** (50 € HT + 10 € TVA 20 %).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 707 | Ventes de marchandises (annulation) | 50,00 | |
| 01/03/2026 | 44571 | TVA collectée (annulation) | 10,00 | |
| 01/03/2026 | 530 | Caisse | | 60,00 |

> C'est l'**écriture inverse** d'une vente en espèces. La caisse diminue, le produit et la TVA collectée sont annulés. Le ticket d'avoir ou le bon de retour sert de pièce justificative.

---

## 16. Petite caisse (fonds fixe)

### Contexte
L'entreprise crée une **petite caisse de 300 €** pour les menues dépenses du bureau. Elle est confiée à un responsable administratif. En fin de mois, les justificatifs présentés totalisent **230 €** et la caisse est reconstituée à 300 €.

### Constitution de la petite caisse

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 5311 | Petite caisse | 300,00 | |
| 01/03/2026 | 512 | Banque | | 300,00 |

> Le compte **5311** est un sous-compte de la caisse dédié à la petite caisse. Il permet un suivi séparé du fond de caisse principal (530).

### Comptabilisation des dépenses sur présentation des justificatifs

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 606 | Achats de fournitures (ex : 120 € HT) | 120,00 | |
| 31/03/2026 | 6251 | Frais de déplacement (ex : 71,67 € HT) | 71,67 | |
| 31/03/2026 | 44566 | TVA déductible | 38,33 | |
| 31/03/2026 | 5311 | Petite caisse | | 230,00 |

### Reconstitution de la petite caisse à 300 €

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 5311 | Petite caisse | 230,00 | |
| 31/03/2026 | 512 | Banque | | 230,00 |

> La petite caisse retrouve son niveau de **300 €**. Ce système dit du **fonds fixe** permet de ne comptabiliser les charges qu'à la présentation des justificatifs, et de reconstituer le fonds exactement du montant dépensé justifié.

---

## 17. Arrêté de caisse journalier

### Contexte
Procédure de fin de journée pour une boutique. Résumé de la journée :
- Fonds de caisse au matin : **200 €**
- Ventes encaissées (Z de caisse) : **1 560 €** TTC
- Remboursements clients : **60 €** TTC
- Achat de fournitures en espèces : **48 €** TTC
- Versement en banque : **1 400 €**
- **Solde théorique attendu : 200 + 1 560 - 60 - 48 - 1 400 = 252 €**
- **Solde physique compté : 252 €** ✓ — Caisse en équilibre

### Récapitulatif des écritures de la journée

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 530 | Caisse — Ventes journalières (Z) | 1 560,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 1 300,00 |
| 01/03/2026 | 44571 | TVA collectée | | 260,00 |
| 01/03/2026 | 707 | Ventes — remboursement client | 50,00 | |
| 01/03/2026 | 44571 | TVA collectée — remboursement | 10,00 | |
| 01/03/2026 | 530 | Caisse — remboursement | | 60,00 |
| 01/03/2026 | 606 | Achats fournitures | 40,00 | |
| 01/03/2026 | 44566 | TVA déductible | 8,00 | |
| 01/03/2026 | 530 | Caisse — achat fournitures | | 48,00 |
| 01/03/2026 | 512 | Banque — versement caisse | 1 400,00 | |
| 01/03/2026 | 530 | Caisse — versement banque | | 1 400,00 |

### Vérification du solde du compte 530

| Mouvement | Débit (€) | Crédit (€) |
|---|---|---|
| Solde d'ouverture (fonds de caisse) | 200,00 | |
| Ventes journalières | 1 560,00 | |
| Remboursement client | | 60,00 |
| Achat fournitures | | 48,00 |
| Versement en banque | | 1 400,00 |
| **Solde de clôture** | **252,00** | |

> L'arrêté de caisse est l'opération de **contrôle quotidien indispensable**. Si le solde physique diffère du solde comptable, on applique les scénarios 12 ou 13 (écart excédentaire ou manquant).

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 530 | Caisse (principale) | Actif |
| 5311 | Petite caisse (fonds fixe) | Actif |
| 512 | Banque | Actif |
| 411 | Clients | Actif |
| 401 | Fournisseurs | Passif |
| 4256 | Personnel — avances et acomptes | Actif |
| 44566 | TVA déductible sur ABS | Actif |
| 44571 | TVA collectée | Passif |
| 606 | Achats de fournitures | Charge |
| 607 | Achats de marchandises | Charge |
| 6251 | Voyages et déplacements | Charge |
| 6257 | Réceptions — frais de représentation | Charge |
| 6588 | Charges diverses de gestion courante | Charge |
| 6815 | Pénalités sur achats | Charge financière |
| 706 | Prestations de services | Produit |
| 707 | Ventes de marchandises | Produit |
| 7588 | Produits divers de gestion courante | Produit |

---

## Points clés à retenir

- **Solde 530 jamais négatif :** On ne peut pas sortir plus d'espèces qu'il n'y en a physiquement dans le tiroir. Un solde créditeur du 530 est une **anomalie comptable** grave.
- **Synchronisation 530 ↔ 512 :** Tout retrait bancaire débite la caisse et crédite la banque ; tout versement bancaire crédite la caisse et débite la banque. Le total de la trésorerie reste inchangé.
- **Pièce justificative obligatoire :** Chaque mouvement de caisse doit être appuyé d'un justificatif (ticket, facture, bon de remise). Sans justificatif, la dépense peut être requalifiée en avantage en nature ou charges non déductibles.
- **Plafond espèces B2B :** Le règlement en espèces entre professionnels est **limité à 1 000 € TTC** par transaction. Au-delà → obligation de paiement scripturaux (virement, chèque).
- **Arrêté de caisse quotidien :** Comparer systématiquement le solde physique (comptage) au solde comptable (530). Tout écart doit être investigué et régularisé le jour même.
- **Logiciel de caisse certifié :** Depuis le 01/01/2018, les assujettis TVA réalisant des ventes aux particuliers (B2C) doivent utiliser un logiciel ou système de caisse certifié NF525 pour prévenir la fraude à la TVA.
- **Petite caisse (5311) :** Sous-compte de la caisse pour les menues dépenses. La reconstitution du fonds fixe est déclenchée par la remise des justificatifs, garantissant que toute dépense est documentée.
- **Écarts de caisse :** Un excédent va en produits divers (7588), un manquant va en charges diverses (6588). Des écarts répétés sont un signal de fraude ou de défaillance de procédure interne.
- **Avances salariés (4256) :** La caisse diminue mais une créance sur le salarié apparaît. Le compte 4256 ne se solde que lorsque les justificatifs sont remis ou que les espèces non utilisées sont rendues.
