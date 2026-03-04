# VenteAvoirClientService — Service Avoir client

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteAvoirClientService.php`  
**Interface :** [IVenteAvoirClientService](./IVenteAvoirClientService.md)

---

## 1. Importance en comptabilité

Le **VenteAvoirClientService** implémente le flux de l’**avoir client** : il garantit que seuls les avoirs de type **client** (tag = 'client') sont traités, puis **délègue** à **AvoirService** pour la génération des écritures (avoir, imputation, remboursement). Son rôle est de **filtrer par flux (avoir client)** et d’**exposer** les méthodes du contrat IVenteAvoirClientService en s’appuyant sur AvoirService.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| **Émission d’un avoir client** | Workflow ou API `POST .../ventes-ecritures/avoir/{avoirId}` | `genererEcritureAvoir($avoir)` |
| **Imputation avoir sur facture** | Workflow ou API | `genererEcritureImputationAvoir($avoirId, $factureId, $montantImputation)` |
| **Remboursement avoir** | Workflow ou API | `genererEcritureRemboursement($avoirId, $paiement)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **AvoirService** : génération des écritures avoir (creerEcritureAvoir), imputation (imputerAvoir → creerEcritureImputation), remboursement (rembourserAvoir → creerEcritureRemboursement).

---

### 3.2 genererEcritureAvoir — Entrée (VenteAvoirClientService)

1. **Vérifier** : `($avoir->tag ?? 'client') === 'client'`. Sinon → `InvalidArgumentException` « L'avoir doit concerner un client (tag=client) ».
2. Déléguer à **AvoirService::genererEcritureAvoirPourFacture($avoir)**.

Dans **AvoirService.genererEcritureAvoirPourFacture** : si une écriture existe déjà (facture_id, type_ecriture = 'avoir') → la retourner. Sinon tag = avoir.tag ?? 'client' ; appeler creerEcritureAvoir(avoir.id, tag).

---

### 3.3 Écriture avoir — Vérifications (AvoirService.creerEcritureAvoir, tag = client)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **avoir.tiers** | Si le tiers est chargé et existe → on poursuit. | Sinon → exception : *« Tiers introuvable pour l'avoir »*. |
| **entreprise** | Si trouvée (tiers.entreprise ou Entreprise actif ou first) → on poursuit. | Sinon → exception : *« Entreprise introuvable »*. |

---

### 3.4 Écriture avoir — Résolution des comptes (tag = client)

**Compte client (411)** : CompteTiersService.resoudreCompteClient(tiers, entreprise). Si tiers.compte_client_id renseigné → on l’utilise. Sinon tiers.compte_defaut_client_id. Sinon entreprise.compte_client_par_defaut_id. Sinon → exception. Utilisé pour la **ligne débit** (montant TTC).

**Compte vente (701)** : getCompte('701000', entreprise.id) — recherche dans le plan comptable d’un compte de code 701000 (ou équivalent) pour l’entreprise. Ligne **crédit** (montant HT).

**Compte TVA collectée (443)** : getCompte('443000', entreprise.id). Ligne **crédit** (montant TVA).

**Journal** : getJournal(entreprise.id, 'client') — typiquement journal VE (Ventes).

---

### 3.5 Écriture avoir — Construction (tag = client)

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Créer l’**en-tête** dans `ecritures_comptables` : identifiant, numero, numero_piece = avoir.numero_facture, date_comptable = avoir.date_facture, libellé « Avoir {numero} », journal_id, entreprise_id, facture_id = avoir.id, tiers_id, type_ecriture = 'avoir', type_piece = 'avoir_client', statut = 'validee'. | On obtient l’écriture. | — |
| 2 | **Ligne 1** : compte **ventes** (701), débit = 0, **crédit** = montant HT. | Ligne 1 enregistrée. | — |
| 3 | **Ligne 2** : compte **TVA** (443), débit = 0, **crédit** = montant TVA. | Ligne 2 enregistrée. | — |
| 4 | **Ligne 3** : compte **client** (411), **débit** = montant TTC, crédit = 0. | Ligne 3 enregistrée. | — |
| 5 | **Vérifier l’équilibre** (verifierEquilibre). | Écriture équilibrée. | Exception si déséquilibre. |

---

### 3.6 Écriture imputation — Vérifications (AvoirService.imputerAvoir)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **avoir.type** | Si égal à `'avoir'` → on poursuit. | Sinon → exception : *« Le document n'est pas un avoir »*. |
| **facture.type** | Si égal à `'facture'` → on poursuit. | Sinon → exception : *« Le document cible n'est pas une facture »*. |
| **avoir.tiers_id = facture.tiers_id** | On poursuit. | Sinon → exception : *« Les tiers sont différents »*. |
| **avoir.tag = facture.tag** | On poursuit. | Sinon → exception : *« Les types sont incompatibles (client vs fournisseur) »*. |
| **Aucune imputation existante** (avoir_imputations) | On poursuit. | Sinon → exception : *« Cet avoir est déjà imputé sur cette facture »*. |
| **Montant à imputer** | Si fourni et ≤ solde avoir et ≤ solde facture → on l’utilise. Sinon montant = min(solde avoir, solde facture). Si montant > solde avoir ou > solde facture → exception. | Exception selon le cas. |

---

### 3.7 Écriture imputation — Résolution des comptes et construction

**Compte client (411)** : CompteTiersService.resoudreCompteClient(avoir.tiers, entreprise). Même compte pour les deux lignes. **Journal** : getJournal(entreprise.id, avoir.tag) — VE pour client.

**Construction** : En-tête (type_ecriture = 'avoir', type_piece = 'imputation_avoir_client', libellé « Imputation avoir … sur facture … »). Ligne 1 : compte 411, **débit** = montant (référence « Facture origine »). Ligne 2 : compte 411, **crédit** = montant (référence « Facture cible »). Création enregistrement avoir_imputations. Mise à jour avoir (montant_impute_avoir, statut_avoir) et facture (montant_paye, montant_restant, etat_paiement).

---

### 3.8 Écriture remboursement — Vérifications (AvoirService.rembourserAvoir)

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **avoir.type** | Si égal à `'avoir'` → on poursuit. | Sinon → exception : *« Le document n'est pas un avoir »*. |
| **avoir.statut_avoir** | Si ≠ 'rembourse' → on poursuit. | Sinon → exception : *« L'avoir est déjà remboursé »*. |
| **avoir.montant_impute_avoir** | Si = 0 (ou non renseigné) → on peut rembourser. | Sinon → exception : *« L'avoir est déjà partiellement imputé. Impossible de rembourser. »*. |
| **Journal** | Si journal_id fourni (ex. via Paiement) → on l’utilise. Sinon si moyen_paiement_id et MoyenPaiement.journal_id → on utilise ce journal_id. | Sinon → exception : *« Le moyen de paiement n'a pas de journal configuré »*. |

---

### 3.9 Écriture remboursement — Résolution des comptes et construction (tag = client)

**Compte client (411)** : CompteTiersService.resoudreCompteClient(avoir.tiers, entreprise). Ligne **débit** (on rembourse = diminution créance).

**Compte de trésorerie** : CompteJournalService.resoudreCompteTresorerie(journal). Ligne **crédit** (sortie de trésorerie).

**Construction** : Création **Paiement** (ref = RBT-…, type = 'sortant', montant = |avoir.montant_ttc|, moyen_paiement_id, journal_id, date_paiement = now()). En-tête écriture (type_ecriture = 'paiement', type_piece = 'paiement_client'). Ligne 1 : compte **411**, **débit** = montant. Ligne 2 : compte **trésorerie**, **crédit** = montant. Mise à jour avoir (statut_avoir = 'rembourse', montant_rembourse, date_remboursement).

---

### 3.10 Tableau récapitulatif — Importance des champs (écriture avoir)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **tag** | factures (avoir) | Filtrer avoir client (tag = 'client') ; déterminer journal et sens des lignes. | Oui |
| **tiers_id** | factures (avoir) | Lien client ; résolution compte 411. | Oui |
| **montant_ht**, **montant_tva**, **montant_ttc** | factures (avoir) | Montants des lignes (ventes, TVA, client). | Oui |
| **date_facture**, **numero_facture** | factures (avoir) | Date et pièce de l’écriture. | Oui |
| **compte_client_id**, **compte_defaut_client_id** | tiers | Compte 411 (priorité 1 et 2). | Non |
| **compte_client_par_defaut_id** | entreprises | Compte 411 (priorité 3). | Oui si rien sur tiers |
| **getCompte('701000')**, **getCompte('443000')** | plan_comptable / AvoirService | Comptes vente et TVA pour annulation (implémentation actuelle). | Oui |

---

### 3.11 Tableau récapitulatif — Importance des champs (imputation)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **avoir_id**, **facture_id** | — | Avoir et facture cible ; même tiers et même tag. | Oui |
| **avoir.type** = 'avoir', **facture.type** = 'facture' | factures | Validation. | Oui |
| **avoir.tiers_id** = **facture.tiers_id** | factures | Même client. | Oui |
| **avoir.tag** = **facture.tag** | factures | Même flux (client). | Oui |
| **montant_impute_avoir**, **montant_ttc** (avoir) ; **montant_restant** (facture) | factures | Calcul soldes ; montant à imputer ≤ min(solde avoir, solde facture). | Oui |
| **compte_client_id** (tiers) | tiers / entreprises | Compte 411 pour les deux lignes. | Oui (résolution) |

---

### 3.12 Tableau récapitulatif — Importance des champs (remboursement)

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **avoir_id** | — | Avoir à rembourser. | Oui |
| **avoir.type** = 'avoir' | factures | Validation. | Oui |
| **avoir.statut_avoir** ≠ 'rembourse' | factures | Pas déjà remboursé. | Oui |
| **avoir.montant_impute_avoir** = 0 | factures | Remboursement total uniquement si non imputé. | Oui |
| **moyen_paiement_id**, **journal_id** | paiement / moyen_paiement | Journal pour l’écriture et résolution compte trésorerie. Si journal_id fourni (ex. via Paiement) → utilisé ; sinon journal_id du moyen de paiement. | Oui (journal requis) |
| **compte_tresorerie_id**, **compte_defaut_tresorerie_id**, **type_journal** | journaux_comptables | Compte trésorerie (512, 530). | Oui (résolution) |
| **compte_client_id** (tiers) | tiers / entreprises | Compte 411 débit. | Oui (résolution) |

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture / Écriture | Avoir (type, tag, montants, tiers_id) ; facture (montant_paye, montant_restant, etat_paiement). |
| **tiers**, **entreprises** | Lecture | Comptes client. |
| **paiements** | Lecture / Écriture | Remboursement (création) ; moyen_paiement_id, journal_id. |
| **moyen_paiement**, **journaux_comptables** | Lecture | Journal et compte trésorerie. |
| **ecritures_comptables**, **lignes_ecritures_comptables** | Écriture | Avoir, imputation, remboursement. |
| **avoir_imputations** | Écriture | Enregistrement imputation. |
| **plan_comptable** (instances) | Lecture | 411, 701, 443, 512, 530. |

---

## 5. Exemple concret reflétant l’implémentation

**Avoir** 200 (AVR-2026-001, tag = client, 1 200 € TTC). **Écriture avoir** : C 701000 1 000, C 443000 200, D 411001 1 200. **Imputation** sur facture 123 (1 200 €) : D 411001 1 200, C 411001 1 200. **Remboursement** : Paiement créé (sortant, 1 200 €) ; écriture : D 411001 1 200, C 512000 1 200. VenteAvoirClientService retourne l’écriture existante ou créée (avoir, imputation ou remboursement) selon la méthode appelée.

---

## 6. Voir aussi

- [IVenteAvoirClientService](./IVenteAvoirClientService.md)
- **AvoirService** (creerEcritureAvoir, imputerAvoir, rembourserAvoir, creerEcritureImputation, creerEcritureRemboursement)
- **CompteTiersService**, **CompteJournalService**
