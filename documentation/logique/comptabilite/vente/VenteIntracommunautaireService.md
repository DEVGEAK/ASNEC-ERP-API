# VenteIntracommunautaireService — Service Vente intracommunautaire

**Fichier :** `modules/comptabilite/src/App/Services/Vente/VenteIntracommunautaireService.php`  
**Interface :** [IVenteIntracommunautaireService](./IVenteIntracommunautaireService.md)

---

## 1. Importance en comptabilité

Le **VenteIntracommunautaireService** implémente le flux des **livraisons intracommunautaires** : facture client à un assujetti TVA dans un autre État membre de l’UE, **sans TVA collectée**. L’écriture est construite **directement** dans le service (sans délégation à FactureEcritureComptableService) : journal **VE**, ligne **débit Clients (411)** (montant HT = créance), lignes **crédit Ventes (707)** par compte (HT groupé par compte). Aucune ligne de taxe (44571) n’est créée.

---

## 2. Moment d’intervention

| Moment | Appelant | Méthode |
|--------|----------|--------|
| **Émission d’une facture client intracommunautaire** | Workflow ou API `POST .../ventes-ecritures/intracommunautaire/facture/{factureId}` | `genererEcritureFacture($facture)` |

---

## 3. Logique de programmation et écritures

### 3.1 Dépendances

- **CompteTiersService** : résolution du compte client (411) à partir du tiers et de l’entreprise.
- **CompteCategoriePrestationService** : résolution du compte de vente (707, etc.) à partir de la catégorie de la prestation et de l’entreprise.

---

### 3.2 genererEcritureFacture — Vérifications

| Champ / Condition | Si oui | Si non |
|-------------------|--------|--------|
| **facture.tiers** | Si chargé et existe → on poursuit. | Sinon → exception : *« La facture doit être associée à un client »*. |
| **facture.tiers.type** | Si égal à `'CLIENT'` → on poursuit. | Sinon → exception : *« La facture doit être associée à un client »*. |
| **facture.montant_ht** | Si (float) montant_ht > 0 → on poursuit. | Sinon → exception : *« Montant HT requis pour une vente intracommunautaire »*. |
| **Chaque facture_prestation** | Si prestation et prestation.categoriePrestation existent → on poursuit. | Sinon → exception : *« Prestation sans catégorie »*. |

Toutes les vérifications sont faites après chargement des relations : `tiers.entreprise`, `facture_prestations.prestation.categoriePrestation`.

---

### 3.3 Résolution de l’entreprise et du journal

| Étape | Champ / Source | Si renseigné | Si non renseigné |
|-------|----------------|--------------|------------------|
| 1 | **tiers.entreprise** | On utilise cette entreprise. | On passe à l’étape 2. |
| 2 | **Entreprise** avec `actif = true` | On utilise cette entreprise. | On passe à l’étape 3. |
| 3 | **Entreprise::first()** | On utilise cette entreprise. | Exception si aucune entreprise. |

**Journal** : JournalComptable pour entreprise_id, code = 'VE', actif = true. findOrFail → sinon exception.

**Exercice** : ExerciceComptable pour entreprise_id, date_facture entre date_debut et date_fin, statut = 'ouvert'. first() → peut être null.

---

### 3.4 Résolution des comptes

#### Compte client (411)

CompteTiersService.resoudreCompteClient(tiers, entreprise). Si tiers.compte_client_id renseigné → on l’utilise. Sinon tiers.compte_defaut_client_id. Sinon entreprise.compte_client_par_defaut_id. Sinon → exception. Utilisé pour la **ligne débit** (montant HT de la facture = créance TTC car pas de TVA).

#### Comptes de vente (707, etc.)

Pour **chaque** facture_prestation : prestation → categoriePrestation. CompteCategoriePrestationService.resoudreCompteVente(categoriePrestation, entreprise). Montant HT de la ligne = (montant_prestation ?? 0) * (quantity ?? 1). Les montants sont **groupés par compte_id** : si plusieurs lignes ont le même compte, on additionne les montants HT. Si après boucle **aucune ligne** (tableau lignesVente vide), on utilise entreprise.compte_vente_par_defaut_id ou PlanComptableInstance où code LIKE '707%' ; sinon exception (« Compte vente par défaut requis »). Lignes en **crédit**.

---

### 3.5 Construction de l’écriture

| Étape | Action | Si réussi | Si échec |
|-------|--------|-----------|----------|
| 1 | Créer l’**en-tête** dans `ecritures_comptables` : identifiant = 'EC-VE-INTRA-' . facture.id . '-' . uniqid(), numero = facture.numero_facture, entreprise_id, journal_id (VE), exercice_id (optionnel), facture_id, tiers_id, type_ecriture = 'facture', numero_piece, date_comptable = date_facture, libellé « Livraison intracommunautaire - {raison_sociale} - {numero_facture} », statut = 'validee', type_piece = 'facture_client_intracommunautaire', total_debit = 0, total_credit = 0, etc. | On obtient l’écriture. | — |
| 2 | **Ligne 1** : compte **client** (compteClientId), **débit** = montantHT, crédit = 0, libellé « {raison_sociale} - Livraison intracommunautaire », reference = numero_facture, ordre = 1. | Ligne 1 enregistrée. | — |
| 3 | **Lignes suivantes** : pour chaque (compteId, mt) dans lignesVente, compte **vente** (compteId), débit = 0, **crédit** = mt, libellé « Ventes intracommunautaires », reference = numero_facture, ordre = 2, 3, … | Lignes enregistrées. | — |
| 4 | **Vérifier l’équilibre** (ecriture.verifierEquilibre()). | total_debit = total_credit. | Exception si déséquilibre. |
| 5 | ecriture.montant_non_lettre = ecriture.total_debit ; ecriture.save(). Transaction commit. | Écriture disponible pour lettrage. | — |

Transaction DB : beginTransaction au début ; commit en cas de succès ; rollBack en cas d’exception.

---

### 3.6 Tableau récapitulatif — Importance des champs

| Champ | Table / Source | Rôle | Obligatoire |
|-------|----------------|------|-------------|
| **tiers_id** | factures | Lien client ; résolution compte 411. | Oui |
| **type** | tiers | Doit être CLIENT. | Oui |
| **compte_client_id**, **compte_defaut_client_id** | tiers | Compte 411 priorité 1 et 2. | Non |
| **compte_client_par_defaut_id** | entreprises | Compte 411 priorité 3. | Oui si rien sur tiers |
| **date_facture**, **numero_facture** | factures | Date et pièce ; exercice. | Oui |
| **montant_ht** | factures | Montant total HT (créance) ; doit être > 0. | Oui |
| **facture_prestations** | factures | Lignes pour calcul HT par ligne et comptes vente (prestation → catégorie). | Au moins 1 ligne avec catégorie |
| **prestation_id**, **quantity**, **montant_prestation** | facture_prestations | Calcul HT par ligne ; lien vers catégorie. | Oui |
| **categorie_prestation_id** | prestations | Lien vers catégorie pour résolution compte vente. | Oui |
| **compte_plan_comptable_vente_id**, **compte_defaut_vente_id** | categorie_prestation | Compte vente priorité 1 et 2. | Non |
| **compte_vente_par_defaut_id** | entreprises | Compte vente priorité 3 ou défaut si pas de lignes. | Oui si pas de lignes ou rien sur catégorie |
| **entreprise_id** | tiers ou entreprises | Contexte ; journal VE. | Oui |
| **journal** (code VE, actif) | journaux_comptables | Journal de l’écriture. | Oui |

---

## 4. Tables impliquées

| Table | Lecture / Écriture | Rôle |
|-------|--------------------|------|
| **factures** | Lecture | tiers_id, date_facture, numero_facture, montant_ht, facture_prestations. |
| **facture_prestations** | Lecture | prestation_id, quantity, montant_prestation. |
| **prestations** | Lecture | categoriePrestation. |
| **categorie_prestation** | Lecture | Comptes de vente. |
| **tiers** | Lecture | type, compte_client_id, compte_defaut_client_id, raison_sociale, entreprise_id. |
| **entreprises** | Lecture | compte_client_par_defaut_id, compte_vente_par_defaut_id. |
| **journaux_comptables** | Lecture | Journal VE. |
| **exercices_comptables** | Lecture | Exercice ouvert. |
| **ecritures_comptables** | Écriture | En-tête. |
| **lignes_ecritures_comptables** | Écriture | Lignes débit/crédit. |
| **plan_comptable** (instances) | Lecture | 411, 707. |

---

## 5. Exemple concret reflétant l’implémentation

**Données** : Facture 160, tiers_id = 30 (CLIENT), montant_ht = 10 000. Prestation catégorie 707200. Client compte 411004.

**Code** :

```php
$facture = Facture::with(['tiers.entreprise', 'facture_prestations.prestation.categoriePrestation'])->find(160);
$ecriture = app(IVenteIntracommunautaireService::class)->genererEcritureFacture($facture);
```

**Résultat** : Écriture journal VE — D 411004 (Clients) 10 000,00 ; C 707200 (Ventes) 10 000,00. Pas de ligne TVA.

---

## 6. Voir aussi

- [IVenteIntracommunautaireService](./IVenteIntracommunautaireService.md)
- **CompteTiersService**, **CompteCategoriePrestationService**
- [VenteCreditService](./VenteCreditService.md) (flux facture avec TVA)
