# AchatCreditService — Service Achat à crédit

**Fichier :** `modules/comptabilite/src/App/Services/Achat/AchatCreditService.php`  
**Interface :** [IAchatCreditService](./IAchatCreditService.md)

---

## 1. Importance en comptabilité

Le **AchatCreditService** implémente le flux de l’**achat à crédit** (prestation ou marchandise reçue du fournisseur, règlement différé). Il garantit que seules les factures et paiements concernant un **fournisseur** (tiers de type FOURNISSEUR) génèrent des écritures d’achat et de décaissement. Il **vérifie le contexte** (tiers = FOURNISSEUR) puis **délègue** à :

- **FactureEcritureComptableService** pour l’écriture de facture (Fournisseurs C, Achats D, TVA déductible D) ;
- **PaiementEcritureComptableService** pour l’écriture de décaissement (Fournisseurs D, Trésorerie C).

Son rôle est donc de **filtrer par flux (achat fournisseur)** et d’**orchestrer** les services existants.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| Après réception / validation d’une **facture fournisseur** à régler ultérieurement | Workflow ou API `POST .../achats-ecritures/credit/facture/{factureId}` | `genererEcritureFacture($facture)` |
| Lors de l’**enregistrement d’un paiement fournisseur** (décaissement) | Workflow ou API `POST .../achats-ecritures/credit/decaissement/{paiementId}` | `genererEcritureDecaissement($paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : construction de l’écriture de facture (vérifications, résolution des comptes fournisseur / achat / TVA déductible, création des lignes).
- **PaiementEcritureComptableService** : construction de l’écriture de décaissement (Fournisseurs D, Trésorerie C).

---

### 3.2 genererEcritureFacture — Vérifications (FactureEcritureComptableService)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **facture.type** | Si égal à `'facture'` → on poursuit. | Sinon → exception : *« Seules les factures peuvent être comptabilisées (pas les devis) »*. |
| **facture.tiers** | Si le tiers est chargé et existe → on poursuit. | Sinon → exception : *« La facture doit être associée à un tiers »*. |
| **facture.tiers.type** | Si égal à `'FOURNISSEUR'` → on poursuit (achat). | Sinon → exception : *« Le tiers doit être de type FOURNISSEUR ou CLIENT pour être comptabilisé »*. |
| **facture.date_facture** | Si renseignée → on poursuit. | Sinon → exception : *« La date de facture est obligatoire pour la comptabilisation »*. |
| **facture.numero_facture** | Si renseigné → on poursuit. | Sinon → exception : *« Le numéro de facture est obligatoire pour la comptabilisation »*. |
| **facture.facture_prestations** | Si la collection n’est pas vide → on poursuit. | Sinon → exception : *« La facture doit contenir au moins une prestation »*. |

*(AchatCreditService ajoute avant délégation : si `tiers->type !== 'FOURNISSEUR'` → `InvalidArgumentException` « La facture doit être associée à un tiers de type FOURNISSEUR ».)*

---

### 3.3 genererEcritureFacture — Résolution des comptes

**Compte fournisseur (401)** : CompteTiersService.resoudreCompteFournisseur(tiers, entreprise). Si tiers.compte_fournisseur_id renseigné → on l’utilise. Sinon tiers.compte_defaut_fournisseur_id. Sinon entreprise.compte_fournisseur_par_defaut_id. Sinon → exception. Utilisé pour la **ligne crédit** (montant TTC = dette).

**Comptes d’achat / charges (606, 607, etc.)** : Pour chaque ligne, prestation → catégorie. CompteCategoriePrestationService.resoudreCompteAchat(categorie, entreprise). Si categorie_prestation.compte_plan_comptable_achat_id (ou équivalent) renseigné → on l’utilise. Sinon compte_defaut_achat_id. Sinon entreprise.compte_achat_par_defaut_id. Sinon → exception. Montants HT **groupés par compte_id**. Lignes en **débit**.

**Comptes de TVA déductible (44566, etc.)** : Pour chaque taxe des lignes, si est_comptabilisable, résolution du compte de déduction (taxe.compte_deduction_id ou parent ou entreprise.compte_tva_deductible_par_defaut_id). Lignes en **débit**.

**Journal** : Journal **AC (Achats)** pour l’entreprise (actif).

---

### 3.4 genererEcritureFacture — Construction de l’écriture

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Récupérer le **journal AC (Achats)** pour l’entreprise (actif). | On l’utilise. | Exception : journal AC manquant ou inactif. |
| 2 | Récupérer l’**exercice comptable** (date_facture dans plage ouverte). | On associe l’écriture à cet exercice. | exercice_id peut rester null. |
| 3 | Créer l’**en-tête** dans `ecritures_comptables` (journal_id, exercice_id, facture_id, tiers_id, type_ecriture = 'facture', date_comptable, libellé, statut, etc.). | On obtient l’écriture. | — |
| 4 | Créer la **ligne crédit fournisseur** : compte 401 résolu, **crédit** = montant TTC, débit = 0. | Ligne 1 enregistrée. | — |
| 5 | Créer les **lignes débit achats** : pour chaque compte résolu, **débit** = montant HT groupé, crédit = 0. | Lignes achats enregistrées. | — |
| 6 | Créer les **lignes débit TVA déductible** : pour chaque taxe comptabilisable, **débit** = montant_taxe, crédit = 0. | Lignes TVA enregistrées. | — |
| 7 | **Vérifier l’équilibre** : total débit = total crédit. Mettre à jour total_debit, total_credit, est_equilibree ; montant_non_lettre = total_credit (dette fournisseur). | Écriture équilibrée. | Exception : écriture non équilibrée. |
| 8 | Sauvegarder l’écriture. | Écriture de facture disponible. | — |

---

### 3.5 genererEcritureDecaissement — Entrée (AchatCreditService)

1. Charger la relation `tiers` sur le paiement si besoin (`loadMissing('tiers')`).
2. **Vérifier** : `$paiement->tiers` existe et `tiers->type === 'FOURNISSEUR'`. Sinon → `InvalidArgumentException` « Le paiement doit concerner un fournisseur ».
3. Déléguer à **PaiementEcritureComptableService::genererEcritureComptable($paiement)**.

Pour un **paiement fournisseur (sortant)** : écriture à 2 lignes — Fournisseurs en **débit** (diminution de la dette), Trésorerie en **crédit** (sortie de trésorerie).

---

### 3.6 Écriture décaissement — Vérifications (PaiementEcritureComptableService)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **paiement.tiers_id** | Si renseigné → on poursuit. | Sinon → exception : *« Le paiement doit être associé à un tiers »*. |
| **paiement.moyen_paiement_id** | Si renseigné → on poursuit (obtention du journal et du compte trésorerie). | Sinon → exception : *« Le paiement doit être associé à un moyen de paiement »*. |
| **paiement.type** | Si `'entrant'` ou `'sortant'` → on poursuit. | Sinon → exception. |
| **paiement.montant** | Si > 0 → on poursuit. | Sinon → exception. |
| **paiement.date_paiement** | Si renseignée → on poursuit. | Sinon → exception. |

*(AchatCreditService impose en plus : `tiers->type === 'FOURNISSEUR'`, donc type paiement = `'sortant'`.)*

---

### 3.7 Écriture décaissement — Résolution des comptes

**Entreprise** : paiement.entreprise_id ou paiement.tiers.entreprise_id ou Entreprise actif.

**Journal** : Si paiement.moyenPaiement existe → on utilise moyen_paiement.journal. Sinon → exception. Le journal doit être actif et appartenir à l’entreprise.

**Compte de trésorerie** : À partir du journal. Si journal.compte_tresorerie_id renseigné → on l’utilise. Sinon journal.compte_defaut_tresorerie_id. Sinon selon journal.type_journal (caisse → 571, banque → 521). Sinon → exception. *Service : CompteJournalService.resoudreCompteTresorerie(journal).*

**Compte fournisseur (401)** : Si tiers.compte_fournisseur_id renseigné → on l’utilise. Sinon tiers.compte_defaut_fournisseur_id. Sinon entreprise.compte_fournisseur_par_defaut_id. Sinon → exception. *Service : CompteTiersService.resoudreCompteFournisseur(tiers, entreprise).*

---

### 3.8 Écriture décaissement — Construction de l’écriture

Pour un **paiement fournisseur (sortant)** : Journal = journal du **moyen de paiement**. En-tête (type_ecriture = 'paiement', type_piece = 'paiement_fournisseur'). **Ligne 1** : compte **fournisseur (401)**, **débit** = montant du paiement, crédit = 0. **Ligne 2** : compte **trésorerie**, débit = 0, **crédit** = montant du paiement. Vérification équilibre. Montant non lettré = total_débit (ligne fournisseur). Sauvegarde.

---

### 3.9 Tableau récapitulatif — Importance des champs (écriture facture)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **type** | factures | Seul `'facture'` accepté. | Oui |
| **tiers_id** | factures | Lien fournisseur ; compte 401. | Oui |
| **type** | tiers | FOURNISSEUR pour achat (journal AC, compte fournisseur en crédit). | Oui |
| **compte_fournisseur_id**, **compte_defaut_fournisseur_id** | tiers | Compte 401 priorité 1 et 2. | Non |
| **compte_fournisseur_par_defaut_id** | entreprises | Compte 401 priorité 3. | Oui si rien sur tiers |
| **date_facture**, **numero_facture** | factures | Date, pièce, exercice. | Oui |
| **facture_prestations** | factures | Lignes HT et comptes achat (prestation → catégorie). | Au moins 1 |
| **compte_plan_comptable_achat_id**, **compte_defaut_achat_id** | categorie_prestation | Compte achat priorité 1 et 2. | Non |
| **compte_achat_par_defaut_id** | entreprises | Compte achat priorité 3. | Oui si rien sur catégorie |
| **taxe_id**, **montant_taxe**, compte déduction | taxes / facture_prestation_taxes | Lignes débit TVA déductible. | Selon TVA |
| **entreprise_id** | tiers ou entreprises | Contexte et journal AC. | Oui |

---

### 3.10 Tableau récapitulatif — Importance des champs (écriture décaissement)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **tiers_id** | paiements | Lien fournisseur ; compte 401. | Oui |
| **type** | paiements | `'sortant'` = fournisseur (D fournisseur, C trésorerie). | Oui |
| **moyen_paiement_id** | paiements | Obtenir journal puis compte trésorerie. | Oui |
| **montant**, **date_paiement** | paiements | Montant des lignes ; date et exercice. | Oui |
| **moyenPaiement.journal** | moyen_paiement | Journal de l’écriture (BQ, CA). | Oui |
| **journal.compte_tresorerie_id**, **compte_defaut_tresorerie_id**, **type_journal** | journaux_comptables | Compte trésorerie. | Oui (résolution) |
| **compte_fournisseur_id**, **compte_defaut_fournisseur_id** | tiers | Compte 401. | Non / défaut entreprise |

---

### 3.11 Méthodes privées (AchatCreditService)

- **verifierFactureFournisseur(Facture $facture)** : charge `tiers` si besoin ; si absent ou `type !== 'FOURNISSEUR'` → `InvalidArgumentException`.
- **verifierPaiementFournisseur(Paiement $paiement)** : idem pour le paiement (tiers type FOURNISSEUR).

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données facture fournisseur. |
| **facture_prestations** | Lecture | Lignes (prestation_id, quantity, montant_prestation). |
| **prestations**, **categorie_prestation** | Lecture | Comptes d’achat. |
| **facture_prestation_taxes**, **taxes** | Lecture | TVA déductible. |
| **tiers** | Lecture | type FOURNISSEUR, comptes fournisseur. |
| **entreprises** | Lecture | Comptes par défaut. |
| **paiements** | Lecture | Montant, date, tiers_id, moyen_paiement_id. |
| **moyen_paiement**, **journaux_comptables** | Lecture | Journal AC, journal moyen de paiement. |
| **ecritures_comptables** | Écriture | En-têtes. |
| **lignes_ecritures_comptables** | Écriture | Lignes débit/crédit. |
| **plan_comptable** (instances) | Lecture | 401, 606, 44566, 512, etc. |

---

## 5. Exemple concret reflétant l’implémentation

**Données** : Fournisseur SA Leroy (tiers_id = 5, type = FOURNISSEUR, compte_fournisseur_id = 401001). Facture 201 : 5 000 € HT, TVA 20 % → 1 000 €, TTC 6 000 €. Paiement 80 : 6 000 €, moyen = virement (journal BQ, compte 512000).

**Code** :

```php
$service = app(IAchatCreditService::class);
$ecritureFacture = $service->genererEcritureFacture(Facture::find(201));
$ecritureDecaissement = $service->genererEcritureDecaissement(Paiement::find(80));
```

**Résultat** : Écriture facture (journal AC) — C 401001 6 000, D 606100 5 000, D 44566x 1 000. Écriture décaissement (journal BQ) — D 401001 6 000, C 512000 6 000.

---

## 6. Voir aussi

- [IAchatCreditService](./IAchatCreditService.md)
- **FactureEcritureComptableService**, **PaiementEcritureComptableService**
- **CompteTiersService**, **CompteCategoriePrestationService**, **CompteJournalService**
