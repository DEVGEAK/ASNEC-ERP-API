# Cas d'Utilisation - Système de Taxes avec Enfants

## 📋 Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Logique de calcul](#logique-de-calcul)
3. [Structure des données](#structure-des-données)
4. [Scénarios d'utilisation](#scénarios-dutilisation)
5. [Exemples de calculs](#exemples-de-calculs)
6. [Flux de données](#flux-de-données)

---

## ⚠️ Note importante sur la structure

La table `facture_prestation_taxes` utilise **`facture_prestation_id`** (et non `prestation_id`) pour lier les taxes à une **ligne de prestation** spécifique dans une facture. Cela permet de :
- Calculer les taxes sur le montant HT de la ligne (quantité × prix unitaire)
- Gérer les cas où les taxes varient selon le contexte
- Maintenir une traçabilité précise de chaque taxe

**Structure de la hiérarchie** :
```
factures
  └── facture_prestations (ligne de prestation avec quantity, montant_prestation)
        └── facture_prestation_taxes (taxes appliquées à cette ligne)
```

---

## Vue d'ensemble

Le système de taxes permet de gérer des taxes complexes avec une hiérarchie parent/enfant. Les taxes enfants sont calculées sur le montant de la taxe parente, pas sur le montant HT.

### Caractéristiques

- **Taxes parentes** : Calculées sur le montant HT de la prestation
- **Taxes enfants** : Calculées sur le montant de la taxe parente (taxe sur taxe)
- **Calcul hybride** : Frontend calcule pour l'UX, backend recalcule et valide
- **Persistance** : Toutes les taxes sont stockées dans `facture_prestation_taxes`

---

## Logique de calcul

### Formule de base

#### Taxe parente
```
montantTaxeParente = (montantHT × tauxParente) / 100
```

#### Taxe enfant
```
montantTaxeEnfant = (montantTaxeParente × tauxEnfant) / 100
```

#### Total des taxes
```
totalTaxes = somme(toutes les taxes parentes) + somme(toutes les taxes enfants)
```

### Ordre de calcul

1. Calculer toutes les taxes parentes sur le HT
2. Pour chaque taxe parente, calculer ses taxes enfants sur le montant de la taxe parente
3. Somme de tous les montants (parentes + enfants)

---

## Structure des données

### Table `facture_prestation_taxes`

**Note importante** : Cette table stocke les taxes au niveau de chaque **ligne de prestation** dans une facture (`facture_prestation_id`), pas directement au niveau de la prestation. Cela permet de gérer les cas où les taxes peuvent varier selon le contexte (quantité, montant HT, etc.).

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | bigint | ID unique |
| `facture_prestation_id` | bigint | **FK vers `facture_prestations`** (OBLIGATOIRE - lien avec la ligne de prestation) |
| `taxe_id` | bigint | FK vers `taxes` |
| `montant_taxe` | decimal(15,2) | Montant calculé de la taxe |
| `taux` | decimal(5,2) | Taux en pourcentage |
| `is_parent` | boolean | true si parente, false si enfant |
| `parent_taxe_id` | bigint nullable | FK vers `facture_prestation_taxes` (si enfant) |
| `created_by` | bigint nullable | Utilisateur créateur |
| `updated_by` | bigint nullable | Utilisateur modificateur |
| `created_at` | timestamp | Date de création |
| `updated_at` | timestamp | Date de modification |
| `deleted_at` | timestamp nullable | Soft delete |

**Relations** :
- `facture_prestation_id` → `facture_prestations` → `factures` et `prestations`
- `taxe_id` → `taxes`
- `parent_taxe_id` → `facture_prestation_taxes` (auto-référence pour les taxes enfants)

**Pourquoi `facture_prestation_id` et non `prestation_id` ?**
- Les taxes sont calculées sur le montant HT de la **ligne** (quantité × prix unitaire)
- Les taxes peuvent varier selon le contexte (même prestation, taxes différentes)
- Traçabilité précise : chaque taxe est liée à une ligne spécifique de facture
| `created_by` | bigint nullable | Utilisateur créateur |
| `updated_by` | bigint nullable | Utilisateur modificateur |
| `created_at` | timestamp | Date de création |
| `updated_at` | timestamp | Date de modification |
| `deleted_at` | timestamp nullable | Soft delete |

**Relations** :
- `facture_prestation_id` → `facture_prestations` → `factures` et `prestations`
- `taxe_id` → `taxes`
- `parent_taxe_id` → `facture_prestation_taxes` (auto-référence pour les taxes enfants)

### Structure JSON envoyée par le frontend

```json
{
  "prestations": [
    {
      "prestation_id": 123,
      "quantity": 2,
      "montant_prestation": 1000.00,
      "taxes": [
        {
          "id": 1,
          "taux": 18,
          "montant_taxe": 360.00,
          "enfants": [
            {
              "id": 2,
              "taux": 5,
              "montant_taxe": 18.00
            }
          ]
        }
      ]
    }
  ]
}
```

---

## Scénarios d'utilisation

### Scénario 1 : Prestation avec une seule taxe parente (TVA simple)

**Contexte** : Facture d'une prestation avec TVA 18%

**Données** :
- Montant HT : 1000 FCFA
- Quantité : 1
- Taxe : TVA 18%

**Calcul** :
1. Montant HT ligne : 1000 × 1 = 1000 FCFA
2. Taxe parente (TVA 18%) : 1000 × 18% = 180 FCFA
3. Total taxes : 180 FCFA
4. Montant TTC : 1000 + 180 = 1180 FCFA

**Tables impliquées et lignes enregistrées** :

| Table | Nombre de lignes | Détails |
|-------|------------------|---------|
| `factures` | 1 | Facture créée avec montants calculés |
| `facture_prestations` | 1 | Ligne de prestation (prestation_id, quantity=1, montant_prestation=1000) |
| `facture_prestation_taxes` | 1 | Taxe parente (facture_prestation_id, taxe_id=1, taux=18, montant_taxe=180, is_parent=true) |

---

### Scénario 2 : Prestation avec taxe parente et taxe enfant

**Contexte** : Facture avec TVA 18% + Taxe sur TVA 5%

**Données** :
- Montant HT : 1000 FCFA
- Quantité : 2
- Taxe parente : TVA 18%
- Taxe enfant : Taxe sur TVA 5%

**Calcul** :
1. Montant HT ligne : 1000 × 2 = 2000 FCFA
2. Taxe parente (TVA 18%) : 2000 × 18% = 360 FCFA
3. Taxe enfant (sur TVA 5%) : 360 × 5% = 18 FCFA
4. Total taxes : 360 + 18 = 378 FCFA
5. Montant TTC : 2000 + 378 = 2378 FCFA

**Tables impliquées et lignes enregistrées** :

| Table | Nombre de lignes | Détails |
|-------|------------------|---------|
| `factures` | 1 | Facture créée avec montants calculés |
| `facture_prestations` | 1 | Ligne de prestation (prestation_id, quantity=2, montant_prestation=1000) |
| `facture_prestation_taxes` | 2 | <ul><li>Ligne 1 : Taxe parente (facture_prestation_id, taxe_id=1, taux=18, montant_taxe=360, is_parent=true, parent_taxe_id=null)</li><li>Ligne 2 : Taxe enfant (facture_prestation_id, taxe_id=2, taux=5, montant_taxe=18, is_parent=false, parent_taxe_id=ID_ligne_1)</li></ul> |

---

### Scénario 3 : Prestation avec plusieurs taxes parentes

**Contexte** : Facture avec TVA 18% + Taxe spéciale 2%

**Données** :
- Montant HT : 1000 FCFA
- Quantité : 1
- Taxe 1 : TVA 18%
- Taxe 2 : Taxe spéciale 2%

**Calcul** :
1. Montant HT ligne : 1000 × 1 = 1000 FCFA
2. Taxe parente 1 (TVA 18%) : 1000 × 18% = 180 FCFA
3. Taxe parente 2 (Taxe spéciale 2%) : 1000 × 2% = 20 FCFA
4. Total taxes : 180 + 20 = 200 FCFA
5. Montant TTC : 1000 + 200 = 1200 FCFA

**Tables impliquées et lignes enregistrées** :

| Table | Nombre de lignes | Détails |
|-------|------------------|---------|
| `factures` | 1 | Facture créée avec montants calculés |
| `facture_prestations` | 1 | Ligne de prestation (prestation_id, quantity=1, montant_prestation=1000) |
| `facture_prestation_taxes` | 2 | <ul><li>Ligne 1 : Taxe parente 1 (facture_prestation_id, taxe_id=1, taux=18, montant_taxe=180, is_parent=true, parent_taxe_id=null)</li><li>Ligne 2 : Taxe parente 2 (facture_prestation_id, taxe_id=3, taux=2, montant_taxe=20, is_parent=true, parent_taxe_id=null)</li></ul> |

---

### Scénario 4 : Prestation avec taxe parente ayant plusieurs enfants

**Contexte** : Facture avec TVA 18% ayant 2 taxes enfants

**Données** :
- Montant HT : 1000 FCFA
- Quantité : 1
- Taxe parente : TVA 18%
- Taxe enfant 1 : Taxe sur TVA 5%
- Taxe enfant 2 : Taxe additionnelle 2%

**Calcul** :
1. Montant HT ligne : 1000 × 1 = 1000 FCFA
2. Taxe parente (TVA 18%) : 1000 × 18% = 180 FCFA
3. Taxe enfant 1 (sur TVA 5%) : 180 × 5% = 9 FCFA
4. Taxe enfant 2 (sur TVA 2%) : 180 × 2% = 3.6 FCFA
5. Total taxes : 180 + 9 + 3.6 = 192.6 FCFA
6. Montant TTC : 1000 + 192.6 = 1192.6 FCFA

**Tables impliquées et lignes enregistrées** :

| Table | Nombre de lignes | Détails |
|-------|------------------|---------|
| `factures` | 1 | Facture créée avec montants calculés |
| `facture_prestations` | 1 | Ligne de prestation (prestation_id, quantity=1, montant_prestation=1000) |
| `facture_prestation_taxes` | 3 | <ul><li>Ligne 1 : Taxe parente (facture_prestation_id, taxe_id=1, taux=18, montant_taxe=180, is_parent=true, parent_taxe_id=null)</li><li>Ligne 2 : Taxe enfant 1 (facture_prestation_id, taxe_id=2, taux=5, montant_taxe=9, is_parent=false, parent_taxe_id=ID_ligne_1)</li><li>Ligne 3 : Taxe enfant 2 (facture_prestation_id, taxe_id=4, taux=2, montant_taxe=3.6, is_parent=false, parent_taxe_id=ID_ligne_1)</li></ul> |

---

### Scénario 5 : Prestation sans taxes

**Contexte** : Facture d'une prestation exonérée de taxes

**Données** :
- Montant HT : 1000 FCFA
- Quantité : 1
- Taxes : Aucune

**Calcul** :
1. Montant HT ligne : 1000 × 1 = 1000 FCFA
2. Total taxes : 0 FCFA
3. Montant TTC : 1000 + 0 = 1000 FCFA

**Tables impliquées et lignes enregistrées** :

| Table | Nombre de lignes | Détails |
|-------|------------------|---------|
| `factures` | 1 | Facture créée avec montants calculés |
| `facture_prestations` | 1 | Ligne de prestation (prestation_id, quantity=1, montant_prestation=1000) |
| `facture_prestation_taxes` | 0 | Aucune taxe enregistrée |

---

### Scénario 6 : Modification d'une prestation avec taxes

**Contexte** : Modification de la quantité d'une prestation ayant des taxes

**Données initiales** :
- Montant HT : 1000 FCFA
- Quantité : 1
- Taxe : TVA 18% (180 FCFA)

**Modification** :
- Nouvelle quantité : 3

**Calcul** :
1. Montant HT ligne : 1000 × 3 = 3000 FCFA
2. Taxe parente (TVA 18%) : 3000 × 18% = 540 FCFA
3. Total taxes : 540 FCFA

**Action backend** :
1. Supprimer les taxes existantes (soft delete)
2. Recalculer et créer les nouvelles taxes
3. Recalculer les montants de la facture

**Tables impliquées et lignes enregistrées** :

| Table | Action | Détails |
|-------|--------|---------|
| `facture_prestations` | UPDATE | Mise à jour de quantity (1 → 3) |
| `facture_prestation_taxes` | DELETE (soft) | Suppression des anciennes taxes (deleted_at renseigné) |
| `facture_prestation_taxes` | INSERT | Création de nouvelles taxes (facture_prestation_id, taxe_id=1, taux=18, montant_taxe=540, is_parent=true) |
| `factures` | UPDATE | Recalcul des montants (montant_ht, montant_tva, montant_ttc) |

---

### Scénario 7 : Facture avec plusieurs prestations ayant des taxes différentes

**Contexte** : Facture avec 2 prestations, chacune avec des taxes différentes

**Prestation 1** :
- Montant HT : 1000 FCFA, Quantité : 1
- Taxe : TVA 18% (180 FCFA)

**Prestation 2** :
- Montant HT : 500 FCFA, Quantité : 2
- Taxe : TVA 18% (180 FCFA) + Taxe sur TVA 5% (9 FCFA)

**Calcul global** :
1. Montant HT total : (1000 × 1) + (500 × 2) = 2000 FCFA
2. Taxes prestation 1 : 180 FCFA
3. Taxes prestation 2 : 180 + 9 = 189 FCFA
4. Total taxes : 180 + 189 = 369 FCFA
5. Montant TTC : 2000 + 369 = 2369 FCFA

**Tables impliquées et lignes enregistrées** :

| Table | Nombre de lignes | Détails |
|-------|------------------|---------|
| `factures` | 1 | Facture créée avec montants calculés (montant_ht=2000, montant_tva=369, montant_ttc=2369) |
| `facture_prestations` | 2 | <ul><li>Ligne 1 : Prestation 1 (prestation_id=1, quantity=1, montant_prestation=1000)</li><li>Ligne 2 : Prestation 2 (prestation_id=2, quantity=2, montant_prestation=500)</li></ul> |
| `facture_prestation_taxes` | 3 | <ul><li>Ligne 1 : Taxe prestation 1 (facture_prestation_id=ID_ligne_1, taxe_id=1, taux=18, montant_taxe=180, is_parent=true)</li><li>Ligne 2 : Taxe parente prestation 2 (facture_prestation_id=ID_ligne_2, taxe_id=1, taux=18, montant_taxe=180, is_parent=true)</li><li>Ligne 3 : Taxe enfant prestation 2 (facture_prestation_id=ID_ligne_2, taxe_id=2, taux=5, montant_taxe=9, is_parent=false, parent_taxe_id=ID_ligne_2)</li></ul> |

---

## Exemples de calculs

### Exemple 1 : Calcul simple

```
Prestation : 1000 FCFA × 2 = 2000 FCFA HT
TVA 18% : 2000 × 18% = 360 FCFA
Total TTC : 2000 + 360 = 2360 FCFA
```

### Exemple 2 : Calcul avec taxe enfant

```
Prestation : 1000 FCFA × 1 = 1000 FCFA HT
TVA 18% (parente) : 1000 × 18% = 180 FCFA
Taxe sur TVA 5% (enfant) : 180 × 5% = 9 FCFA
Total taxes : 180 + 9 = 189 FCFA
Total TTC : 1000 + 189 = 1189 FCFA
```

### Exemple 3 : Calcul avec plusieurs taxes parentes

```
Prestation : 1000 FCFA × 1 = 1000 FCFA HT
TVA 18% : 1000 × 18% = 180 FCFA
Taxe spéciale 2% : 1000 × 2% = 20 FCFA
Total taxes : 180 + 20 = 200 FCFA
Total TTC : 1000 + 200 = 1200 FCFA
```

---

## Flux de données

### 1. Création d'une facture avec taxes

```
Frontend
  ↓
1. Utilisateur ajoute une prestation
2. Frontend calcule les taxes (parentes + enfants)
3. Frontend affiche les montants en temps réel
  ↓
Payload envoyé
  ↓
Backend (FactureCreationRequest)
  ↓
4. Validation des IDs et montants des taxes
  ↓
Backend (FactureCreationService)
  ↓
5. Création de la facture
6. Création des prestations
  ↓
Backend (FacturePrestationService)
  ↓
7. Recalcul des taxes (logique parent/enfant)
8. Création des enregistrements dans facture_prestation_taxes
  ↓
Backend (FactureCalculService)
  ↓
9. Recalcul des montants totaux (HT, TVA, TTC)
10. Mise à jour de la facture
```

### 2. Modification d'une prestation avec taxes

```
Frontend
  ↓
1. Utilisateur modifie la quantité/montant
2. Frontend recalcule les taxes
  ↓
Payload envoyé
  ↓
Backend (FacturePrestationRequest)
  ↓
3. Validation
  ↓
Backend (FacturePrestationService)
  ↓
4. Suppression des taxes existantes
5. Recalcul et création des nouvelles taxes
  ↓
Backend (FactureCalculService)
  ↓
6. Recalcul des montants totaux
```

### 3. Recalcul automatique

```
Chaque modification de prestation
  ↓
FacturePrestationService
  ↓
Recalcul des taxes
  ↓
FactureCalculService::recalculateMontants()
  ↓
1. Pour chaque prestation :
   - Récupérer les taxes depuis facture_prestation_taxes
   - Somme des montants
2. Calculer HT total
3. Calculer TVA total (somme de toutes les taxes)
4. Calculer TTC
5. Mettre à jour la facture
```

---

## Règles métier importantes

### 1. Calcul hybride

- **Frontend** : Calcule pour l'affichage en temps réel (UX)
- **Backend** : Recalcule et valide (source de vérité)
- **Stockage** : Montants calculés par le backend

### 2. Ordre de calcul

- Toujours calculer les taxes parentes en premier
- Ensuite calculer les taxes enfants sur le montant de la taxe parente
- Ne jamais calculer une taxe enfant directement sur le HT

### 3. Validation

- Les IDs des taxes doivent exister dans la table `taxes`
- Les montants envoyés par le frontend sont validés mais recalculés par le backend
- Le backend a toujours le dernier mot sur les montants stockés

### 4. Persistance

- Toutes les taxes (parentes et enfants) sont stockées dans `facture_prestation_taxes`
- Chaque taxe a un enregistrement séparé
- La relation parent/enfant est maintenue via `parent_taxe_id`
- **Important** : Les taxes sont liées à `facture_prestation_id` (ligne de prestation), pas directement à `prestation_id`
  - Cela permet de gérer les cas où les taxes varient selon le contexte
  - Chaque ligne de prestation peut avoir ses propres taxes

---

## Notes techniques

### Performance

- Les calculs sont effectués en mémoire (pas de requêtes SQL multiples)
- Les taxes sont chargées avec les prestations via les relations Eloquent
- Index sur `facture_prestation_id` et `taxe_id` pour optimiser les requêtes

### Cohérence des données

- Les transactions DB garantissent la cohérence
- Si une erreur survient, tout est annulé (rollback)
- Les montants sont arrondis à 2 décimales

### Traçabilité

- Chaque taxe enregistre `created_by` et `updated_by`
- Les dates de création/modification sont tracées
- Soft deletes pour conserver l'historique

---

## Support

Pour toute question sur le système de taxes, consulter :
- Le code source : `FacturePrestationService::addTaxesToPrestation()`
- Le code source : `FactureCalculService::calculateTaxesForPrestation()`
- La documentation principale : `DOCUMENTATION_FACTURE.md`

