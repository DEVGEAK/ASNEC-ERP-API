# Module Établissement

## Description
Ce module gère toutes les fonctionnalités liées à la gestion des établissements scolaires, incluant les années scolaires, cycles, niveaux, classes, matières, périodes et la gestion des agents enseignants.

## Structure des Tables

### Tables Principales

#### `annees_scolaires`
- `id` (PK)
- `department_id` (FK vers `departments`)
- `libelle`
- `description`
- `date_debut`
- `date_fin`
- `status` (boolean)

#### `cycles`
- `id` (PK)
- `libelle`
- `description`
- `status` (boolean)

#### `niveaux`
- `id` (PK)
- `cycle_id` (FK vers `cycles`)
- `libelle`
- `description`
- `status` (boolean)

#### `classes`
- `id` (PK)
- `department_id` (FK vers `departments`)
- `niveau_id` (FK vers `niveaux`)
- `libelle`
- `description`
- `status` (boolean)

#### `matieres`
- `id` (PK)
- `libelle`
- `description`
- `status` (boolean)

#### `niveaux_matieres` (Table de liaison)
- `id` (PK)
- `niveau_id` (FK vers `niveaux`)
- `matiere_id` (FK vers `matieres`)
- `coefficient` (decimal 5,2)

#### `periodes`
- `id` (PK)
- `annee_scolaire_id` (FK vers `annees_scolaires`)
- `libelle`
- `description`
- `status` (boolean)

### Modifications des Tables Existantes

#### `agents`
- Ajout du champ `type` (enum: 'Enseignant', 'Personnel_Administratif', 'Autre') - par défaut 'Autre'

#### `agent_department`
- Ajout du champ `classe_id` (FK vers `classes`, nullable)
- Ajout du champ `matiere_id` (FK vers `matieres`, nullable)

## Migrations

Toutes les migrations sont situées dans `src/database/migrations/` :

1. `2025_12_17_100000_create_annees_scolaires_table.php`
2. `2025_12_17_100001_create_cycles_table.php`
3. `2025_12_17_100002_create_niveaux_table.php`
4. `2025_12_17_100003_create_classes_table.php`
5. `2025_12_17_100004_create_matieres_table.php`
6. `2025_12_17_100005_create_niveaux_matieres_table.php`
7. `2025_12_17_100006_add_type_to_agents_table.php`
8. `2025_12_17_100007_add_classe_and_matiere_to_agent_department_table.php`
9. `2025_12_17_100008_create_periodes_table.php`

## Installation

Le module est automatiquement chargé via le `EtablissementServiceProvider` qui est enregistré dans `bootstrap/providers.php`.

Pour exécuter les migrations :
```bash
php artisan migrate
```

## Relations

- Une année scolaire appartient à un département
- Un niveau appartient à un cycle
- Une classe appartient à un département et un niveau
- Une période appartient à une année scolaire
- Un agent peut être associé à une classe et une matière via `agent_department`
- Les matières sont associées aux niveaux via `niveaux_matieres` avec un coefficient

