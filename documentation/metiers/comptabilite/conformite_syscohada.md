# Conformité SYSCOHADA — Module Comptabilité

> Analyse des écritures générées par le module comptabilité vs. les normes SYSCOHADA.
> Dernière mise à jour : 2026-04-29

---

## 1. Récapitulatif

| Flux | Service | Statut | Notes |
|------|---------|--------|-------|
| Facture vente (à crédit) | `FactureEcritureComptableService` | ✅ Conforme | D 4111 / C 70x / C 4431 |
| Facture achat (à crédit) | `FactureEcritureComptableService` | ✅ Conforme | C 4011 / D 60x / D 4452 |
| Avoir vente | `AvoirService` + `FactureEcritureComptableService` | ✅ Conforme | Inversion D/C de la facture |
| Avoir achat | `AvoirService` + `FactureEcritureComptableService` | ✅ Conforme | Inversion D/C de la facture |
| Remboursement avoir client | `AvoirService.creerEcritureRemboursement` | ✅ Conforme | D 4111 / C 521 |
| Remboursement avoir fournisseur | `AvoirService.creerEcritureRemboursement` | ✅ Conforme | D 521 / C 4011 |
| Imputation avoir client | `AvoirService.creerEcritureImputation` | ✅ Conforme | D 4111 / C 4111 (lettrage) |
| Paiement client (encaissement) | `PaiementEcritureComptableService` | ✅ Conforme | D 521 / C 4111 |
| Paiement fournisseur (décaissement) | `PaiementEcritureComptableService` | ✅ Conforme | D 4011 / C 521 |
| Acompte client | `VenteAcompteClientService` | ✅ Conforme | D 521 / C 419 |
| Acompte fournisseur | `AchatAcompteFournisseurService` | ✅ Conforme | D 409 / C 521 |
| Résolution compte client | `CompteTiersService.resoudreCompteClient` | ✅ Conforme | Hiérarchie 3 niveaux |
| Résolution compte fournisseur | `CompteTiersService.resoudreCompteFournisseur` | ✅ Conforme | Hiérarchie 3 niveaux |
| Escompte accordé vente | `VenteEscompteService` | ✅ Implémenté | D 4111 net + D 673 / C 70x / C 4431 |
| Escompte obtenu achat | `AchatEscompteService` | ✅ Implémenté | Facture standard + 773 au paiement |
| Avoir fallback (note de crédit TVA) | `AvoirService` niveau 3 | ✅ Corrigé | Compte 4431 (était 443000 PCG) |
| Effets de commerce | — | ❌ Non implémenté | 402/412/415 |
| Monnaie électronique | — | ⚠️ Partiel | 55x si configuré dans journal |
| Régularisations périodiques | `RegularisationsPeriodiquesService` | ✅ Implémenté | D 476/C 6xx · D 7xx/C 477 · D 6xx/C 408 · D 4181/C 7xx |
| Amortissements | `AmortissementService` | ✅ Implémenté | D 681x / C 28x (linéaire/dégressif) |
| Clôture d'exercice | `CloturExerciceService` | ✅ Implémenté | D 7xx/C 6xx + C 131 (bénéfice) ou D 139 (perte) |
| Dépréciations / provisions | — | ❌ Non implémenté | 691/659/29x/39x/19x |

---

## 2. Flux conformes — Détail

### 2.1 Facture vente (flux VenteCreditService)

**SYSCOHADA attendu** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients | TTC | |
| 70x | Ventes / Prestations | | HT |
| 4431 | TVA facturée | | TVA |

**Code** : `FactureEcritureComptableService::creerLignesEcriture()` → méthode `resoudreLignesVente()` et `resoudreLignesTaxes()`.
Compte client résolu via `CompteTiersService` (3 niveaux : tiers spécifique → tiers défaut → entreprise défaut).
Compte 70x résolu via `categoriePrestation.compte_plan_comptable_vente_id`.
Compte 4431 résolu via `taxe.compte_collecte_id` ou `entreprise.compte_tva_collectee_par_defaut_id`.

**Résultat** : ✅ Conforme SYSCOHADA.

---

### 2.2 Facture achat (flux AchatCreditService)

**SYSCOHADA attendu** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 60x | Achats / Charges | HT | |
| 4452 | TVA récupérable sur achats | TVA | |
| 4011 | Fournisseurs | | TTC |

**Code** : `FactureEcritureComptableService::creerLignesEcriture()` → méthode `resoudreLignesCharge()` et `resoudreLignesTaxes()`.
Compte 60x résolu via `categoriePrestation.compte_plan_comptable_achat_id`.
Compte 4452 résolu via `taxe.compte_deduction_id` ou `entreprise.compte_tva_deductible_par_defaut_id`.

> **Note TVA transport (4453)** : SYSCOHADA distingue 4452 (achats) et 4453 (transports). La résolution actuelle passe par le compte configuré sur la taxe (`taxe.compte_deduction_id`). Si les entreprises configurent leur taxe transport avec le compte 4453, la séparation est automatique. Aucun code à modifier, mais la configuration du référentiel de taxes doit être vérifiée.

**Résultat** : ✅ Conforme SYSCOHADA (TVA transport optionnel via configuration).

---

### 2.3 Avoirs (flux AvoirService)

Stratégie en 3 niveaux dans `AvoirService.creerEcritureAvoir()` :

1. **Niveau 1** (prioritaire) : réutilise les lignes de la facture d'origine en inversant D/C → **100% fidèle à l'écriture d'origine**.
2. **Niveau 2** : génère dynamiquement via `FactureEcritureComptableService.genererEcritureAvoir()`.
3. **Niveau 3** (fallback notes de crédit) : montants globaux avec comptes par défaut.

**SYSCOHADA attendu avoir vente** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients | | TTC |
| 70x | Ventes / Prestations | HT | |
| 4431 | TVA facturée | TVA | |

**Résultat niveau 1 et 2** : ✅ Conforme SYSCOHADA.

**Correction apportée niveau 3** : Les codes de fallback `443000`/`445500` (PCG français) ont été remplacés par `4431` (TVA collectée SYSCOHADA) et `4452` (TVA récupérable SYSCOHADA).

---

### 2.4 Paiements

**SYSCOHADA attendu paiement client** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | TTC encaissé | |
| 4111 | Clients | | TTC encaissé |

**SYSCOHADA attendu paiement fournisseur** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs | TTC décaissé | |
| 521 | Banque | | TTC décaissé |

**Code** : `PaiementEcritureComptableService`. Journal résolu via `moyenPaiement.journal_id` (donc caisse 57, banque 521, mobile money 55x tous supportés si le journal est configuré).

**Résultat** : ✅ Conforme SYSCOHADA.

---

### 2.5 Acomptes

**SYSCOHADA attendu acompte client** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 521 | Banque | Acompte | |
| 419 | Clients créditeurs (avances) | | Acompte |

**SYSCOHADA attendu acompte fournisseur** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 409 | Fournisseurs débiteurs (avances) | Acompte | |
| 521 | Banque | | Acompte |

**Résultat** : ✅ Conforme SYSCOHADA.

---

## 3. Flux implémentés — Escomptes (673 / 773)

### 3.1 Escompte accordé sur vente (673) — VenteEscompteService

**Contexte** : réduction financière accordée à un client pour règlement anticipé.

**SYSCOHADA — Écriture dans journal VE** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4111 | Clients (net = TTC − escompte) | TTC − escompte | |
| 673 | Escomptes accordés (charge financière) | Escompte | |
| 70x | Ventes / Prestations | | HT |
| 4431 | TVA collectée (calculée sur HT complet) | | TVA |

> Le compte 673 est une **charge financière** (classe 6), non une réduction de produit (pas 708 ni 70x).
> La TVA est calculée sur le **HT complet** (non réduit par l'escompte) conformément à SYSCOHADA.

**Service** : `VenteEscompteService::genererEcritureFactureAvecEscompte(Facture $facture, float $montantEscompte)`.
Stratégie : génère l'écriture standard via `FactureEcritureComptableService`, réduit la ligne 4111, ajoute la ligne 673.

### 3.2 Escompte obtenu sur achat (773) — AchatEscompteService

**Contexte** : réduction financière obtenue d'un fournisseur pour règlement anticipé.

**SYSCOHADA — Écriture facture dans journal AC** :
Identique à la facture achat standard (D 60x / D 4452 / C 4011).

**SYSCOHADA — Écriture paiement avec escompte obtenu (journal trésorerie)** :
| Compte | Libellé | Débit | Crédit |
|--------|---------|-------|--------|
| 4011 | Fournisseurs | TTC | |
| 521 | Banque (net décaissé) | | TTC − escompte |
| 773 | Escomptes obtenus (produit financier) | | Escompte |

**Service** : `AchatEscompteService::genererEcritureFacture()` → facture standard.
`AchatEscompteService::genererEcriturePaiementAvecEscompteObtenu()` → paiement + 773.

---

## 4. Flux non implémentés — Travaux futurs

### 4.1 Effets de commerce (402 / 412 / 415)

**Création d'un effet à recevoir** :
| Compte | Débit | Crédit |
|--------|-------|--------|
| 412 Clients — Effets à recevoir | TTC | |
| 4111 Clients | | TTC |

**Remise à l'escompte** :
| Compte | Débit | Crédit |
|--------|-------|--------|
| 521 Banque | Net | |
| 6318 Agios | Agios | |
| 412 Effets à recevoir | | TTC |

Service à créer : `EffetsCommerceService`.

### 4.2 Régularisations périodiques (476 / 477 / 408 / 4181) — ✅ Implémenté

**Service** : `RegularisationsPeriodiquesService` (singleton, `modules/comptabilite/src/App/Services/`)
**Controller** : `RegularisationsPeriodiqueController` — routes `POST /regularisations/{cca|pca|charges-a-payer|produits-a-recevoir}`

| Opération | Écriture |
|-----------|---------|
| Charges constatées d'avance (CCA) | D 476 / C 60x-65x |
| Produits constatés d'avance (PCA) | D 70x-75x / C 477 |
| Charges à payer | D 60x-65x / C 408 |
| Produits à recevoir | D 4181 / C 70x-75x |

### 4.3 Amortissements (681 / 28x) — ✅ Implémenté

**Service** : `AmortissementService` (singleton) + `ImmobilisationController`
**Routes** : `GET/POST /immobilisations` + `GET /{id}/plan-amortissement` + `POST /{id}/generer-dotation`

| Méthode | Écriture |
|---------|---------|
| Linéaire / Dégressif | D 681x / C 28x (résolution automatique 28x par catégorie) |

Résolution compte 28x par catégorie : matériel informatique/bureau/mobilier → 286, véhicule → 287, bâtiment → 284, incorporelle → 281, défaut → 288.

### 4.4 Clôture d'exercice — ✅ Implémenté

**Service** : `CloturExerciceService` (singleton)
**Routes** : `GET /exercices-comptables/{id}/apercu-cloture` + `POST /exercices-comptables/{id}/generer-ecritures-cloture`

| Résultat | Écriture OD |
|----------|------------|
| Bénéfice | D 7xx / C 6xx / C 131 |
| Perte | D 7xx / D 139 / C 6xx |

### 4.5 Dépréciations et provisions (691 / 659 / 29x-59x / 19x)

Service à créer : `DepreciationProvisionService`.

---

## 5. Différences PCG → SYSCOHADA corrigées

| Compte PCG (incorrect) | Compte SYSCOHADA (correct) | Fichier corrigé |
|-----------------------|---------------------------|-----------------|
| 443000 (TVA collectée) | 4431 | `AvoirService.php` niveau 3 |
| 445500 / 4455 (TVA récupérable) | 4452 | `AvoirService.php` niveau 3 |
| 44566 (TVA récupérable) | 4452 | `AvoirService.php` niveau 3 |
| 665 (escompte accordé PCG) | 673 (SYSCOHADA) | `VenteEscompteService.php` |
| 765 (escompte obtenu PCG) | 773 (SYSCOHADA) | `AchatEscompteService.php` |

---

## 6. Configuration requise dans le référentiel

Pour que les écritures soient conformes, les éléments suivants doivent être configurés dans le backoffice :

| Élément | Emplacement | Compte requis |
|---------|------------|---------------|
| Compte client par défaut | Entreprise | 4111 |
| Compte fournisseur par défaut | Entreprise | 4011 |
| TVA collectée par défaut | Entreprise | 4431 |
| TVA récupérable par défaut | Entreprise | 4452 |
| Compte TVA sur taxe | Taxe → compte_collecte_id | 4431 |
| Compte TVA déduc. sur taxe | Taxe → compte_deduction_id | 4452 (achats) / 4453 (transport) |
| Compte vente par catégorie | CategoriePrestation | 701–707 |
| Compte achat par catégorie | CategoriePrestation | 601–608 |
| Compte 673 | Plan comptable | Escomptes accordés |
| Compte 773 | Plan comptable | Escomptes obtenus |
| Journal VE | JournalComptable | Ventes (code = 'VE') |
| Journal AC | JournalComptable | Achats (code = 'AC') |
| Journal TR / BQ | JournalComptable | Trésorerie (compte 521/57/55x) |
