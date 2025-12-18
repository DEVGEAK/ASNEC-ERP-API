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

#### `bulletins`
- `id` (PK)
- `numero_bulletin` (unique, format: BULL-YYYY-NNN)
- `eleve_id` (FK vers `eleves`)
- `periode_id` (FK vers `periodes`)
- `classe_id` (FK vers `classes`)
- `annee_scolaire_id` (FK vers `annees_scolaires`)
- Snapshot élève: `eleve_nom`, `eleve_prenom`, `eleve_code`, `eleve_date_naissance`, `eleve_lieu_naissance`
- Résultats: `moyenne_generale`, `total_points`, `total_coefficients`, `rang`, `effectif_classe`
- Administratif: `appreciation`, `date_emission`, `date_validation`, `valide_par`, `status` (enum: 'brouillon', 'valide', 'distribue')
- `hash_verification` (pour QR code)
- Soft deletes

#### `bulletin_notes`
- `id` (PK)
- `bulletin_id` (FK vers `bulletins`)
- `matiere_id` (FK vers `matieres`)
- `matiere_libelle` (snapshot)
- `coefficient` (snapshot)
- `moyenne_matiere`, `moyenne_classe`, `points`
- `nombre_devoirs`, `nombre_compositions`
- `moyenne_devoirs`, `moyenne_composition` (optionnels)

#### `evaluations`
- `id` (PK)
- `libelle`
- `type` (enum: 'devoir', 'composition')
- `matiere_id` (FK vers `matieres`)
- `classe_id` (FK vers `classes`)
- `periode_id` (FK vers `periodes`)
- `annee_scolaire_id` (FK vers `annees_scolaires`)
- `date_evaluation`
- `note_sur` (barème)
- `actif` (boolean)

#### `notes`
- `id` (PK)
- `evaluation_id` (FK vers `evaluations`)
- `eleve_id` (FK vers `eleves`)
- `note` (nullable)
- `absence` (boolean)
- `justifiee` (boolean)

## Relations

- Une année scolaire appartient à un département
- Un niveau appartient à un cycle
- Une classe appartient à un département et un niveau
- Une période appartient à une année scolaire
- Un agent peut être associé à une classe et une matière via `agent_department`
- Les matières sont associées aux niveaux via `niveaux_matieres` avec un coefficient
- Un bulletin appartient à un élève, une période, une classe et une année scolaire
- Les notes d'un bulletin sont figées dans `bulletin_notes` (snapshot)
- Une évaluation appartient à une matière, une classe, une période
- Une note appartient à une évaluation et un élève

## 📚 Documentation

Pour une documentation détaillée sur le système de calcul des moyennes et la génération des bulletins, consultez :

**[📖 Documentation complète](./docs/README.md)**

Contenu:
- [Calcul des moyennes](./docs/CALCUL_MOYENNES.md) - Formules, logique technique, gestion des absences
- Architecture du système de bulletins
- Exemples de calcul détaillés
- Workflow complet de génération

## 🎯 Fonctionnalités principales

### Gestion scolaire
- ✅ Années scolaires, cycles, niveaux
- ✅ Classes et matières
- ✅ Périodes (trimestres/semestres)
- ✅ Coefficients par niveau

### Évaluations et notes
- ✅ Création d'évaluations (devoirs, compositions)
- ✅ Saisie des notes avec barème configurable
- ✅ Gestion des absences (justifiées/non justifiées)
- ✅ Normalisation automatique des notes sur /20

### Bulletins scolaires
- ✅ Preview en temps réel (calcul sans sauvegarde)
- ✅ Génération de bulletins officiels
- ✅ Snapshot des données (élève, notes, moyennes)
- ✅ Numérotation automatique (BULL-YYYY-NNN)
- ✅ QR code de vérification
- ✅ Workflow de validation (brouillon → validé → distribué)
- ✅ Calcul automatique des rangs
- ✅ Moyennes de classe par matière

### Formule de calcul
```
Moyenne_Matière = (Somme_Notes_Devoirs + Note_Composition) / (Nombre_Devoirs + 1)
Moyenne_Générale = Somme_Points / Somme_Coefficients
Points_Matière = Moyenne_Matière × Coefficient
```

