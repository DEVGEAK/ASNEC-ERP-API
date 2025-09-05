# Module Budget - Plan Comptable

Ce module gère le plan comptable de l'application ASNEC.

## Structure

```
modules/budget/
├── src/
│   ├── App/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   └── PlanComptableController.php
│   │   │   └── Request/
│   │   │       ├── StorePlanComptableRequest.php
│   │   │       └── UpdatePlanComptableRequest.php
│   │   ├── Interfaces/
│   │   │   └── PlanComptableInterface.php
│   │   ├── Models/
│   │   │   └── PlanComptable.php
│   │   └── Services/
│   │       └── PlanComptableService.php
│   ├── database/
│   │   ├── factories/
│   │   │   └── PlanComptableFactory.php
│   │   ├── migrations/
│   │   │   └── 2025_09_04_213923_create_plan_comptable_table.php
│   │   └── seeders/
│   │       └── PlanComptableSeeder.php
│   ├── routes/
│   │   └── api.php
│   └── BudgetServiceProvider.php
```

## Fonctionnalités

### Modèle PlanComptable
- Gestion hiérarchique avec relations parent/enfant
- Génération automatique du code plan comptable
- Soft deletes avec traçabilité (created_by, updated_by, deleted_by)
- Scopes pour filtrer par niveau, code, etc.

### Service PlanComptableService
- CRUD complet
- Filtrage avancé avec recherche textuelle
- Gestion des erreurs avec logging
- Méthodes spécifiques par niveau, code, etc.

### Contrôleur PlanComptableController
- API REST complète
- Validation des données avec Form Requests
- Réponses JSON standardisées
- Gestion des exceptions

## Routes API

### Routes CRUD
- `GET /api/v1/budget/plan-comptable` - Liste des plans comptables
- `GET /api/v1/budget/plan-comptable/{id}` - Détails d'un plan comptable
- `POST /api/v1/budget/plan-comptable` - Créer un plan comptable
- `PUT /api/v1/budget/plan-comptable/{id}` - Modifier un plan comptable
- `DELETE /api/v1/budget/plan-comptable/{id}` - Supprimer un plan comptable

### Routes spécifiques
- `GET /api/v1/budget/plan-comptable/niveau/{niveau}` - Par niveau
- `GET /api/v1/budget/plan-comptable/code/{code}` - Par code
- `GET /api/v1/budget/plan-comptable/code-plan-comptable/{codePlanComptable}` - Par code plan comptable
- `GET /api/v1/budget/plan-comptable/code-plan-comptable-sys/{codePlanComptableSys}` - Par code système
- `GET /api/v1/budget/plan-comptable/parents/list` - Comptes parents
- `GET /api/v1/budget/plan-comptable/children/list` - Comptes enfants

## Filtres disponibles

- `niveau` : Filtrer par niveau
- `code` : Filtrer par code
- `code_plan_comptable` : Filtrer par code plan comptable
- `code_plan_comptable_sys` : Filtrer par code système
- `parent_id` : Filtrer par parent (null pour les parents)
- `search` : Recherche textuelle dans libellé et codes

## Exemple d'utilisation

```php
// Créer un plan comptable
$planComptable = PlanComptable::create([
    'code_plan_comptable' => '101000', // Optionnel, saisi manuellement
    'libelle' => 'Capital social',
    'code' => '101',
    'niveau' => 1,
    'parent_id' => $parentId,
    // code_plan_comptable_sys sera généré automatiquement
]);

// Filtrer par niveau
$comptesNiveau1 = PlanComptable::byNiveau(1)->get();

// Obtenir les enfants d'un compte
$enfants = $planComptable->children;

// Obtenir le parent d'un compte
$parent = $planComptable->parent;
```

## Migration et Seeder

Le module inclut :
- Migration pour créer la table `plan_comptable`
- Factory pour les tests
- Seeder avec des données d'exemple du plan comptable français

## Installation

1. Le module est automatiquement chargé via le ServiceProvider
2. Les migrations sont automatiquement chargées
3. Les routes sont automatiquement enregistrées
4. Les dépendances sont automatiquement liées
