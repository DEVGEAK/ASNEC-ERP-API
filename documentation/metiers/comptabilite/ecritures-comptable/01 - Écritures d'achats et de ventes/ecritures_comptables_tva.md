# Écritures Comptables — TVA Collectée et Déductible
### Tous les cas de figure

---

## Sommaire

1. [Principes fondamentaux de la TVA](#1-principes-fondamentaux-de-la-tva)
2. [TVA collectée sur ventes](#2-tva-collectée-sur-ventes)
3. [TVA déductible sur achats de biens](#3-tva-déductible-sur-achats-de-biens)
4. [TVA déductible sur immobilisations](#4-tva-déductible-sur-immobilisations)
5. [TVA déductible sur services](#5-tva-déductible-sur-services)
6. [Déclaration de TVA (CA3) — TVA à payer](#6-déclaration-de-tva-ca3--tva-à-payer)
7. [Déclaration de TVA (CA3) — Crédit de TVA](#7-déclaration-de-tva-ca3--crédit-de-tva)
8. [Remboursement de crédit de TVA](#8-remboursement-de-crédit-de-tva)
9. [TVA sur encaissements (prestations de services)](#9-tva-sur-encaissements--prestations-de-services)
10. [TVA intracommunautaire — Autoliquidation achat](#10-tva-intracommunautaire--autoliquidation-achat)
11. [TVA intracommunautaire — Vente exonérée](#11-tva-intracommunautaire--vente-exonérée)
12. [TVA sur importation (hors UE)](#12-tva-sur-importation-hors-ue)
13. [TVA non déductible (véhicules de tourisme, cadeaux…)](#13-tva-non-déductible)
14. [Regularisation — TVA sur avoir client](#14-régularisation--tva-sur-avoir-client)
15. [Régularisation — TVA sur avoir fournisseur](#15-régularisation--tva-sur-avoir-fournisseur)
16. [TVA sur acomptes](#16-tva-sur-acomptes)
17. [Prorata de déduction (assujetti partiel)](#17-prorata-de-déduction--assujetti-partiel)
18. [Régularisation annuelle du prorata](#18-régularisation-annuelle-du-prorata)
19. [Récapitulatif des comptes](#récapitulatif-des-comptes-utilisés)
20. [Points clés à retenir](#points-clés-à-retenir)

---

## 1. Principes fondamentaux de la TVA

La TVA est un impôt **neutre pour l'entreprise** : elle la collecte pour le compte de l'État sur ses ventes, et la récupère sur ses achats.

| Flux | Compte | Sens | Signification |
|---|---|---|---|
| Vente (TVA facturée au client) | 44571 | **Crédit** (dette envers l'État) | TVA collectée |
| Achat de biens/services | 44566 | **Débit** (créance sur l'État) | TVA déductible sur ABS |
| Achat d'immobilisation | 44562 | **Débit** (créance sur l'État) | TVA déductible sur immobilisations |

**Calcul de la TVA à payer :**
> TVA à décaisser = TVA collectée (44571) − TVA déductible (44566 + 44562)

---

## 2. TVA collectée sur ventes

### Contexte
Vente de **2 000 € HT** de marchandises (TVA 20 %) à un client.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 2 000,00 € | 400,00 € | 2 400,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 2 400,00 | |
| 01/03/2026 | 707 | Ventes de marchandises | | 2 000,00 |
| 01/03/2026 | 44571 | TVA collectée | | 400,00 |

> Le compte **44571** augmente au crédit à chaque vente. Il représente une dette envers l'État qui sera soldée lors de la déclaration CA3.

---

## 3. TVA déductible sur achats de biens

### Contexte
Achat de **1 500 € HT** de marchandises (TVA 20 %) auprès d'un fournisseur.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 1 500,00 € | 300,00 € | 1 800,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 1 500,00 | |
| 01/03/2026 | 44566 | TVA déductible sur ABS | 300,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 1 800,00 |

> Le compte **44566** augmente au débit à chaque achat. Il représente une créance sur l'État qui viendra en déduction de la TVA collectée.

---

## 4. TVA déductible sur immobilisations

### Contexte
Achat d'une machine industrielle pour **10 000 € HT** (TVA 20 %).

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 10 000,00 € | 2 000,00 € | 12 000,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2154 | Matériel industriel | 10 000,00 | |
| 01/03/2026 | 44562 | TVA déductible sur immobilisations | 2 000,00 | |
| 01/03/2026 | 404 | Fournisseurs d'immobilisations | | 12 000,00 |

> Les achats d'immobilisations utilisent le compte **44562** (et non 44566) pour distinguer la TVA sur biens courants de celle sur investissements. Les deux sont déductibles mais apparaissent sur des lignes séparées de la CA3.

---

## 5. TVA déductible sur services

### Contexte
Facture d'honoraires d'un expert-comptable : **800 € HT** (TVA 20 %).

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 800,00 € | 160,00 € | 960,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 6226 | Honoraires | 800,00 | |
| 01/03/2026 | 44566 | TVA déductible sur ABS | 160,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 960,00 |

> Pour les **prestations de services**, la TVA déductible naît à la **date de paiement** (régime de droit commun), sauf si le prestataire a opté pour les débits. En pratique, on l'enregistre à réception de la facture si le paiement est proche.

---

## 6. Déclaration de TVA (CA3) — TVA à payer

### Contexte
En fin de mois, l'entreprise établit sa déclaration CA3 :
- TVA collectée (44571) : **3 200,00 €**
- TVA déductible sur ABS (44566) : **1 800,00 €**
- TVA déductible sur immobilisations (44562) : **500,00 €**
- **TVA nette à payer : 900,00 €**

### Écriture de déclaration

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 44571 | TVA collectée | 3 200,00 | |
| 31/03/2026 | 44566 | TVA déductible sur ABS | | 1 800,00 |
| 31/03/2026 | 44562 | TVA déductible sur immobilisations | | 500,00 |
| 31/03/2026 | 44551 | TVA à décaisser | | 900,00 |

### Paiement de la TVA

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 20/04/2026 | 44551 | TVA à décaisser | 900,00 | |
| 20/04/2026 | 512 | Banque | | 900,00 |

> Le compte **44551** est transitoire : il constate la dette fiscale entre la date de dépôt de la déclaration et la date de paiement effectif.

---

## 7. Déclaration de TVA (CA3) — Crédit de TVA

### Contexte
Ce mois-ci, les achats sont supérieurs aux ventes :
- TVA collectée (44571) : **1 000,00 €**
- TVA déductible sur ABS (44566) : **1 400,00 €**
- TVA déductible sur immobilisations (44562) : **800,00 €**
- **Crédit de TVA : 1 200,00 €**

### Écriture de déclaration

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 44571 | TVA collectée | 1 000,00 | |
| 31/03/2026 | 44567 | Crédit de TVA à reporter | 1 200,00 | |
| 31/03/2026 | 44566 | TVA déductible sur ABS | | 1 400,00 |
| 31/03/2026 | 44562 | TVA déductible sur immobilisations | | 800,00 |

> Le compte **44567** constate le crédit de TVA. Il peut être reporté sur la déclaration suivante ou faire l'objet d'une demande de remboursement.

### Report sur la déclaration du mois suivant

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 30/04/2026 | 44566 | TVA déductible (crédit reporté) | 1 200,00 | |
| 30/04/2026 | 44567 | Crédit de TVA à reporter | | 1 200,00 |

---

## 8. Remboursement de crédit de TVA

### Contexte
L'entreprise demande le remboursement de son crédit de TVA de **1 200,00 €** auprès des impôts.

### Demande de remboursement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/04/2026 | 44583 | Remboursement de TVA demandé | 1 200,00 | |
| 01/04/2026 | 44567 | Crédit de TVA à reporter | | 1 200,00 |

### Réception du virement de remboursement

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 20/04/2026 | 512 | Banque | 1 200,00 | |
| 20/04/2026 | 44583 | Remboursement de TVA demandé | | 1 200,00 |

> Le remboursement est possible mensuellement si le crédit est ≥ 760 €, ou trimestriellement. Le compte 44583 est un compte d'attente entre la demande et le virement.

---

## 9. TVA sur encaissements — Prestations de services

### Contexte
Une société de conseil facture **3 000 € HT** (TVA 20 %) le 01/03. Elle est soumise à la TVA sur **encaissements** (régime de droit commun pour les services). Le client paie le 15/04.

### Émission de la facture (pas de TVA collectée encore)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 3 600,00 | |
| 01/03/2026 | 706 | Prestations de services | | 3 000,00 |
| 01/03/2026 | 44571 | TVA collectée en attente | | 600,00 |

> On peut utiliser le compte **44571** dès la facturation si l'on suit les débits (option courante en B2B). Sans cette option, on utilise le compte **44574 — TVA collectée sur encaissements** jusqu'au paiement.

### Encaissement le 15/04 (TVA devient exigible)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 15/04/2026 | 512 | Banque | 3 600,00 | |
| 15/04/2026 | 411 | Clients | | 3 600,00 |

> Avec le régime de l'encaissement strict (44574), on transfère la TVA en 44571 au moment du paiement. Avec l'option des débits, la TVA est due dès la facturation.

---

## 10. TVA intracommunautaire — Autoliquidation achat

### Contexte
Achat de **5 000 € HT** de marchandises auprès d'un fournisseur espagnol (TVA autoliquidée 20 %).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 5 000,00 | |
| 01/03/2026 | 44566 | TVA déductible (autoliquidée) | 1 000,00 | |
| 01/03/2026 | 4452 | TVA due intracommunautaire | | 1 000,00 |
| 01/03/2026 | 401 | Fournisseurs (HT uniquement) | | 5 000,00 |

> Les comptes 44566 et 4452 se compensent : impact nul pour une entreprise pleinement assujettie. Les deux montants doivent figurer sur la déclaration CA3 (lignes A2/B2 et 08/20).

### Lors de la déclaration CA3 mensuelle

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/03/2026 | 4452 | TVA due intracommunautaire | 1 000,00 | |
| 31/03/2026 | 44566 | TVA déductible (annulée) | | 1 000,00 |

---

## 11. TVA intracommunautaire — Vente exonérée

### Contexte
Vente de **8 000 € HT** à un client allemand assujetti (numéros de TVA intracommunautaires valides).

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 411 | Clients | 8 000,00 | |
| 01/03/2026 | 7071 | Ventes intracommunautaires | | 8 000,00 |

> Pas de TVA collectée. Le chiffre d'affaires est déclaré en **CA3 ligne E2** (livraisons intracommunautaires exonérées). L'acheteur autoliquide dans son pays.

---

## 12. TVA sur importation (hors UE)

### Contexte
Importation de marchandises depuis la Chine pour **4 000 € HT**. La TVA à l'import (20 %) est désormais autoliquidée directement sur la CA3 depuis le 01/01/2022 (plus de paiement à la douane).

| | HT | TVA import (20 %) |
|---|---|---|
| | 4 000,00 € | 800,00 € |

### Écriture à la réception des marchandises

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 607 | Achats de marchandises | 4 000,00 | |
| 01/03/2026 | 44566 | TVA déductible (import autoliquidée) | 800,00 | |
| 01/03/2026 | 4453 | TVA due sur importations | | 800,00 |
| 01/03/2026 | 401 | Fournisseurs (hors TVA) | | 4 000,00 |

> Depuis la réforme de 2022, la TVA à l'import est autoliquidée sur la CA3 (plus de paiement à la douane). Les comptes 44566 et 4453 se compensent comme pour les acquisitions intracommunautaires.

---

## 13. TVA non déductible

### Contexte
Achat d'un véhicule de tourisme **15 000 € HT** (TVA 20 %). La TVA sur véhicules de tourisme est **totalement non déductible** pour les entreprises.

| | HT | TVA (20 %) | TTC |
|---|---|---|---|
| | 15 000,00 € | 3 000,00 € | 18 000,00 € |

### Écriture — TVA intégrée dans le coût du bien

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2182 | Matériel de transport | 18 000,00 | |
| 01/03/2026 | 404 | Fournisseurs d'immobilisations | | 18 000,00 |

> La TVA non récupérable est **incorporée dans le coût d'acquisition** du bien. Elle sera amortie avec celui-ci. Autres cas de TVA non déductible : cadeaux > 73 € TTC, frais de restaurant pour certains cas, dépenses somptuaires.

### Cas de déductibilité partielle (véhicule utilitaire vs usage mixte)

Certains véhicules permettent une déduction partielle selon l'usage professionnel. Dans ce cas :

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 2182 | Matériel de transport (TTC partiel) | 15 600,00 | |
| 01/03/2026 | 44566 | TVA déductible (20 % de 20 %) | 600,00 | |
| 01/03/2026 | 404 | Fournisseurs d'immobilisations | | 18 000,00 |

---

## 14. Régularisation — TVA sur avoir client

### Contexte
L'entreprise émet un avoir de **500 € HT** (TVA 20 %) à un client suite à un retour.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/03/2026 | 707 | Ventes (annulation) | 500,00 | |
| 10/03/2026 | 44571 | TVA collectée (annulation) | 100,00 | |
| 10/03/2026 | 411 | Clients | | 600,00 |

> L'avoir réduit la TVA collectée : on débite le 44571 pour diminuer la dette envers l'État.

---

## 15. Régularisation — TVA sur avoir fournisseur

### Contexte
L'entreprise reçoit un avoir de **300 € HT** (TVA 20 %) d'un fournisseur.

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 10/03/2026 | 401 | Fournisseurs | 360,00 | |
| 10/03/2026 | 607 | Achats (annulation) | | 300,00 |
| 10/03/2026 | 44566 | TVA déductible (annulation) | | 60,00 |

> L'avoir fournisseur réduit la TVA déductible : on crédite le 44566 pour diminuer la créance sur l'État.

---

## 16. TVA sur acomptes

### A. Acompte reçu d'un client (vente de bien)

Réception d'un acompte de **1 200 € TTC** (1 000 € HT + 200 € TVA 20 %).

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 512 | Banque | 1 200,00 | |
| 01/03/2026 | 4191 | Clients — acomptes reçus | | 1 200,00 |
| 01/03/2026 | 4191 | Clients — acomptes reçus (TVA) | 200,00 | |
| 01/03/2026 | 44571 | TVA collectée | | 200,00 |

> Pour les **livraisons de biens**, la TVA est exigible dès l'encaissement de l'acompte.

### B. Acompte versé à un fournisseur (achat de bien)

Versement d'un acompte de **600 € TTC** (500 € HT + 100 € TVA 20 %).

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 4091 | Fournisseurs — acomptes versés | 600,00 | |
| 01/03/2026 | 512 | Banque | | 600,00 |

> Pour les achats de **biens**, la TVA n'est déductible qu'à la **livraison** (réception de la facture définitive), pas à l'acompte.

---

## 17. Prorata de déduction — Assujetti partiel

### Contexte
Une entreprise réalise à la fois des opérations taxables (soumises à TVA) et des opérations exonérées (ex : établissement financier, agence immobilière). Son **prorata de déduction est de 70 %**.

Achat de fournitures de bureau : **1 000 € HT**, TVA 20 % = **200 €**.

| | HT | TVA totale | TVA déductible (70 %) | TVA non déductible (30 %) |
|---|---|---|---|---|
| | 1 000,00 € | 200,00 € | 140,00 € | 60,00 € |

### Écriture

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 01/03/2026 | 606 | Achats de fournitures | 1 060,00 | |
| 01/03/2026 | 44566 | TVA déductible (70 %) | 140,00 | |
| 01/03/2026 | 401 | Fournisseurs | | 1 200,00 |

> La TVA non déductible (60 €) est incorporée dans la charge : **1 000 + 60 = 1 060 €** en compte de charge. Elle ne peut pas être récupérée.

---

## 18. Régularisation annuelle du prorata

### Contexte
En fin d'année, le prorata définitif est recalculé à **75 %** (au lieu des 70 % utilisés en cours d'année). Sur un total de TVA déductible provisoire de **10 000 €**, un complément est à récupérer.

| | Prorata | TVA déductible |
|---|---|---|
| Provisoire (70 %) | 70 % | 10 000,00 € |
| Définitif (75 %) | 75 % | 10 714,29 € |
| **Complément à récupérer** | | **714,29 €** |

### Écriture de régularisation (prorata définitif > provisoire)

| Date | N° Compte | Libellé | Débit (€) | Crédit (€) |
|---|---|---|---|---|
| 31/12/2026 | 44566 | TVA déductible (complément) | 714,29 | |
| 31/12/2026 | 6063 | Fournitures (ajustement) | | 714,29 |

> Si le prorata définitif est **inférieur** au provisoire, l'écriture est inversée : on crédite le 44566 et débite la charge correspondante (reversement de TVA).

---

## Récapitulatif des comptes utilisés

| N° Compte | Intitulé | Type |
|---|---|---|
| 44562 | TVA déductible sur immobilisations | Actif |
| 44566 | TVA déductible sur ABS (biens et services) | Actif |
| 44567 | Crédit de TVA à reporter | Actif |
| 44571 | TVA collectée | Passif |
| 44574 | TVA collectée sur encaissements | Passif transitoire |
| 44583 | Remboursement de TVA demandé | Actif |
| 4452 | TVA due intracommunautaire (achat UE) | Passif |
| 4453 | TVA due sur importations (hors UE) | Passif |
| 44551 | TVA à décaisser | Passif |
| 4191 | Clients — acomptes reçus | Passif |
| 4091 | Fournisseurs — acomptes versés | Actif |

---

## Points clés à retenir

- **TVA collectée (44571) :** Dette envers l'État, créditée à chaque vente, soldée lors de la déclaration CA3.
- **TVA déductible sur ABS (44566) :** Créance sur l'État, débitée à chaque achat de biens ou services courants.
- **TVA déductible sur immo (44562) :** Même principe mais sur les investissements ; ligne séparée sur la CA3.
- **Fait générateur vs exigibilité :** Pour les biens, la TVA est exigible à la **livraison**. Pour les services, à l'**encaissement** (sauf option pour les débits).
- **Autoliquidation (UE et import) :** L'acheteur est redevable de la TVA à la place du vendeur étranger. Les comptes 44566 et 4452/4453 se compensent.
- **Crédit de TVA (44567) :** Quand la déductible dépasse la collectée, le solde est reportable ou remboursable.
- **TVA non déductible :** Incorporée dans le coût du bien ou de la charge (véhicules de tourisme, cadeaux > 73 € TTC…).
- **Prorata :** Applicable aux assujettis partiels ; un prorata provisoire est appliqué en cours d'année, puis régularisé en fin d'exercice.
- **Acomptes :** TVA exigible à l'encaissement pour les biens (côté vendeur), mais non déductible avant la livraison pour l'acheteur.
