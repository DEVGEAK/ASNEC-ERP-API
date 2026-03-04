# VenteComptantService — Service Vente au comptant

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteComptantService.php`  
**Interface :** [IVenteComptantService](./IVenteComptantService.md)

---

## 1. Importance en comptabilité

Le **VenteComptantService** implémente le flux de la **vente au comptant** : facture émise et payée immédiatement par le client. Il garantit que la facture et le paiement concernent un **client** (tiers de type CLIENT), puis génère en une opération l’écriture de facture et l’écriture d’encaissement. Il ne calcule pas lui‑même les comptes ni les lignes : il **vérifie le contexte** (tiers = CLIENT pour la facture et pour le paiement) puis **délègue** à :

- **FactureEcritureComptableService** pour l’écriture de facture (Client D, Ventes C, TVA C) ;
- **PaiementEcritureComptableService** pour l’écriture d’encaissement (Trésorerie D, Client C).

Son rôle est donc de **filtrer par flux (vente client au comptant)** et d’**orchestrer** les deux écritures en un seul appel.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| Lors de l’**émission d’une facture client réglée immédiatement** (facture + paiement fournis ensemble) | Workflow ou API `POST .../ventes-ecritures/comptant` | `genererEcrituresFactureEtEncaissement($facture, $paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : construction de l’écriture de facture (vérifications, résolution des comptes, création des lignes).
- **PaiementEcritureComptableService** : construction de l’écriture d’encaissement.

---

### 3.2 genererEcrituresFactureEtEncaissement — Entrée (VenteComptantService)

1. Charger la relation `tiers` sur la facture si besoin (`loadMissing('tiers')`).
2. **Vérifier facture** : `$facture->tiers` existe et `tiers->type === 'CLIENT'`. Sinon → `InvalidArgumentException` « La facture doit être associée à un tiers de type CLIENT ».
3. Charger la relation `tiers` sur le paiement si besoin.
4. **Vérifier paiement** : `$paiement->tiers` existe et `tiers->type === 'CLIENT'`. Sinon → `InvalidArgumentException` « Le paiement doit concerner un client ».
5. Appeler **FactureEcritureComptableService::genererEcritureComptable($facture)** → écriture facture.
6. Appeler **PaiementEcritureComptableService::genererEcritureComptable($paiement)** → écriture encaissement.
7. Retourner `['facture' => $ecritureFacture, 'paiement' => $ecriturePaiement]`.

Les paragraphes ci‑dessous décrivent en détail les vérifications, la résolution des comptes et la construction des deux écritures (facture puis encaissement) pour le flux comptant.

---

### 3.3 Écriture facture — Vérifications (FactureEcritureComptableService)

Toutes les vérifications sont effectuées avant toute résolution de compte ou création d’écriture.

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **facture.type** | Si égal à `'facture'` → on poursuit (devis et proforma ne sont pas comptabilisés en écriture définitive). | Sinon → exception : *« Seules les factures peuvent être comptabilisées (pas les devis) »*. |
| **facture.tiers** | Si le tiers est chargé et existe → on poursuit. | Sinon → exception : *« La facture doit être associée à un tiers »*. |
| **facture.tiers.type** | Si égal à `'CLIENT'` → on poursuit. | Sinon → exception : *« Le tiers doit être de type FOURNISSEUR ou CLIENT pour être comptabilisé »*. |
| **facture.date_facture** | Si renseignée → on poursuit (utilisée pour l’exercice et les lignes). | Sinon → exception : *« La date de facture est obligatoire pour la comptabilisation »*. |
| **facture.numero_facture** | Si renseigné → on poursuit (utilisé comme pièce justificative). | Sinon → exception : *« Le numéro de facture est obligatoire pour la comptabilisation »*. |
| **facture.facture_prestations** | Si la collection n’est pas vide (au moins une ligne) → on poursuit. | Sinon → exception : *« La facture doit contenir au moins une prestation »*. |

*(VenteComptantService ajoute avant délégation : si `tiers->type !== 'CLIENT'` → `InvalidArgumentException` « La facture doit être associée à un tiers de type CLIENT ».)*

---

### 3.4 Écriture facture — Résolution des comptes

Après vérifications, on charge `tiers.entreprise`, `facture_prestations.prestation.categoriePrestation`, `facture_prestations.taxes.taxe`. Puis on résout chaque type de compte.

#### Compte client (411)

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **tiers.compte_client_id** | On utilise ce compte pour la ligne débit client (montant TTC). | On passe à l’étape 2. |
| 2 | **tiers.compte_defaut_client_id** | On utilise ce compte. | On passe à l’étape 3. |
| 3 | **entreprise.compte_client_par_defaut_id** | On utilise ce compte. | Exception : compte client non défini (message explicite tiers / entreprise). |

*Service utilisé : CompteTiersService.resoudreCompteClient(tiers, entreprise).*

#### Comptes de vente (707, etc.)

Pour **chaque ligne** de la facture (`facture_prestations`) : prestation → catégorie. Si `categorie_prestation.compte_plan_comptable_vente_id` renseigné → on l’utilise. Sinon `compte_defaut_vente_id` → sinon `entreprise.compte_vente_par_defaut_id`. Sinon → exception. Les montants HT sont **groupés par compte_id**. *Service : CompteCategoriePrestationService.resoudreCompteVente(categorie, entreprise).*

#### Comptes de taxes (44571, etc.)

Pour **chaque taxe** des lignes : si `est_comptabilisable = false` → on ignore. Si `taxe.compte_collecte_id` renseigné → on l’utilise. Sinon taxe enfant et parent avec `compte_collecte_id` → on utilise le compte du parent. Sinon TVA et `entreprise.compte_tva_collectee_par_defaut_id` → on l’utilise. Sinon → exception ou taxe ignorée. Toutes les lignes de taxes sont en **crédit**.

---

### 3.5 Écriture facture — Construction de l’écriture

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Récupérer le **journal VE (Ventes)** pour l’entreprise (actif). | On l’utilise pour l’écriture. | Exception : journal VE manquant ou inactif. |
| 2 | Récupérer l’**exercice comptable** (date_facture dans la plage date_debut / date_fin, statut ouvert). | On associe l’écriture à cet exercice. | exercice_id peut rester null. |
| 3 | Créer l’**en-tête** dans `ecritures_comptables` (journal_id, exercice_id, facture_id, tiers_id, type_ecriture = 'facture', date_comptable, libellé, statut, etc.). | On obtient l’écriture. | — |
| 4 | Créer la **ligne débit client** : compte résolu, débit = montant TTC de la facture, crédit = 0. | Ligne 1 enregistrée. | — |
| 5 | Créer les **lignes crédit ventes** : pour chaque compte résolu, crédit = montant HT groupé, débit = 0. | Lignes ventes enregistrées. | — |
| 6 | Créer les **lignes crédit taxes** : pour chaque taxe comptabilisable, crédit = montant_taxe, débit = 0. | Lignes taxes enregistrées. | — |
| 7 | **Vérifier l’équilibre** : total débit = total crédit. Mettre à jour total_debit, total_credit, est_equilibree ; montant_non_lettre = total_debit. | Écriture équilibrée. | Exception : écriture non équilibrée. |
| 8 | Sauvegarder l’écriture. | Écriture de facture disponible. | — |

---

### 3.6 Écriture encaissement — Vérifications (PaiementEcritureComptableService)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **paiement.tiers_id** | Si renseigné → on poursuit (le paiement est lié à un tiers). | Sinon → exception : *« Le paiement doit être associé à un tiers (client ou fournisseur) »*. |
| **paiement.moyen_paiement_id** | Si renseigné → on poursuit (nécessaire pour obtenir le journal et le compte trésorerie). | Sinon → exception : *« Le paiement doit être associé à un moyen de paiement »*. |
| **paiement.type** | Si égal à `'entrant'` (client) ou `'sortant'` (fournisseur) → on poursuit. | Sinon → exception : *« Le type de paiement doit être "entrant" ou "sortant" »*. |
| **paiement.montant** | Si strictement supérieur à 0 → on poursuit. | Sinon → exception : *« Le montant du paiement doit être supérieur à 0 »*. |
| **paiement.date_paiement** | Si renseignée → on poursuit (date d’écriture, exercice). | Sinon → exception : *« Le paiement doit avoir une date de paiement »*. |

*(VenteComptantService impose en plus : `tiers->type === 'CLIENT'`, donc type paiement = `'entrant'`.)*

---

### 3.7 Écriture encaissement — Résolution des comptes

Après vérifications, on charge les relations `tiers`, `moyenPaiement.journal`, `entreprise`. Puis on résout l’entreprise, le journal, le compte trésorerie et le compte tiers.

#### Entreprise (contexte)

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **paiement.entreprise_id** et **paiement.entreprise** | On utilise cette entreprise. | On passe à l’étape 2. |
| 2 | **paiement.tiers.entreprise_id** et entreprise trouvée | On utilise cette entreprise. | On passe à l’étape 3. |
| 3 | **Entreprise** avec `actif = true` | On utilise cette entreprise. | On prend la première entreprise. |
| 4 | Aucune entreprise | — | Exception : *« Aucune entreprise trouvée »*. |

#### Journal comptable (déterminé par le moyen de paiement)

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **paiement.moyenPaiement** | On poursuit pour obtenir le journal. | Exception : *« Le moyen de paiement associé au paiement est introuvable »*. |
| 2 | **moyen_paiement.journal** (relation journal) | On utilise ce journal (ex. BQ, CA). | Exception : *« Le moyen de paiement … n'a pas de journal comptable associé »*. |
| 3 | **journal.actif** | Si actif → on utilise ce journal. | Exception : *« Le journal … n'est pas actif »*. |
| 4 | **journal.entreprise_id** = entreprise.id | Si égal → on utilise ce journal. | Exception : *« Le journal n'appartient pas à l'entreprise »*. |

#### Compte de trésorerie (512 Banque, 530 Caisse, etc.)

Le compte trésorerie est résolu **à partir du journal** (celui du moyen de paiement). Service utilisé : **CompteJournalService.resoudreCompteTresorerie(journal)**. Si `journal.compte_tresorerie_id` renseigné → on l’utilise. Sinon `journal.compte_defaut_tresorerie_id`. Sinon selon `journal.type_journal` : caisse → 571, banque ou autre → 521. Sinon → exception.

#### Compte tiers — Client (411) pour paiement entrant

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **tiers.compte_client_id** | On utilise ce compte pour la ligne client (C pour encaissement). | On passe à l’étape 2. |
| 2 | **tiers.compte_defaut_client_id** | On utilise ce compte. | On passe à l’étape 3. |
| 3 | **entreprise.compte_client_par_defaut_id** | On utilise ce compte. | Exception : compte client non défini. |

*Service utilisé : CompteTiersService.resoudreCompteClient(tiers, entreprise).*

---

### 3.8 Écriture encaissement — Construction de l’écriture

Pour un **paiement client (entrant)** : une écriture à 2 lignes — Client en **crédit**, Trésorerie en **débit**.

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Déterminer l’**exercice comptable** : exercice contenant `date_paiement`, sinon exercice courant. | On associe l’écriture à cet exercice (ou null). | exercice_id peut rester null. |
| 2 | Créer l’**en-tête** dans `ecritures_comptables` : journal_id (du moyen de paiement), exercice_id, paiement_id, tiers_id, type_ecriture = `'paiement'`, date_comptable = date_paiement, libellé, type_piece = `'paiement_client'`, statut = `'validee'`, etc. | On obtient l’écriture. | — |
| 3 | **Ligne 1** : compte **client** (résolu ci‑dessus), **crédit** = montant du paiement, débit = 0. Libellé inclut raison sociale du tiers et ref paiement. | Ligne 1 enregistrée. | — |
| 4 | **Ligne 2** : compte **trésorerie** (résolu ci‑dessus), **débit** = montant du paiement, crédit = 0. Libellé inclut nom du moyen de paiement et ref. | Ligne 2 enregistrée. | — |
| 5 | **Vérifier l’équilibre** : total débit = total crédit (tolérance 0,01 €). Mettre à jour total_debit, total_credit, ecart, est_equilibree. | Si écart ≤ 0,01 → écriture équilibrée. | Si écart > 0,01 → exception. |
| 6 | **Montant non lettré** : pour paiement entrant (client), montant_non_lettre = total_credit (ligne client). Sauvegarder. | Écriture prête pour lettrage avec la facture. | — |

---

### 3.9 Tableau récapitulatif — Importance des champs (écriture facture)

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

---

### 3.10 Tableau récapitulatif — Importance des champs (écriture encaissement)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **tiers_id** | paiements | Lien client ; compte client. | Oui |
| **type** | paiements | `'entrant'` = client (C client, D trésorerie). | Oui |
| **moyen_paiement_id** | paiements | Obtenir journal puis compte trésorerie. | Oui |
| **montant**, **date_paiement** | paiements | Montant des lignes ; date et exercice. | Oui |
| **moyenPaiement.journal** | moyen_paiement | Journal de l’écriture (BQ, CA). | Oui |
| **journal.compte_tresorerie_id**, **compte_defaut_tresorerie_id**, **type_journal** | journaux_comptables | Compte trésorerie (512, 531, etc.). | Oui (résolution) |
| **compte_client_id**, **compte_defaut_client_id** | tiers | Compte client. | Non / défaut entreprise |

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données facture (tiers_id, date, montants, type). |
| **facture_prestations** | Lecture | Lignes (prestation_id, quantity, montant_prestation). |
| **prestations**, **categorie_prestation** | Lecture | Comptes de vente. |
| **facture_prestation_taxes**, **taxes** | Lecture | Taxes et comptes collecte. |
| **tiers**, **entreprises** | Lecture | Comptes client par défaut. |
| **paiements** | Lecture | Montant, date, tiers_id, moyen_paiement_id. |
| **moyen_paiement**, **journaux_comptables** | Lecture | Journal et compte trésorerie. |
| **ecritures_comptables**, **lignes_ecritures_comptables** | Écriture | En-têtes et lignes (facture + encaissement). |
| **plan_comptable** (instances) | Lecture | Comptes 411, 707, 44571, 512, etc. |

---

## 5. Exemple concret reflétant l’implémentation

**Données** : Client SARL Martin (tiers_id = 15, type = CLIENT, compte_client_id = 411002). Facture 124 : 1 ligne « Conseil » (prestation 8, catégorie 707200), 1 500 € HT, TVA 20 % → 300 €, TTC 1 800 €. Paiement 60 : 1 800 €, tiers_id = 15, moyen = CB (journal CA, compte 531000).

**Code** :

```php
$facture = Facture::find(124);
$paiement = Paiement::find(60);
$service = app(IVenteComptantService::class);
$resultat = $service->genererEcrituresFactureEtEncaissement($facture, $paiement);
```

**Résultat** : `$resultat['facture']` = écriture journal VE (D 411002 1 800, C 707200 1 500, C 445710 300). `$resultat['paiement']` = écriture journal CA (D 531000 1 800, C 411002 1 800).

---

## 6. Voir aussi

- [IVenteComptantService](./IVenteComptantService.md)
- [VenteCreditService](./VenteCreditService.md) (détail complet des § 3.2 à 3.10)
- **FactureEcritureComptableService**, **PaiementEcritureComptableService**
- **CompteTiersService**, **CompteCategoriePrestationService**, **CompteJournalService**
