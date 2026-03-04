# AchatComptantService — Service Achat au comptant

**Fichier :** `modules/comptabilite/src/App/Services/Achat/AchatComptantService.php`  
**Interface :** [IAchatComptantService](./IAchatComptantService.md)

---

## 1. Importance en comptabilité

Le **AchatComptantService** implémente le flux de l’**achat au comptant** : facture fournisseur réglée immédiatement. Il garantit que la facture et le paiement concernent un **fournisseur** (tiers de type FOURNISSEUR), puis génère en une opération l’écriture de facture et l’écriture de décaissement. Il **vérifie le contexte** (tiers = FOURNISSEUR pour la facture et pour le paiement) puis **délègue** à **FactureEcritureComptableService** et **PaiementEcritureComptableService**.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| Lors de la **réception d’une facture fournisseur réglée immédiatement** | Workflow ou API `POST .../achats-ecritures/comptant` | `genererEcrituresFactureEtDecaissement($facture, $paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : construction de l’écriture de facture (Fournisseurs C, Achats D, TVA déductible D).
- **PaiementEcritureComptableService** : construction de l’écriture de décaissement (Fournisseurs D, Trésorerie C).

---

### 3.2 genererEcrituresFactureEtDecaissement — Entrée (AchatComptantService)

1. Charger `tiers` sur la facture. **Vérifier** : facture.tiers existe et tiers.type === 'FOURNISSEUR'. Sinon → InvalidArgumentException « La facture doit être associée à un tiers de type FOURNISSEUR ».
2. Charger `tiers` sur le paiement. **Vérifier** : paiement.tiers existe et tiers.type === 'FOURNISSEUR'. Sinon → InvalidArgumentException « Le paiement doit concerner un fournisseur ».
3. Appeler FactureEcritureComptableService::genererEcritureComptable($facture) → écriture facture.
4. Appeler PaiementEcritureComptableService::genererEcritureComptable($paiement) → écriture décaissement.
5. Retourner ['facture' => $ecritureFacture, 'paiement' => $ecriturePaiement].

---

### 3.3 Écriture facture — Vérifications (FactureEcritureComptableService)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **facture.type** | Si égal à `'facture'` → on poursuit. | Sinon → exception. |
| **facture.tiers** | Si chargé et existe → on poursuit. | Sinon → exception. |
| **facture.tiers.type** | Si égal à `'FOURNISSEUR'` → on poursuit. | Sinon → exception. |
| **facture.date_facture** | Si renseignée → on poursuit. | Sinon → exception. |
| **facture.numero_facture** | Si renseigné → on poursuit. | Sinon → exception. |
| **facture.facture_prestations** | Si non vide → on poursuit. | Sinon → exception. |

---

### 3.4 Écriture facture — Résolution des comptes et construction

**Compte fournisseur (401)** : CompteTiersService.resoudreCompteFournisseur(tiers, entreprise). Priorité : tiers.compte_fournisseur_id → tiers.compte_defaut_fournisseur_id → entreprise.compte_fournisseur_par_defaut_id. Ligne **crédit** (TTC).

**Comptes d’achat (606, etc.)** : Pour chaque ligne, prestation → catégorie. CompteCategoriePrestationService.resoudreCompteAchat(categorie, entreprise). Montants HT groupés par compte. Lignes **débit**.

**Comptes TVA déductible** : Résolution par taxe (compte_deduction_id ou défaut entreprise). Lignes **débit**.

**Construction** : Journal AC. En-tête. Ligne crédit fournisseur. Lignes débit achats. Lignes débit TVA. Vérification équilibre. Sauvegarde.

---

### 3.5 Écriture décaissement — Vérifications et résolution (PaiementEcritureComptableService)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **paiement.tiers_id** | Si renseigné → on poursuit. | Sinon → exception. |
| **paiement.moyen_paiement_id** | Si renseigné → on poursuit. | Sinon → exception. |
| **paiement.type** | Si `'entrant'` ou `'sortant'` → on poursuit. | Sinon → exception. |
| **paiement.montant** | Si > 0 → on poursuit. | Sinon → exception. |
| **paiement.date_paiement** | Si renseignée → on poursuit. | Sinon → exception. |

**Journal** : moyen_paiement.journal (actif, même entreprise). **Compte trésorerie** : CompteJournalService.resoudreCompteTresorerie(journal). **Compte fournisseur (401)** : CompteTiersService.resoudreCompteFournisseur(tiers, entreprise).

**Construction** : Journal = journal du moyen de paiement. Ligne 1 : compte 401, **débit** = montant. Ligne 2 : compte trésorerie, **crédit** = montant. Équilibre. Sauvegarde.

---

### 3.6 Tableau récapitulatif — Importance des champs

**Facture** : type, tiers_id, type (tiers) = FOURNISSEUR, compte_fournisseur_id, compte_defaut_fournisseur_id, compte_fournisseur_par_defaut_id, date_facture, numero_facture, facture_prestations, prestation → catégorie, compte_plan_comptable_achat_id, compte_defaut_achat_id, compte_achat_par_defaut_id, taxes (compte déduction), entreprise_id.

**Décaissement** : tiers_id, type = sortant, moyen_paiement_id, montant, date_paiement, moyenPaiement.journal, journal.compte_tresorerie_id/compte_defaut_tresorerie_id/type_journal, compte_fournisseur_id (tiers).

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données facture fournisseur. |
| **facture_prestations** | Lecture | Lignes. |
| **prestations**, **categorie_prestation** | Lecture | Comptes d’achat. |
| **facture_prestation_taxes**, **taxes** | Lecture | TVA déductible. |
| **tiers** | Lecture | type FOURNISSEUR, comptes fournisseur. |
| **entreprises** | Lecture | Comptes par défaut. |
| **paiements** | Lecture | Décaissement. |
| **moyen_paiement**, **journaux_comptables** | Lecture | Journal et trésorerie. |
| **ecritures_comptables** | Écriture | En-têtes. |
| **lignes_ecritures_comptables** | Écriture | Lignes. |
| **plan_comptable** (instances) | Lecture | 401, 606, 44566, 512, etc. |

---

## 5. Exemple concret reflétant l’implémentation

**Données** : Facture 202, fournisseur (tiers_id = 5), 3 600 € TTC. Paiement 81, 3 600 €, moyen CB (journal CA, compte 531000).

**Code** : `$resultat = app(IAchatComptantService::class)->genererEcrituresFactureEtDecaissement($facture, $paiement);`

**Résultat** : $resultat['facture'] = écriture AC (C 401001 3 600, D 606100 3 000, D 44566x 600). $resultat['paiement'] = écriture CA (D 401001 3 600, C 531000 3 600).

---

## 6. Voir aussi

- [IAchatComptantService](./IAchatComptantService.md)
- [AchatCreditService](./AchatCreditService.md)
- **FactureEcritureComptableService**, **PaiementEcritureComptableService**
