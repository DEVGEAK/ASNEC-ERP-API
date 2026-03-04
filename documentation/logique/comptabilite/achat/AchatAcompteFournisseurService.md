# AchatAcompteFournisseurService — Service Achat avec acompte fournisseur

**Fichier :** `modules/comptabilite/src/App/Services/Achat/AchatAcompteFournisseurService.php`  
**Interface :** [IAchatAcompteFournisseurService](./IAchatAcompteFournisseurService.md)

---

## 1. Importance en comptabilité

Le **AchatAcompteFournisseurService** implémente le flux de l’**achat avec acompte fournisseur** : versement d’un acompte (compte **409** en débit, trésorerie en crédit) et génération de l’écriture de la facture finale (délégation à FactureEcritureComptableService : Fournisseurs C, Achats D, TVA D).

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| **Versement acompte fournisseur** | Workflow ou API | `genererEcritureDecaissementAcompte($acompte, $data)` |
| **Facture finale** | Workflow ou API | `genererEcritureFactureFinale($facture)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : écriture facture finale (Fournisseurs C, Achats D, TVA D).
- **CompteJournalService** : résolution compte trésorerie à partir du journal.

### 3.2 genererEcritureDecaissementAcompte — Vérifications

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **acompte.tiers** | Si chargé et existe → on poursuit. | — |
| **acompte.tiers.type** | Si égal à `'FOURNISSEUR'` → on poursuit. | Sinon → InvalidArgumentException « L'acompte doit concerner un fournisseur ». |
| **Journal** | Si acompte.journal_id ou data['journal_id'] et journal trouvé (findOrFail) → on poursuit. | Sinon → exception. |
| **Montant** | data['montant'] ou acompte.montant utilisé pour les lignes. | — |

### 3.3 Résolution des comptes (acompte)

**Journal** : JournalComptable::findOrFail(acompte.journal_id ?? data['journal_id']). **Compte trésorerie** : CompteJournalService.resoudreCompteTresorerie(journal). **Compte 409** : getCompteParCode('409') — PlanComptableInstance code = '409' ou code LIKE '409%'.

### 3.4 Construction écriture acompte

En-tête : identifiant EC-ACC-FOUR-…, numero ACC-FOUR-{acompte.id}, entreprise_id (data ou acompte.tiers.entreprise_id ou Entreprise actif), journal_id, tiers_id, paiement_id, type_ecriture = 'paiement', date_comptable = data['date_paiement'] ou acompte.date_paiement, libellé « Acompte versé - Fournisseur {raison_sociale} », total_debit = montant, total_credit = montant, est_equilibree = true, statut = 'validee'. Ligne 1 : compte **409**, **débit** = montant, crédit = 0, libellé « Acompte fournisseur versé », ordre = 1. Ligne 2 : compte **trésorerie**, débit = 0, **crédit** = montant, libellé « Acompte fournisseur versé », ordre = 2.

### 3.5 genererEcritureFactureFinale

Charge tiers sur facture. Vérifie facture.tiers existe et tiers.type === 'FOURNISSEUR'. Sinon → InvalidArgumentException « La facture doit être associée à un fournisseur ». Délègue à FactureEcritureComptableService::genererEcritureComptable($facture). Logique détaillée : voir [AchatCreditService.md](./AchatCreditService.md) § 3.2 à § 3.4 (facture fournisseur).

### 3.6 Tableau récapitulatif — Champs (acompte)

journal_id (acompte ou data), entreprise_id (data ou tiers ou Entreprise actif), tiers_id, date_paiement, montant, ref, journal (résolution trésorerie), compte_tresorerie_id / compte_defaut_tresorerie_id / type_journal, PlanComptableInstance code 409.

---

## 4. Tables impliquées

paiements, tiers, journaux_comptables, plan_comptable, factures, facture_prestations, prestations, categorie_prestation, taxes, entreprises, ecritures_comptables, lignes_ecritures_comptables.

---

## 5. Exemple concret

Acompte 75 : 5 000 €, fournisseur (tiers_id = 5), journal_id = 2 (BQ), compte trésorerie 512000, compte 409 = 409100. data : entreprise_id = 1, date_paiement, montant = 5000. genererEcritureDecaissementAcompte($acompte, $data) → écriture : D 409100 5 000, C 512000 5 000. genererEcritureFactureFinale($facture) → écriture AC : C 401001, D 606100, D 44566x.

---

## 6. Voir aussi

- [IAchatAcompteFournisseurService](./IAchatAcompteFournisseurService.md)
- [AchatCreditService](./AchatCreditService.md)
- **FactureEcritureComptableService**, **CompteJournalService**
