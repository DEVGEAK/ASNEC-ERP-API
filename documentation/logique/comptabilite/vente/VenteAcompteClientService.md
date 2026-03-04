# VenteAcompteClientService — Service Vente avec acompte client

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteAcompteClientService.php`  
**Interface :** [IVenteAcompteClientService](./IVenteAcompteClientService.md)

---

## 1. Importance en comptabilité

Le **VenteAcompteClientService** implémente le flux de la **vente avec acompte client** : le client verse un acompte avant livraison ; l’acompte est enregistré en **compte 419** (avances et acomptes reçus sur commandes), puis la facture finale est comptabilisée en créance (Client D, Ventes C, TVA C). Il assure la **génération de l’écriture d’encaissement d’acompte** (Banque D, 419 C) et **délègue** à **FactureEcritureComptableService** pour l’écriture de la facture finale. Les méthodes « Facture acompte TVA » et « Imputation acompte + solde » sont prévues par l’interface mais **non implémentées** (levée d’exception ou renvoi vers AcompteService).

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| **Réception d’un acompte client** | Workflow ou API | `genererEcritureEncaissementAcompte($acompte, $data)` |
| **Facture d’acompte (TVA)** | — | `genererEcritureFactureAcompteTva` → *non implémenté* |
| **Facture finale** | Workflow ou API | `genererEcritureFactureFinale($facture)` |
| **Imputation acompte + solde** | — | `genererEcritureImputationAcompteEtSolde` → *non implémenté* |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : construction de l’écriture de facture finale (Client D, Ventes C, TVA C).
- **CompteJournalService** : résolution du compte de trésorerie à partir du journal.
- **CompteTiersService** : non utilisé directement dans l’acompte ; utilisé dans la facture finale via FactureEcritureComptableService.

---

### 3.2 genererEcritureEncaissementAcompte — Vérifications

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **acompte** (Paiement) | Objet chargé → on poursuit. | — |
| **Journal** | Si `acompte->journal_id` ou `$data['journal_id']` renseigné et journal trouvé (findOrFail) → on poursuit. | Sinon → exception (journal introuvable). |
| **Montant** | Si `$data['montant']` ou `acompte->montant` > 0 → on l’utilise pour les lignes. | Sinon montant = 0 (écriture déséquilibrée si non géré en amont). |
| **Tiers** | Si `acompte->tiers` existe (pour libellé) → on l’utilise. | Libellé sans raison sociale. |

Le service ne vérifie pas explicitement `tiers->type === 'CLIENT'` dans le code actuel ; l’appelant doit fournir un acompte lié à un client.

---

### 3.3 genererEcritureEncaissementAcompte — Résolution des comptes

#### Journal

Le journal est obtenu par `JournalComptable::findOrFail($acompte->journal_id ?? $data['journal_id'] ?? null)`. Si aucun journal_id n’est fourni → exception.

#### Compte de trésorerie (512, 530, etc.)

Résolu **à partir du journal** via **CompteJournalService.resoudreCompteTresorerie(journal)**. Si `journal.compte_tresorerie_id` renseigné → on l’utilise. Sinon `journal.compte_defaut_tresorerie_id`. Sinon selon `journal.type_journal` (caisse → 571, banque ou autre → 521). Sinon → exception.

#### Compte 419 (avances et acomptes reçus)

Résolu par **getCompteParCode('419')** : recherche dans `PlanComptableInstance` d’un compte dont le `code` est exactement `419` ; si aucun, recherche `code LIKE '419%'`. Si trouvé → on retourne l’id du compte. Sinon → exception « Compte 419 introuvable dans le plan comptable ».

---

### 3.4 genererEcritureEncaissementAcompte — Construction de l’écriture

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Créer l’**en-tête** dans `ecritures_comptables` : identifiant (EC-ACC-CLI-…), numero = ACC-CLI-{acompte.id}, numero_piece = acompte.ref ou ACC-CLI-{id}, entreprise_id = data['entreprise_id'], journal_id = data['journal_id'] ou journal->id, tiers_id = data['tiers_id'] ou acompte.tiers_id, paiement_id = acompte.id, type_ecriture = 'paiement', date_comptable = data['date_paiement'] ou now(), libellé « Acompte reçu - Client {raison_sociale} », total_debit = montant, total_credit = montant, ecart = 0, est_equilibree = true, statut = 'validee', montant_non_lettre = montant, statut_lettrage = 'non_lettre'. | On obtient l’écriture. | — |
| 2 | **Ligne 1** : compte **trésorerie** (résolu ci‑dessus), **débit** = montant, crédit = 0, libellé « Acompte client reçu », ordre = 1. | Ligne 1 enregistrée. | — |
| 3 | **Ligne 2** : compte **419** (résolu ci‑dessus), débit = 0, **crédit** = montant, libellé « Acompte client reçu », ordre = 2. | Ligne 2 enregistrée. | — |

Total débit = total crédit = montant → écriture équilibrée.

---

### 3.5 genererEcritureFactureFinale — Entrée (VenteAcompteClientService)

1. Charger la relation `tiers` sur la facture si besoin (`loadMissing('tiers')`).
2. **Vérifier** : `$facture->tiers` existe et `tiers->type === 'CLIENT'`. Sinon → `InvalidArgumentException` « La facture doit être associée à un client ».
3. Déléguer à **FactureEcritureComptableService::genererEcritureComptable($facture)**.

La logique détaillée (vérifications, résolution des comptes client / vente / taxes, construction) est celle du flux facture client décrite dans [VenteCreditService.md](./VenteCreditService.md) § 3.2 à § 3.5 : compte client (tiers → entreprise), comptes de vente (prestation → catégorie → entreprise), comptes de taxes (taxe → parent ou entreprise), journal VE, une ligne débit client (TTC), lignes crédit ventes (HT par compte), lignes crédit taxes, équilibre.

---

### 3.6 genererEcritureFactureAcompteTva / genererEcritureImputationAcompteEtSolde

- **genererEcritureFactureAcompteTva** : lève `RuntimeException` « Flux 3 (Facture acompte TVA) : à implémenter avec compte 4191 (D) + 44571 (C) ».
- **genererEcritureImputationAcompteEtSolde** : lève `RuntimeException` « Flux 3 (Imputation acompte + solde) : utiliser AcompteService::imputerAcompte pour l'instant ».

---

### 3.7 Tableau récapitulatif — Importance des champs (encaissement acompte)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **journal_id** | acompte ou data | Journal de l’écriture (BQ, CA, etc.). | Oui (acompte ou data) |
| **entreprise_id** | data | Contexte entreprise pour l’écriture. | Oui (data) |
| **tiers_id** | acompte ou data | Tiers (client) pour libellé et en-tête. | Oui (acompte ou data) |
| **date_paiement** | data ou acompte | Date comptable de l’écriture. | Non (défaut now()) |
| **montant** | data ou acompte | Montant des deux lignes (trésorerie D, 419 C). | Oui (> 0) |
| **ref** | acompte | Numéro de pièce (numero_piece). | Non (défaut ACC-CLI-{id}) |
| **journal** (relation ou id) | journaux_comptables | Résolution du compte de trésorerie (CompteJournalService). | Oui |
| **compte_tresorerie_id**, **compte_defaut_tresorerie_id**, **type_journal** | journaux_comptables | Compte trésorerie (512, 531, etc.). | Oui (résolution) |
| **PlanComptableInstance** (code 419 ou 419%) | plan_comptable | Compte 419 pour la ligne crédit. | Oui |

---

### 3.8 Tableau récapitulatif — Importance des champs (facture finale)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **type** | factures | Seul `'facture'` accepté. | Oui |
| **tiers_id** | factures | Lien client ; compte client. | Oui |
| **type** | tiers | CLIENT pour vente. | Oui |
| **compte_client_id**, **compte_defaut_client_id** | tiers | Compte client priorité 1 et 2. | Non |
| **compte_client_par_defaut_id** | entreprises | Compte client priorité 3. | Oui si rien sur tiers |
| **date_facture**, **numero_facture** | factures | Date, pièce, exercice. | Oui |
| **facture_prestations** | factures | Lignes HT et comptes vente (prestation → catégorie). | Au moins 1 |
| **compte_plan_comptable_vente_id**, **compte_defaut_vente_id** | categorie_prestation | Compte vente priorité 1 et 2. | Non |
| **compte_vente_par_defaut_id** | entreprises | Compte vente priorité 3. | Oui si rien sur catégorie |
| **taxe_id**, **montant_taxe**, **compte_collecte_id** | taxes / facture_prestation_taxes | Lignes crédit taxes. | Selon TVA |
| **compte_tva_collectee_par_defaut_id** | entreprises | TVA sans compte. | Oui pour TVA sans compte |
| **entreprise_id** | tiers ou entreprises | Contexte comptes par défaut et journal VE. | Oui |

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **paiements** | Lecture | Acompte (montant, journal_id, tiers_id, ref). |
| **tiers** | Lecture | Raison sociale, type CLIENT (facture finale). |
| **journaux_comptables** | Lecture | Journal, résolution compte trésorerie. |
| **plan_comptable** (instances) | Lecture | Comptes 419, 512, 530, etc. |
| **factures** | Lecture | Facture finale (tiers_id, date, montants, type, facture_prestations). |
| **facture_prestations**, **prestations**, **categorie_prestation** | Lecture | Comptes de vente. |
| **facture_prestation_taxes**, **taxes** | Lecture | Taxes et comptes collecte. |
| **entreprises** | Lecture | Comptes par défaut. |
| **ecritures_comptables** | Écriture | En-têtes (acompte, facture finale). |
| **lignes_ecritures_comptables** | Écriture | Lignes débit/crédit. |

---

## 5. Exemple concret reflétant l’implémentation

**Données** : Acompte 70 : 3 000 €, tiers_id = 20 (client Bernard), journal_id = 2 (BQ), compte trésorerie 512000. Compte 419 = 419100. data : entreprise_id = 1, date_paiement = 2026-03-01, montant = 3000.

**Code** :

```php
$acompte = Paiement::find(70);
$data = ['journal_id' => 2, 'entreprise_id' => 1, 'date_paiement' => '2026-03-01', 'montant' => 3000];
$ecritureAcompte = app(IVenteAcompteClientService::class)->genererEcritureEncaissementAcompte($acompte, $data);
```

**Résultat** : Écriture journal BQ — D 512000 (Banque) 3 000,00 ; C 419100 (Acomptes reçus) 3 000,00.

**Facture finale** : Même logique que VenteCreditService::genererEcritureFacture (Client D, Ventes C, TVA C). Voir [VenteCreditService.md](./VenteCreditService.md) exemple.

---

## 6. Voir aussi

- [IVenteAcompteClientService](./IVenteAcompteClientService.md)
- [VenteCreditService](./VenteCreditService.md) (détail facture client)
- **FactureEcritureComptableService**, **CompteJournalService**
- **AcompteService** (imputation acompte + solde, à utiliser en l’état)
