# VenteCreditService — Service Vente à crédit

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteCreditService.php`  
**Interface :** [IVenteCreditService](./IVenteCreditService.md)

---

## 1. Importance en comptabilité

Le **VenteCreditService** implémente le flux de la **vente à crédit** (prestation ou marchandise livrée, règlement différé). Il garantit que seules les factures et paiements concernant un **client** (tiers de type CLIENT) génèrent des écritures de vente et d’encaissement. Il ne calcule pas lui‑même les comptes ni les lignes : il **vérifie le contexte** (tiers = CLIENT) puis **délègue** à :

- **FactureEcritureComptableService** pour l’écriture de facture (Client D, Ventes C, TVA C) ;
- **PaiementEcritureComptableService** pour l’écriture d’encaissement (Trésorerie D, Client C).

Son rôle est donc de **filtrer par flux (vente client)** et d’**orchestrer** les services existants.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| Après émission / validation d’une **facture client** à régler ultérieurement | Workflow facture ou API `POST .../ventes-ecritures/credit/facture/{factureId}` | `genererEcritureFacture($facture)` |
| Lors de l’**enregistrement d’un paiement client** | Workflow paiement ou API `POST .../ventes-ecritures/credit/encaissement/{paiementId}` | `genererEcritureEncaissement($paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **FactureEcritureComptableService** : construction de l’écriture de facture (vérifications, résolution des comptes, création des lignes).
- **PaiementEcritureComptableService** : construction de l’écriture d’encaissement.

---

### 3.2 genererEcritureFacture — Vérifications (FactureEcritureComptableService)

Toutes les vérifications sont effectuées avant toute résolution de compte ou création d’écriture.

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **facture.type** | Si égal à `'facture'` → on poursuit (devis et proforma ne sont pas comptabilisés en écriture définitive). | Sinon → exception : *« Seules les factures peuvent être comptabilisées (pas les devis) »*. |
| **facture.tiers** | Si le tiers est chargé et existe → on poursuit. | Sinon → exception : *« La facture doit être associée à un tiers »*. |
| **facture.tiers.type** | Si égal à `'CLIENT'` (ou `'FOURNISSEUR'` pour l’achat ; ici vente = CLIENT) → on poursuit. | Sinon → exception : *« Le tiers doit être de type FOURNISSEUR ou CLIENT pour être comptabilisé »*. |
| **facture.date_facture** | Si renseignée → on poursuit (utilisée pour l’exercice et les lignes). | Sinon → exception : *« La date de facture est obligatoire pour la comptabilisation »*. |
| **facture.numero_facture** | Si renseigné → on poursuit (utilisé comme pièce justificative). | Sinon → exception : *« Le numéro de facture est obligatoire pour la comptabilisation »*. |
| **facture.facture_prestations** | Si la collection n’est pas vide (au moins une ligne) → on poursuit. | Sinon → exception : *« La facture doit contenir au moins une prestation »*. |

*(VenteCreditService ajoute avant délégation : si `tiers->type !== 'CLIENT'` → `InvalidArgumentException` « La facture doit être associée à un tiers de type CLIENT pour une vente à crédit ».)*

---

### 3.3 genererEcritureFacture — Résolution des comptes

Après vérifications, on charge `tiers.entreprise`, `facture_prestations.prestation.categoriePrestation`, `facture_prestations.taxes.taxe` (et enfants). Puis on résout chaque type de compte.

#### Compte client (411)

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **tiers.compte_client_id** | On utilise ce compte pour la ligne débit client (montant TTC). | On passe à l’étape 2. |
| 2 | **tiers.compte_defaut_client_id** | On utilise ce compte. | On passe à l’étape 3. |
| 3 | **entreprise.compte_client_par_defaut_id** | On utilise ce compte. | Exception : *« Le compte client n'est pas défini. Veuillez configurer le compte client sur le tiers … ou définir un compte client par défaut sur l'entreprise … »*. |

*Service utilisé : CompteTiersService.resoudreCompteClient(tiers, entreprise).*

#### Comptes de vente (707, etc.)

Pour **chaque ligne** de la facture (`facture_prestations`) :

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **prestation** (ligne) | On prend la prestation pour obtenir la catégorie. | Exception : *« La prestation associée à la ligne de facture est introuvable »*. |
| 2 | **prestation.categoriePrestation** | On utilise cette catégorie pour résoudre le compte vente. | Exception : *« La prestation … n'a pas de catégorie associée »*. |
| 3 | **categorie_prestation.compte_plan_comptable_vente_id** | On utilise ce compte pour le montant HT de la ligne (montant_prestation × quantity). | On passe à l’étape 4. |
| 4 | **categorie_prestation.compte_defaut_vente_id** | On utilise ce compte. | On passe à l’étape 5. |
| 5 | **entreprise.compte_vente_par_defaut_id** | On utilise ce compte. | Exception : *« Le compte de vente n'est pas défini pour la catégorie … »*. |

Les montants HT sont **groupés par compte_id** : si deux lignes utilisent le même compte (ex. 707200), on additionne les montants HT sur une seule ligne crédit.

*Service utilisé : CompteCategoriePrestationService.resoudreCompteVente(categorie, entreprise).*

#### Comptes de taxes (44571, etc.)

Pour **chaque taxe** liée aux lignes (`facture_prestation_taxes`, avec taxe parente et enfants) :

| Étape | Champ / Condition | Si oui | Si non |
|-------|-------------------|--------|--------|
| 1 | **taxe** existe | On poursuit. | La taxe est ignorée (pas de ligne). |
| 2 | **taxe.est_comptabilisable** (ou équivalent) | On prend en compte la taxe pour une ligne crédit. | La taxe est ignorée. |
| 3 | Taxe **enfant** (parent_taxe_id renseigné) et parent **non comptabilisable** | — | La taxe enfant est ignorée. |
| 4 | **taxe.compte_collecte_id** | On utilise ce compte pour le montant de la taxe (ligne crédit). | On passe à l’étape 5 (ou 6 si taxe enfant). |
| 5 | Taxe **enfant** et **taxe_parente.compte_collecte_id** | On utilise le compte du parent. | On passe à l’étape 6. |
| 6 | Taxe de type **TVA** (code contient "TVA") et **entreprise.compte_tva_collectee_par_defaut_id** | On utilise ce compte par défaut. | Exception ou taxe ignorée selon configuration (TVA sans compte = erreur explicite). |

Toutes les lignes de taxes sont en **crédit** (TVA collectée = dette envers l’État).

---

### 3.4 genererEcritureFacture — Construction de l’écriture

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Récupérer le **journal VE (Ventes)** pour l’entreprise (actif). | On l’utilise pour l’écriture. | Exception : journal VE manquant ou inactif. |
| 2 | Récupérer l’**exercice comptable** (date_facture dans la plage date_debut / date_fin, statut ouvert). | On associe l’écriture à cet exercice. | exercice_id peut rester null (écriture tout de même créée). |
| 3 | Créer l’**en-tête** dans `ecritures_comptables` (journal_id, exercice_id, facture_id, tiers_id, type_ecriture = 'facture', date_comptable, libellé, statut, etc.). | On obtient l’écriture. | — |
| 4 | Créer la **ligne débit client** : compte résolu (étape 3.3), débit = montant TTC de la facture, crédit = 0. | Ligne 1 enregistrée. | — |
| 5 | Créer les **lignes crédit ventes** : pour chaque compte résolu (étape 3.3), crédit = montant HT groupé, débit = 0. | Lignes ventes enregistrées. | — |
| 6 | Créer les **lignes crédit taxes** : pour chaque taxe comptabilisable, crédit = montant_taxe, débit = 0. | Lignes taxes enregistrées. | — |
| 7 | **Vérifier l’équilibre** : total débit = total crédit. | On met à jour total_debit, total_credit, est_equilibree sur l’écriture ; montant_non_lettre = total_debit (créance client). | Exception : écriture non équilibrée. |
| 8 | Sauvegarder l’écriture. | Écriture de facture disponible pour lettrage et rapports. | — |

---

### 3.5 Tableau récapitulatif — Importance des champs

Champs utilisés dans la logique (écriture de facture vente à crédit) et rôle de chacun.

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **type** | factures | Filtrer les documents comptabilisables : seul `'facture'` est accepté (pas devis ni proforma). | Oui |
| **tiers_id** | factures | Lier la facture au client ; sans tiers, pas de compte client ni de type CLIENT. | Oui |
| **type** | tiers | Déterminer le flux : CLIENT → vente (journal VE, compte client en débit) ; FOURNISSEUR → achat. | Oui |
| **compte_client_id** | tiers | Compte client spécifique au tiers ; priorité 1 pour la ligne débit client. | Non (défaut possible) |
| **compte_defaut_client_id** | tiers | Compte client par défaut du tiers ; priorité 2. | Non |
| **compte_client_par_defaut_id** | entreprises | Compte client par défaut de l’entreprise ; priorité 3. | Oui si rien sur le tiers |
| **date_facture** | factures | Date d’écriture, choix de l’exercice comptable. | Oui |
| **numero_facture** | factures | Pièce justificative de l’écriture. | Oui |
| **facture_prestations** | factures (relation) | Source des montants HT et des comptes de vente (via prestation → catégorie). | Au moins 1 ligne |
| **prestation_id** | facture_prestations | Lien vers la prestation pour obtenir la catégorie. | Oui |
| **categorie_prestation_id** | prestations | Lien vers la catégorie qui porte les comptes de vente. | Oui |
| **compte_plan_comptable_vente_id** | categorie_prestation | Compte de vente spécifique à la catégorie ; priorité 1. | Non |
| **compte_defaut_vente_id** | categorie_prestation | Compte de vente par défaut de la catégorie ; priorité 2. | Non |
| **compte_vente_par_defaut_id** | entreprises | Compte de vente par défaut ; priorité 3. | Oui si rien sur la catégorie |
| **montant_prestation**, **quantity** | facture_prestations | Calcul du montant HT par ligne (HT = montant_prestation × quantity). | Oui |
| **facture_prestation_taxes** | facture_prestations (relation) | Source des montants de taxes (TVA, etc.) et des comptes de collecte. | Non (facture sans TVA possible) |
| **taxe_id**, **montant_taxe** | facture_prestation_taxes | Taxe appliquée et montant pour la ligne crédit. | Oui si taxe présente |
| **est_comptabilisable** | taxes | Si false, la taxe ne génère pas de ligne d’écriture. | — |
| **compte_collecte_id** | taxes | Compte de TVA collectée (ou autre taxe) ; priorité 1. | Non (défaut entreprise pour TVA) |
| **compte_tva_collectee_par_defaut_id** | entreprises | Compte TVA collectée par défaut si la taxe est une TVA sans compte. | Oui pour TVA sans compte |
| **entreprise_id** | tiers ou entreprises | Contexte pour tous les comptes par défaut et le journal VE. | Oui (direct ou via tiers) |

---

### 3.6 genererEcritureEncaissement — Entrée (VenteCreditService)

1. Charger la relation `tiers` si besoin (`loadMissing('tiers')`).
2. **Vérifier** : `$paiement->tiers` existe et `tiers->type === 'CLIENT'`. Sinon → `InvalidArgumentException` « Le paiement doit concerner un client ».
3. Déléguer à **PaiementEcritureComptableService::genererEcritureComptable($paiement)**.

La suite décrit la logique **dans PaiementEcritureComptableService** (écriture paiement client = encaissement).

---

### 3.7 Écriture paiement (encaissement) — Vérifications (PaiementEcritureComptableService)

Toutes les vérifications sont effectuées avant toute résolution de compte ou création d’écriture.

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **paiement.tiers_id** | Si renseigné → on poursuit (le paiement est lié à un tiers). | Sinon → exception : *« Le paiement doit être associé à un tiers (client ou fournisseur) »*. |
| **paiement.moyen_paiement_id** | Si renseigné → on poursuit (nécessaire pour obtenir le journal et le compte trésorerie). | Sinon → exception : *« Le paiement doit être associé à un moyen de paiement »*. |
| **paiement.type** | Si égal à `'entrant'` (client) ou `'sortant'` (fournisseur) → on poursuit. | Sinon → exception : *« Le type de paiement doit être "entrant" ou "sortant" »*. |
| **paiement.montant** | Si strictement supérieur à 0 → on poursuit (montant utilisé pour les deux lignes d’écriture). | Sinon → exception : *« Le montant du paiement doit être supérieur à 0 »*. |
| **paiement.date_paiement** | Si renseignée → on poursuit (date d’écriture, date de pièce, exercice). | Sinon → exception : *« Le paiement doit avoir une date de paiement »*. |

*(Pour la vente à crédit, VenteCreditService impose en plus : `tiers->type === 'CLIENT'`, donc type paiement = `'entrant'`.)*

---

### 3.8 Écriture paiement — Résolution des comptes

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

Le compte trésorerie est résolu **à partir du journal** (et non du paiement directement). Service utilisé : **CompteJournalService.resoudreCompteTresorerie(journal)**.

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **journal.compte_tresorerie_id** | On utilise ce compte pour la ligne trésorerie (D pour client, C pour fournisseur). | On passe à l’étape 2. |
| 2 | **journal.compte_defaut_tresorerie_id** | On utilise ce compte. | On passe à l’étape 3. |
| 3 | **journal.type_journal** | Si `'caisse'` → compte type 571 ; si `'banque'` ou autre → compte type 521 (recherche dans plan_comptable). Si trouvé → on l’utilise. | On passe à l’étape 4. |
| 4 | Aucun compte trouvé | — | Exception : *« Le journal … n'a pas de compte de trésorerie associé »*. |

#### Compte tiers — Client (411) pour paiement entrant

Pour un **paiement client** (type = `'entrant'`), même hiérarchie que pour l’écriture facture :

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **tiers.compte_client_id** | On utilise ce compte pour la ligne client (C pour encaissement). | On passe à l’étape 2. |
| 2 | **tiers.compte_defaut_client_id** | On utilise ce compte. | On passe à l’étape 3. |
| 3 | **entreprise.compte_client_par_defaut_id** | On utilise ce compte. | Exception : compte client non défini (message explicite tiers / entreprise). |

*Service utilisé : CompteTiersService.resoudreCompteClient(tiers, entreprise).*

---

### 3.9 Écriture paiement — Construction de l’écriture

Pour un **paiement client (entrant)** : une écriture à 2 lignes — Client en **crédit** (diminution de la créance), Trésorerie en **débit** (augmentation de la trésorerie).

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Déterminer l’**exercice comptable** : exercice contenant `date_paiement`, sinon exercice courant, sinon plus récent. | On associe l’écriture à cet exercice (ou null). | exercice_id peut rester null. |
| 2 | Créer l’**en-tête** dans `ecritures_comptables` : identifiant (EC-année-numéro), numero = ref paiement, journal_id (du moyen de paiement), exercice_id, paiement_id, tiers_id, type_ecriture = `'paiement'`, date_comptable = date_paiement, libellé, type_piece = `'paiement_client'`, statut = `'validee'`, etc. | On obtient l’écriture. | — |
| 3 | **Ligne 1** : compte **client** (résolu ci‑dessus), **crédit** = montant du paiement, débit = 0. Libellé inclut raison sociale du tiers et ref paiement. | Ligne 1 enregistrée. | — |
| 4 | **Ligne 2** : compte **trésorerie** (résolu ci‑dessus), **débit** = montant du paiement, crédit = 0. Libellé inclut nom du moyen de paiement et ref. | Ligne 2 enregistrée. | — |
| 5 | **Vérifier l’équilibre** : total débit = total crédit (tolérance 0,01 €). Mettre à jour total_debit, total_credit, ecart, est_equilibree sur l’écriture. | Si écart ≤ 0,01 → écriture équilibrée. | Si écart > 0,01 → exception : écriture non équilibrée. |
| 6 | **Montant non lettré** : pour paiement entrant (client), montant_non_lettre = total_credit (ligne client). Sauvegarder. | Écriture prête pour lettrage ultérieur avec la facture. | — |

*(Pour un paiement fournisseur (sortant), les lignes sont inversées : débit fournisseur, crédit trésorerie.)*

---

### 3.10 Tableau récapitulatif — Importance des champs (écriture paiement)

Champs utilisés dans la logique d’**écriture d’encaissement** (paiement client) et rôle de chacun.

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **tiers_id** | paiements | Lier le paiement au client ; sans tiers, pas de compte client ni de libellé. | Oui |
| **type** | paiements | Déterminer le sens des lignes : `'entrant'` = client (C client, D trésorerie) ; `'sortant'` = fournisseur (D fournisseur, C trésorerie). | Oui |
| **moyen_paiement_id** | paiements | Obtenir le journal comptable (moyen_paiement.journal_id) puis le compte de trésorerie. | Oui |
| **montant** | paiements | Montant des deux lignes (crédit client et débit trésorerie pour encaissement). | Oui (> 0) |
| **date_paiement** | paiements | Date d’écriture, date de pièce, détermination de l’exercice. | Oui |
| **ref** | paiements | Numéro de pièce, libellés, référence des lignes (ou défaut PAY-{id}). | Non (défaut utilisé) |
| **entreprise_id** | paiements | Contexte entreprise (comptes par défaut, cohérence journal). | Non (résolution via tiers ou entreprise active) |
| **tiers** (relation) | paiements | Accès raison_sociale (libellé), type (CLIENT/FOURNISSEUR), comptes client/fournisseur. | Oui |
| **compte_client_id** | tiers | Compte client spécifique au tiers ; priorité 1. | Non |
| **compte_defaut_client_id** | tiers | Compte client par défaut du tiers ; priorité 2. | Non |
| **compte_client_par_defaut_id** | entreprises | Compte client par défaut ; priorité 3. | Oui si rien sur le tiers |
| **moyenPaiement** (relation) | paiements | Accès au journal (moyen_paiement.journal_id) et au nom (libellé). | Oui |
| **journal** (relation) | moyen_paiement | Journal utilisé pour l’écriture (BQ, CA, etc.) et résolution du compte trésorerie. | Oui |
| **journal.actif** | journaux_comptables | Le journal doit être actif pour être utilisé. | Oui |
| **journal.entreprise_id** | journaux_comptables | Le journal doit appartenir à l’entreprise du contexte. | Oui |
| **compte_tresorerie_id** | journaux_comptables | Compte de trésorerie spécifique au journal ; priorité 1. | Non |
| **compte_defaut_tresorerie_id** | journaux_comptables | Compte trésorerie par défaut du journal ; priorité 2. | Non |
| **type_journal** | journaux_comptables | Si aucun compte sur le journal : caisse → 571, banque ou autre → 521 (recherche dans plan_comptable). | Oui si pas de compte sur le journal |

---

### 3.11 Méthodes privées (VenteCreditService)

- **verifierFactureClient(Facture $facture)** : charge `tiers` si besoin ; si absent ou `type !== 'CLIENT'` → `InvalidArgumentException`.
- **verifierPaiementClient(Paiement $paiement)** : idem pour le paiement (tiers type CLIENT).

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | Données facture (tiers_id, date, montants, type). |
| **facture_prestations** | Lecture | Lignes (prestation_id, quantity, montant_prestation). |
| **prestations** | Lecture | Lien vers categoriePrestation. |
| **categorie_prestation** | Lecture | Comptes de vente (compte_plan_comptable_vente_id, compte_defaut_vente_id). |
| **facture_prestation_taxes** | Lecture | Taxes par ligne (taxe_id, montant_taxe). |
| **taxes** | Lecture | compte_collecte_id, est_comptabilisable. |
| **tiers** | Lecture | type, compte_client_id, compte_defaut_client_id. |
| **entreprises** | Lecture | Comptes par défaut (client, vente, TVA collectée). |
| **paiements** | Lecture | Montant, date, tiers_id, moyen_paiement_id, journal_id. |
| **moyen_paiement** | Lecture | journal_id. |
| **journaux_comptables** | Lecture | Journal VE, journal du moyen de paiement. |
| **ecritures_comptables** | Écriture | En-têtes des écritures. |
| **lignes_ecritures_comptables** | Écriture | Lignes débit/crédit. |
| **plan_comptable** (instances) | Lecture | Comptes utilisés (411, 707, 44571, 512, etc.). |

---

## 5. Exemple concret reflétant l’implémentation

### Données

- **Tiers** : SARL Dupont (id = 10, type = CLIENT, compte_client_id = 411001).
- **Prestation** : « Formation » (id = 5, categorie_prestation_id = 2). **Catégorie** id = 2 : « Prestations de services », compte_plan_comptable_vente_id = 707200.
- **Facture** 123 : 1 ligne (prestation 5, 2 000 € HT, qté 1). **Taxe** : TVA 20 % (taxe_id = 1, compte_collecte_id = 445710), montant 400 €.
- **Paiement** 55 : 2 400 €, tiers_id = 10, moyen = Virement (journal BQ, compte trésorerie 512000).

### Code

```php
use Asnec\Comptabilite\App\Interfaces\Vente\IVenteCreditService;

$service = app(IVenteCreditService::class);

// 1) Écriture de facture
$facture = Facture::find(123);
$ecritureFacture = $service->genererEcritureFacture($facture);
```

En base, l’écriture de facture (journal VE) a 3 lignes :

- **D 411001** (Clients) 2 400,00  
- **C 707200** (Ventes) 2 000,00  
- **C 445710** (TVA collectée) 400,00  

Résolution réelle : client via tiers 10 → 411001 ; vente via prestation 5 → catégorie 2 → 707200 ; TVA via taxe 1 → 445710.

```php
// 2) Écriture d’encaissement
$paiement = Paiement::find(55);
$ecritureEncaissement = $service->genererEcritureEncaissement($paiement);
```

En base, l’écriture d’encaissement (journal BQ) :

- **D 512000** (Banque) 2 400,00  
- **C 411001** (Clients) 2 400,00  

### Cas d’erreur

```php
$factureFournisseur = Facture::find(999); // tiers type = FOURNISSEUR
$service->genererEcritureFacture($factureFournisseur);
// → InvalidArgumentException : "La facture doit être associée à un tiers de type CLIENT pour une vente à crédit."
```

---

## 6. Voir aussi

- [IVenteCreditService](./IVenteCreditService.md)
- **FactureEcritureComptableService** : résolution tiers → catégorie prestation → taxes, création écriture facture
- **PaiementEcritureComptableService** : résolution tiers + trésorerie, création écriture encaissement
- **CompteTiersService** : résolution compte client (tiers → entreprise)
- **CompteCategoriePrestationService** : résolution compte vente (catégorie → entreprise)
- Doc métier : `documentation/metiers/comptabilite/ecritures-comptable/01 - Écritures d'achats et de ventes/ecritures_comptables_ventes.md`
