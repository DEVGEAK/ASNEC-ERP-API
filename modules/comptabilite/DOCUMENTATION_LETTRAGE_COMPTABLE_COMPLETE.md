# Documentation Complète - Système de Lettrage Comptable

## 📋 Table des matières

1. [Vue d'ensemble](#vue-densemble)
2. [Architecture](#architecture)
3. [Modèles de données](#modèles-de-données)
4. [Services](#services)
5. [Logique de lettrage](#logique-de-lettrage)
6. [API Endpoints](#api-endpoints)
7. [Interface utilisateur](#interface-utilisateur)
8. [Exemples d'utilisation](#exemples-dutilisation)
9. [Cas d'usage](#cas-dusage)
10. [Points d'attention](#points-dattention)

---

## Vue d'ensemble

Le système de lettrage comptable permet de faire correspondre automatiquement ou manuellement les écritures de débit et de crédit entre elles, notamment pour les comptes clients (411xxx) et fournisseurs (401xxx). Il suit les standards OHADA et est conforme aux pratiques des ERP modernes (Odoo, Sage).

### Caractéristiques principales

- ✅ **Lettrage automatique** : Appariement automatique selon la méthode FIFO
- ✅ **Lettrage 1:1** : Une facture = Un paiement (montant exact)
- ✅ **Lettrage 1:N** : Une facture = Plusieurs paiements (combinaison)
- ✅ **Lettrage N:1** : Plusieurs factures = Un paiement (combinaison)
- ✅ **Lettrage partiel** : Gestion des factures partiellement payées
- ✅ **Interface de réconciliation** : Vue dédiée pour visualiser et lettrer
- ✅ **Transactions atomiques** : Rollback automatique en cas d'erreur
- ✅ **Traçabilité complète** : Historique des lettrages avec dates et utilisateurs

### Principes de base

**Définition du lettrage :**
Le lettrage est l'opération comptable qui consiste à faire correspondre les créances (débits) et les dettes (crédits) d'un même tiers sur un même compte comptable.

**Exemple :**
- Facture client 100 000 FCFA → Débit compte 411000
- Paiement client 100 000 FCFA → Crédit compte 411000
- **Lettrage** : Les deux écritures sont appariées, le solde devient 0

---

## Architecture

### Structure des dossiers

```
modules/comptabilite/src/App/
├── Interfaces/
│   └── ILettrageService.php              # Interface du service de lettrage
│
├── Services/
│   └── LettrageService.php               # Service principal de lettrage
│
├── Models/
│   ├── Lettrage.php                      # Modèle lettrage
│   ├── LettrageEcriture.php              # Modèle pivot lettrage-écriture
│   └── EcritureComptable.php             # Modèle écriture comptable
│
├── Http/
│   └── Controllers/
│       ├── LettrageController.php        # API lettrage automatique
│       └── ReconciliationController.php   # API réconciliation
│
└── database/
    └── migrations/
        ├── create_lettrages_table.php
        ├── create_lettrage_ecritures_table.php
        └── add_lettrage_fields_to_ecritures_comptables_table.php
```

### Frontend

```
app/comptabilite/
├── pages/
│   └── comptabilite/
│       └── cloture/
│           └── reconcilier.vue          # Vue de réconciliation
│
└── stores/
    └── reconciliation.ts                 # Store Pinia pour réconciliation
```

---

## Modèles de données

### 1. Table `lettrages`

Stocke les lettres de lettrage (groupes d'écritures appariées).

**Champs principaux :**

| Champ | Type | Description |
|-------|------|-------------|
| `id` | bigint | Identifiant unique |
| `numero_lettre` | string | Numéro unique (format: LET-YYYY-NNNN) |
| `entreprise_id` | bigint | Entreprise concernée |
| `tiers_id` | bigint | Tiers (client ou fournisseur) |
| `compte_comptable_id` | bigint | Compte comptable (411xxx ou 401xxx) |
| `type` | enum | Type : `client` ou `fournisseur` |
| `date_lettrage` | date | Date du lettrage |
| `montant_total` | decimal | Montant total lettré |
| `montant_debit` | decimal | Total des débits |
| `montant_credit` | decimal | Total des crédits |
| `solde` | decimal | Solde (devrait être 0) |
| `statut` | enum | `brouillon`, `valide`, `annule` |
| `valide_par` | bigint | ID utilisateur ayant validé |
| `date_validation` | datetime | Date de validation |
| `notes` | text | Notes optionnelles |
| `created_by` | bigint | Utilisateur créateur |
| `updated_by` | bigint | Utilisateur modificateur |
| `created_at` | timestamp | Date de création |
| `updated_at` | timestamp | Date de modification |

**Relations :**
- `belongsTo(Tiers)` : Le tiers concerné
- `belongsTo(PlanComptable)` : Le compte comptable
- `belongsToMany(EcritureComptable)` : Les écritures lettrées (via pivot)

### 2. Table `lettrage_ecritures`

Table pivot qui lie les écritures comptables aux lettres de lettrage.

**Champs principaux :**

| Champ | Type | Description |
|-------|------|-------------|
| `id` | bigint | Identifiant unique |
| `lettrage_id` | bigint | Référence à la lettre |
| `ecriture_comptable_id` | bigint | Référence à l'écriture |
| `montant_lettre` | decimal | Montant lettré pour cette écriture |
| `sens` | enum | `debit` ou `credit` |
| `date_lettrage` | datetime | Date du lettrage |
| `created_by` | bigint | Utilisateur créateur |
| `created_at` | timestamp | Date de création |

**Relations :**
- `belongsTo(Lettrage)` : La lettre de lettrage
- `belongsTo(EcritureComptable)` : L'écriture comptable

### 3. Champs ajoutés dans `ecritures_comptables`

**Nouveaux champs pour le lettrage :**

| Champ | Type | Description |
|-------|------|-------------|
| `montant_lettre` | decimal | Montant de l'écriture qui a été lettré |
| `montant_non_lettre` | decimal | Montant non lettré (solde restant) |
| `statut_lettrage` | enum | `non_lettre`, `partiel`, `lettre` |
| `date_lettrage` | datetime | Date du dernier lettrage |

**Calcul des montants :**
```php
// Pour une écriture de facture (débit)
montant_non_lettre = total_debit - montant_lettre

// Pour une écriture de paiement (crédit)
montant_non_lettre = total_credit - montant_lettre

// Statut
statut_lettrage = 
  - 'non_lettre' si montant_lettre = 0
  - 'partiel' si 0 < montant_lettre < total
  - 'lettre' si montant_lettre = total
```

---

## Services

### `LettrageService`

Service principal qui implémente la logique de lettrage automatique.

**Interface :** `ILettrageService`

**Méthode principale :**

#### `lettrerAutomatiquement(int $tiersId, int $compteComptableId): array`

Effectue un lettrage automatique pour un tiers et un compte comptable selon la méthode FIFO.

**Algorithme :**

1. **Récupération des écritures**
   - Récupère toutes les écritures non lettrées (`statut_lettrage` = `non_lettre` ou `partiel`)
   - Filtre par `tiers_id` et `compte_comptable_id` (via `lignes_ecritures_comptables`)
   - Trie par `date_comptable` ASC (FIFO : plus ancien d'abord)
   - Sépare les débits et les crédits

2. **PHASE A : Lettrage 1 débit → N crédits**
   - Pour chaque débit (facture) :
     - Cherche d'abord un crédit exact (1:1)
     - Sinon, combine plusieurs crédits pour atteindre le montant (1:N)
     - Crée un lettrage si trouvé

3. **PHASE B : Lettrage N débits → 1 crédit** ⭐
   - Pour chaque crédit restant (paiement) :
     - Combine plusieurs débits pour atteindre le montant du crédit (N:1)
     - Crée un lettrage si solde = 0

4. **Création du lettrage**
   - Génère un numéro unique (LET-YYYY-NNNN)
   - Crée l'enregistrement `Lettrage`
   - Crée les liens `LettrageEcriture`
   - Met à jour les écritures (`montant_lettre`, `montant_non_lettre`, `statut_lettrage`)

5. **Transaction**
   - Toute l'opération est dans une transaction DB
   - Rollback automatique en cas d'erreur

**Retour :**
```php
[
    'success' => true,
    'count' => 2,                    // Nombre de lettrages créés
    'lettres' => ['LET-2025-0001', 'LET-2025-0002'],
    'message' => '2 lettrage(s) automatique(s) créé(s)'
]
```

**Méthodes privées :**

- `creerLettrage(...)` : Crée un lettrage et met à jour les écritures
- `genererNumeroLettre()` : Génère un numéro unique (LET-YYYY-NNNN)

---

## Logique de lettrage

### Types de lettrage supportés

#### 1. Lettrage 1:1 (Simple)

**Cas :** Une facture correspond exactement à un paiement.

**Exemple :**
```
Facture A : 100 000 FCFA (débit)
Paiement X : 100 000 FCFA (crédit)

→ Lettrage créé : Facture A ↔ Paiement X
```

**Algorithme :**
```php
// Pour chaque débit
$creditExact = $credits->first(function($c) use ($montant) {
    return abs($c->montant_non_lettre - $montant) < 0.01;
});

if ($creditExact) {
    // Créer lettrage 1:1
}
```

#### 2. Lettrage 1:N (Une facture, plusieurs paiements)

**Cas :** Une facture est payée en plusieurs fois.

**Exemple :**
```
Facture A : 100 000 FCFA (débit)
Paiement X : 50 000 FCFA (crédit)
Paiement Y : 50 000 FCFA (crédit)

→ Lettrage créé : Facture A ↔ Paiement X + Paiement Y
```

**Algorithme :**
```php
// Pour chaque débit
$soldeRestant = $montantDebit;
foreach ($credits as $credit) {
    $montantUtilise = min($credit->montant_non_lettre, $soldeRestant);
    $creditsALettrer[] = $credit;
    $soldeRestant -= $montantUtilise;
    if ($soldeRestant <= 0.01) break;
}

if ($soldeRestant <= 0.01) {
    // Créer lettrage 1:N
}
```

#### 3. Lettrage N:1 (Plusieurs factures, un paiement) ⭐ NOUVEAU

**Cas :** Un paiement unique paie plusieurs factures.

**Exemple :**
```
Facture A : 50 000 FCFA (débit)
Facture B : 68 000 FCFA (débit)
Paiement Z : 118 000 FCFA (crédit)

→ Lettrage créé : Facture A + Facture B ↔ Paiement Z
```

**Algorithme :**
```php
// Pour chaque crédit restant
$montantCredit = $credit->montant_non_lettre;
$soldeRestant = $montantCredit;
foreach ($debits as $debit) {
    $montantUtilise = min($debit->montant_non_lettre, $soldeRestant);
    $debitsALettrer[] = $debit;
    $soldeRestant -= $montantUtilise;
    if ($soldeRestant <= 0.01) break;
}

if ($soldeRestant <= 0.01) {
    // Créer lettrage N:1
}
```

### Méthode FIFO (First In, First Out)

**Principe :**
Les écritures sont lettrées dans l'ordre chronologique (plus ancien d'abord).

**Tri :**
```php
->orderBy('date_comptable', 'ASC')  // Plus ancien d'abord
```

**Avantages :**
- Conforme aux standards comptables OHADA
- Facilite le suivi des échéances
- Évite les incohérences temporelles

### Gestion du lettrage partiel

**Cas :** Une facture est partiellement payée.

**Exemple :**
```
Facture A : 100 000 FCFA (débit)
Paiement X : 60 000 FCFA (crédit)

→ Lettrage partiel créé : 60 000 FCFA lettré
→ Facture A : statut = 'partiel', montant_non_lettre = 40 000 FCFA
→ Paiement X : statut = 'lettre', montant_non_lettre = 0
```

**Mise à jour des statuts :**
```php
$nouveauMontantLettre = $ecriture->montant_lettre + $montantLettre;
$nouveauMontantNonLettre = $ecriture->montant_non_lettre - $montantLettre;

$nouveauStatut = 'lettre';
if ($nouveauMontantNonLettre > 0.01) {
    $nouveauStatut = 'partiel';
}

$ecriture->update([
    'montant_lettre' => $nouveauMontantLettre,
    'montant_non_lettre' => max(0, $nouveauMontantNonLettre),
    'statut_lettrage' => $nouveauStatut,
]);
```

---

## API Endpoints

### 1. Lettrage automatique

**POST** `/api/v1/comptabilite/lettrage/automatique`

Effectue un lettrage automatique pour un tiers et un compte comptable.

**Authentification :** Bearer Token requis

**Headers :**
```
Content-Type: application/json
Accept: application/json
Authorization: Bearer {token}
```

**Body :**
```json
{
  "tiers_id": 1,
  "compte_comptable_id": 5
}
```

**Validation :**
- `tiers_id` : Requis, entier, doit exister dans `tiers`
- `compte_comptable_id` : Requis, entier, doit exister dans `plan_comptable`

**Réponse succès (200) :**
```json
{
  "success": true,
  "count": 2,
  "lettres": ["LET-2025-0001", "LET-2025-0002"],
  "message": "2 lettrage(s) automatique(s) créé(s)"
}
```

**Réponse erreur (400/422/500) :**
```json
{
  "success": false,
  "message": "Erreur : ...",
  "errors": {...}
}
```

### 2. Récupération des tiers avec écritures non lettrées

**GET** `/api/v1/comptabilite/reconciliation/tiers-avec-ecritures`

Récupère la liste paginée des tiers ayant des écritures non lettrées.

**Query Parameters :**
- `search` : Recherche textuelle (raison sociale, code, email, téléphone)
- `type` : Filtrer par type (`CLIENT`, `FOURNISSEUR`)
- `sort_by` : Champ de tri (défaut: `created_at`)
- `sort_order` : Ordre (`asc`, `desc`)
- `per_page` : Nombre d'éléments par page (défaut: 50)
- `page` : Numéro de page (défaut: 1)

**Réponse (200) :**
```json
{
  "data": [
    {
      "id": 1,
      "raison_sociale": "Client ABC",
      "type": "CLIENT",
      "ecritures_non_lettrees": [
        {
          "id": 10,
          "identifiant": "EC-2025-000010",
          "date_comptable": "2025-01-15",
          "montant_non_lettre": 50000.00,
          "statut_lettrage": "non_lettre",
          "journal": {
            "code": "VE",
            "libelle": "Ventes"
          }
        }
      ],
      "total_debit_non_lettre": 50000.00,
      "total_credit_non_lettre": 0.00,
      "solde_non_lettre": 50000.00
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 50,
    "total": 10,
    "last_page": 1
  }
}
```

### 3. Récupération des comptes comptables par tiers

**GET** `/api/v1/comptabilite/reconciliation/comptes-by-tiers/{tiersId}`

Récupère la liste des comptes comptables distincts ayant des écritures non lettrées pour un tiers.

**Réponse (200) :**
```json
{
  "data": [
    {
      "id": 5,
      "numero": "411000",
      "libelle": "Clients",
      "type": "client"
    }
  ]
}
```

---

## Interface utilisateur

### Vue de réconciliation

**Route :** `/comptabilite/cloture/reconcilier`

**Fonctionnalités :**

1. **Liste des tiers**
   - Affichage paginé des tiers avec écritures non lettrées
   - Filtres : Type (CLIENT/FOURNISSEUR), Recherche textuelle
   - Colonnes : Raison sociale, Type, Solde non lettré, Actions

2. **Modal de lettrage**
   - Sélection du compte comptable (si plusieurs comptes)
   - Affichage des écritures non lettrées
   - Bouton "Réconcilier" pour déclencher le lettrage automatique

3. **Feedback utilisateur**
   - Messages de succès/erreur
   - Indicateur de chargement
   - Rafraîchissement automatique après lettrage

**Composants utilisés :**
- `AutocompleteSelect` : Sélection du compte comptable
- `UModal` : Modal de lettrage
- `UButton` : Boutons d'action
- `UTable` : Tableau des tiers

**Store Pinia :**
- `useReconciliationStore()` : Gestion de l'état et des appels API
- Cache avec invalidation automatique
- Gestion des filtres et pagination

---

## Exemples d'utilisation

### Exemple 1 : Lettrage automatique simple (1:1)

**Scénario :**
- Facture client créée : 100 000 FCFA
- Paiement enregistré : 100 000 FCFA

**Code backend :**
```php
use Asnec\Comptabilite\App\Interfaces\ILettrageService;

$lettrageService = app(ILettrageService::class);

$resultat = $lettrageService->lettrerAutomatiquement(
    tiersId: 1,
    compteComptableId: 5  // 411000
);

// Résultat
// [
//     'success' => true,
//     'count' => 1,
//     'lettres' => ['LET-2025-0001']
// ]
```

**Résultat :**
- Lettrage créé : `LET-2025-0001`
- Facture : `statut_lettrage = 'lettre'`, `montant_non_lettre = 0`
- Paiement : `statut_lettrage = 'lettre'`, `montant_non_lettre = 0`

### Exemple 2 : Lettrage partiel (1:N)

**Scénario :**
- Facture client : 100 000 FCFA
- Paiement 1 : 60 000 FCFA
- Paiement 2 : 40 000 FCFA

**Résultat :**
- Lettrage créé : `LET-2025-0002`
- Facture : `statut_lettrage = 'lettre'` (après 2ème paiement)
- Paiement 1 : `statut_lettrage = 'lettre'`
- Paiement 2 : `statut_lettrage = 'lettre'`

### Exemple 3 : Lettrage N:1 (Plusieurs factures, un paiement)

**Scénario :**
- Facture A : 50 000 FCFA
- Facture B : 68 000 FCFA
- Paiement unique : 118 000 FCFA

**Résultat :**
- Lettrage créé : `LET-2025-0003`
- Facture A : `statut_lettrage = 'lettre'`
- Facture B : `statut_lettrage = 'lettre'`
- Paiement : `statut_lettrage = 'lettre'`

### Exemple 4 : Via API REST

**Requête :**
```bash
curl -X POST http://localhost:8000/api/v1/comptabilite/lettrage/automatique \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "tiers_id": 1,
    "compte_comptable_id": 5
  }'
```

**Réponse :**
```json
{
  "success": true,
  "count": 1,
  "lettres": ["LET-2025-0001"],
  "message": "1 lettrage(s) automatique(s) créé(s)"
}
```

---

## Cas d'usage

### Cas 1 : Facture client payée intégralement

```
1. Création facture → Écriture débit 411000 (100 000 FCFA)
2. Enregistrement paiement → Écriture crédit 411000 (100 000 FCFA)
3. Lettrage automatique → Lettre LET-2025-0001 créée
4. Statuts mis à jour → Les 2 écritures sont "lettre"
```

### Cas 2 : Facture client payée partiellement

```
1. Création facture → Écriture débit 411000 (100 000 FCFA)
2. Paiement partiel → Écriture crédit 411000 (60 000 FCFA)
3. Lettrage automatique → Lettre LET-2025-0002 créée (60 000 FCFA)
4. Statuts mis à jour :
   - Facture : "partiel" (60 000 lettré, 40 000 non lettré)
   - Paiement : "lettre" (60 000 lettré)
```

### Cas 3 : Plusieurs factures payées par un seul paiement

```
1. Facture A créée → Écriture débit 411000 (50 000 FCFA)
2. Facture B créée → Écriture débit 411000 (68 000 FCFA)
3. Paiement unique → Écriture crédit 411000 (118 000 FCFA)
4. Lettrage automatique → Lettre LET-2025-0003 créée
5. Statuts mis à jour → Les 3 écritures sont "lettre"
```

### Cas 4 : Facture fournisseur payée

```
1. Création facture fournisseur → Écriture crédit 401000 (200 000 FCFA)
2. Enregistrement paiement → Écriture débit 401000 (200 000 FCFA)
3. Lettrage automatique → Lettre LET-2025-0004 créée
4. Statuts mis à jour → Les 2 écritures sont "lettre"
```

---

## Points d'attention

### 1. Filtrage par compte comptable

**Important :** Le lettrage se fait uniquement sur un compte comptable spécifique (411xxx pour clients, 401xxx pour fournisseurs).

**Raison :** Une écriture peut avoir plusieurs lignes (comptes différents). Le lettrage ne concerne que les lignes du compte client/fournisseur.

**Implémentation :**
```php
// Récupération des lignes d'écriture pour le compte spécifique
$lignesCompte = DB::table('lignes_ecritures_comptables')
    ->whereIn('ecriture_comptable_id', $idsEcritures)
    ->where('compte_id', $compteComptableId)
    ->get();
```

### 2. Méthode FIFO

**Principe :** Les écritures sont lettrées dans l'ordre chronologique (plus ancien d'abord).

**Tri :**
```php
->orderBy('date_comptable', 'ASC')
```

**Avantage :** Conforme aux standards OHADA et facilite le suivi des échéances.

### 3. Tolérance d'arrondi

**Problème :** Les calculs avec des décimales peuvent créer des écarts de 0.01.

**Solution :** Utilisation d'une tolérance de 0.01 FCFA.

```php
if (abs($montant1 - $montant2) < 0.01) {
    // Considéré comme égal
}
```

### 4. Transactions atomiques

**Important :** Toute l'opération de lettrage est dans une transaction DB.

**Avantage :** En cas d'erreur, rollback automatique, pas de données incohérentes.

```php
DB::beginTransaction();
try {
    // ... logique de lettrage ...
    DB::commit();
} catch (\Exception $e) {
    DB::rollBack();
    throw $e;
}
```

### 5. Mise à jour des statuts

**Règle :** Après chaque lettrage, les statuts des écritures sont mis à jour.

**Calcul :**
```php
$nouveauStatut = 'lettre';
if ($nouveauMontantNonLettre > 0.01) {
    $nouveauStatut = 'partiel';
}
```

### 6. Numéro de lettre unique

**Format :** `LET-YYYY-NNNN` (ex: LET-2025-0001)

**Génération :** Incrémentation automatique par année.

**Note :** Format conforme mais peut être changé pour format lettre (A, B, C...) si besoin.

### 7. Écritures valides uniquement

**Filtre :** Seules les écritures avec `statut = 'validee'` sont lettrées.

**Raison :** Les écritures en brouillon ne doivent pas être lettrées.

### 8. Cache frontend

**Store Pinia :** Le store `reconciliation` utilise un cache de 5 minutes.

**Invalidation :** Le cache est invalidé après un lettrage réussi ou si les filtres changent.

---

## 📚 Références

### Services liés

- **`FactureEcritureComptableService`** : Génération des écritures de factures
- **`PaiementEcritureComptableService`** : Génération des écritures de paiements

### Documentation associée

- **[DOCUMENTATION_FACTURE.md](./DOCUMENTATION_FACTURE.md)** : Système de facturation
- **[DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md](./DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE.md)** : Génération des écritures comptables
- **[DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE_PAIEMENT.md](./DOCUMENTATION_GENERATION_ECRITURE_COMPTABLE_PAIEMENT.md)** : Génération des écritures de paiement

### Tables de base de données

- `lettrages` : Lettres de lettrage
- `lettrage_ecritures` : Lien lettrage-écriture
- `ecritures_comptables` : Écritures comptables
- `lignes_ecritures_comptables` : Lignes d'écriture (détail par compte)
- `tiers` : Clients et fournisseurs
- `plan_comptable` : Plan comptable

---

## 🚀 Améliorations futures (Roadmap)

### Phase 1 : Fonctionnalités critiques ✅

- ✅ Lettrage automatique (1:1, 1:N, N:1)
- ✅ Interface de réconciliation
- ✅ Gestion du lettrage partiel
- ✅ Transactions atomiques

### Phase 2 : Améliorations UX

- ⏳ Auto-détection du compte comptable (selon type de tiers)
- ⏳ Lettrage manuel (sélection d'écritures)
- ⏳ Gestion des écarts (tolérance configurable)

### Phase 3 : Fonctionnalités avancées

- ⏳ Format numéro de lettre (A, B, C... au lieu de LET-YYYY-NNNN)
- ⏳ Validation/dévalidation des lettrages
- ⏳ Délettrage (annulation d'un lettrage)
- ⏳ Export des lettres de lettrage
- ⏳ Rapports de réconciliation

---

**Dernière mise à jour :** Décembre 2025  
**Version :** 1.0 - Lettrage automatique complet avec support N:1
