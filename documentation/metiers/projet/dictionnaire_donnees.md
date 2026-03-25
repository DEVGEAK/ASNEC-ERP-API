# Module Projets — Dictionnaire de données
### Version 2.0 — À valider

---

## Sommaire

1. [projets](#1-projets)
2. [projets_membres](#2-projets_membres)
3. [phases](#3-phases)
4. [jalons](#4-jalons)
5. [taches](#5-taches)
6. [taches_assignation](#6-taches_assignation)
7. [tache_dependances](#7-tache_dependances)
8. [tache_commentaires](#8-tache_commentaires)
9. [tache_fichier](#9-tache_fichier)
10. [projet_etiquettes](#10-projet_etiquettes)
11. [tache_etiquettes](#11-tache_etiquettes)

---

## Architecture générale

```
projets (type=projet)
  └── projets (type=feuille_route, parent_id → projets.id)
        └── phases (projet_id → projets.id)
              ├── jalons
              └── taches
                    ├── taches_assignation
                    ├── tache_dependances
                    ├── tache_commentaires
                    ├── tache_fichier
                    └── tache_etiquettes → projet_etiquettes
```

> La table `projets` est auto-référente. Une feuille de route est un projet de type `feuille_route` rattaché à un projet parent via `parent_id`. Les phases, jalons et tâches fonctionnent de manière identique qu'ils appartiennent à un projet ou à une feuille de route.

---

## 1. projets

Entité centrale du module. Gère à la fois les **projets** et les **feuilles de route** via le champ `type` et `parent_id`.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `entreprise_id` | BIGINT UNSIGNED | NON | — | FK → entreprises.id |
| `parent_id` | BIGINT UNSIGNED | OUI | NULL | FK → projets.id (NULL si type=`projet`, pointe vers le projet parent si type=`feuille_route`) |
| `tiers_id` | BIGINT UNSIGNED | OUI | NULL | FK → tiers.id (client rattaché — applicable pour type=`projet`) |
| `facture_id` | BIGINT UNSIGNED | OUI | NULL | FK → factures.id (devis/contrat lié — applicable pour type=`projet`) |
| `created_by` | BIGINT UNSIGNED | NON | — | FK → users.id (créateur) |
| `chef_projet_id` | BIGINT UNSIGNED | OUI | NULL | FK → users.id (chef de projet — applicable pour type=`projet`) |
| `type` | ENUM | NON | `projet` | `projet` / `feuille_route` |
| `code` | VARCHAR(50) | NON | — | Code unique (ex: PROJ-2026-001 / FDR-2026-001) |
| `nom` | VARCHAR(255) | NON | — | Nom du projet ou de la feuille de route |
| `description` | TEXT | OUI | NULL | Description longue |
| `statut` | ENUM | NON | `brouillon` | `brouillon` / `actif` / `en_pause` / `termine` / `annule` |
| `priorite` | ENUM | OUI | `normale` | `basse` / `normale` / `haute` / `urgente` (pour type=`projet`) |
| `visibilite` | ENUM | NON | `equipe` | `prive` / `equipe` / `public` |
| `date_debut_prevue` | DATE | OUI | NULL | Borne de début planifiée |
| `date_fin_prevue` | DATE | OUI | NULL | Borne de fin planifiée |
| `date_debut_reelle` | DATE | OUI | NULL | Date de démarrage effective |
| `date_fin_reelle` | DATE | OUI | NULL | Date de clôture effective |
| `budget_estime` | DECIMAL(15,2) | OUI | NULL | Budget prévisionnel (pour type=`projet`) |
| `budget_consomme` | DECIMAL(15,2) | NON | 0.00 | Budget consommé (calculé) |
| `avancement` | TINYINT UNSIGNED | NON | 0 | Pourcentage d'avancement (0–100) |
| `couleur` | VARCHAR(7) | OUI | NULL | Couleur hex d'affichage (ex: #3B82F6) |
| `est_publique` | BOOLEAN | NON | FALSE | Visible par les membres avec rôle `client` (pour type=`feuille_route`) |
| `archived_at` | TIMESTAMP | OUI | NULL | Date d'archivage (NULL = non archivé) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `entreprise_id`, `parent_id`, `type`, `statut`, `code` (unique par entreprise)

**Règles métier :**
- `type = projet` → `parent_id` doit être NULL
- `type = feuille_route` → `parent_id` obligatoire, doit pointer sur un `projets.id` de type `projet`
- Un projet peut avoir plusieurs feuilles de route (plusieurs enregistrements avec `parent_id = projet.id`)

---

## 2. projets_membres

Membres rattachés à un projet (type=`projet` uniquement — les feuilles de route héritent des membres du projet parent).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id (type=`projet` uniquement) |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `role` | ENUM | NON | `membre` | `chef_projet` / `membre` / `observateur` / `client` |
| `date_ajout` | DATE | OUI | NULL | Date d'entrée dans le projet |
| `date_retrait` | DATE | OUI | NULL | Date de sortie (NULL = encore actif) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(projet_id, user_id)` unique

**Index :** `projet_id`, `user_id`

---

## 3. phases

Découpage séquentiel d'un projet ou d'une feuille de route en phases. Les tâches et jalons y sont rattachés.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id (peut être de type `projet` ou `feuille_route`) |
| `responsable_id` | BIGINT UNSIGNED | OUI | NULL | FK → users.id |
| `nom` | VARCHAR(255) | NON | — | Nom de la phase (ex: Analyse, Développement) |
| `description` | TEXT | OUI | NULL | Description de la phase |
| `ordre` | SMALLINT UNSIGNED | NON | 1 | Position dans le projet / la feuille de route |
| `statut` | ENUM | NON | `a_venir` | `a_venir` / `en_cours` / `terminee` / `bloquee` |
| `couleur` | VARCHAR(7) | OUI | NULL | Couleur d'affichage (utile pour la timeline feuille de route) |
| `date_debut_prevue` | DATE | OUI | NULL | — |
| `date_fin_prevue` | DATE | OUI | NULL | — |
| `date_debut_reelle` | DATE | OUI | NULL | — |
| `date_fin_reelle` | DATE | OUI | NULL | — |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `ordre`

---

## 4. jalons

Points de contrôle clés dans une phase (sans durée).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `phase_id` | BIGINT UNSIGNED | OUI | NULL | FK → phases.id |
| `nom` | VARCHAR(255) | NON | — | Nom du jalon (ex: Validation client) |
| `description` | TEXT | OUI | NULL | — |
| `date_cible` | DATE | NON | — | Date à laquelle le jalon doit être atteint |
| `date_atteinte` | DATE | OUI | NULL | Date effective d'atteinte (NULL = non atteint) |
| `statut` | ENUM | NON | `en_attente` | `en_attente` / `atteint` / `manque` |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `phase_id`

---

## 5. taches

Unité de travail élémentaire, rattachée à un projet (via une phase ou directement).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `phase_id` | BIGINT UNSIGNED | OUI | NULL | FK → phases.id |
| `parent_tache_id` | BIGINT UNSIGNED | OUI | NULL | FK → taches.id (sous-tâche, profondeur max 1 niveau) |
| `created_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `titre` | VARCHAR(255) | NON | — | Titre de la tâche |
| `description` | TEXT | OUI | NULL | Description détaillée |
| `statut` | ENUM | NON | `a_faire` | `a_faire` / `en_cours` / `en_revue` / `terminee` / `bloquee` |
| `priorite` | ENUM | NON | `normale` | `basse` / `normale` / `haute` / `urgente` |
| `date_debut` | DATE | OUI | NULL | Date de démarrage prévue |
| `date_echeance` | DATE | OUI | NULL | Date limite |
| `duree_estimee` | SMALLINT UNSIGNED | OUI | NULL | Durée estimée en minutes |
| `duree_reelle` | SMALLINT UNSIGNED | OUI | NULL | Durée réelle (calculée depuis les saisies de temps) |
| `ordre` | SMALLINT UNSIGNED | NON | 0 | Position dans la liste (drag & drop) |
| `completed_at` | TIMESTAMP | OUI | NULL | Date de passage en statut `terminee` |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `phase_id`, `parent_tache_id`, `statut`, `date_echeance`

> `parent_tache_id` ne peut pointer que sur une tâche sans parent (profondeur limitée à 1 niveau).

---

## 6. taches_assignation

Association entre tâches et membres assignés.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → taches.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `assigned_by` | BIGINT UNSIGNED | NON | — | FK → users.id (qui a assigné) |
| `assigned_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | Date d'assignation |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(tache_id, user_id)` unique

**Index :** `tache_id`, `user_id`

---

## 7. tache_dependances

Dépendances entre tâches (réseau de planification).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → taches.id (tâche successeur) |
| `tache_predecesseur_id` | BIGINT UNSIGNED | NON | — | FK → taches.id (tâche prédécesseur) |
| `type` | ENUM | NON | `finish_to_start` | `finish_to_start` / `start_to_start` / `finish_to_finish` / `start_to_finish` |
| `decalage_jours` | SMALLINT | NON | 0 | Décalage en jours (positif = délai, négatif = chevauchement) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(tache_id, tache_predecesseur_id)` unique

**Règle métier :** Pas de dépendance circulaire (à contrôler en service).

---

## 8. tache_commentaires

Fil de discussion attaché à une tâche.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → taches.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id (auteur) |
| `parent_commentaire_id` | BIGINT UNSIGNED | OUI | NULL | FK → tache_commentaires.id (réponse) |
| `contenu` | TEXT | NON | — | Corps du commentaire (markdown autorisé) |
| `edited_at` | TIMESTAMP | OUI | NULL | Date de dernière modification |
| `deleted_at` | TIMESTAMP | OUI | NULL | Soft delete |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `tache_id`, `user_id`

---

## 9. tache_fichier

Fichiers attachés à une tâche.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → taches.id |
| `uploaded_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `nom_original` | VARCHAR(255) | NON | — | Nom du fichier tel qu'uploadé |
| `nom_stockage` | VARCHAR(255) | NON | — | Nom sur le disque (UUID + extension) |
| `chemin` | VARCHAR(500) | NON | — | Chemin relatif dans le storage |
| `mime_type` | VARCHAR(100) | NON | — | Type MIME (ex: application/pdf) |
| `taille` | INT UNSIGNED | NON | — | Taille en octets |
| `deleted_at` | TIMESTAMP | OUI | NULL | Soft delete |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `tache_id`

---

## 10. projet_etiquettes

Étiquettes colorées définies au niveau d'un projet, réutilisables sur ses tâches.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id (type=`projet` uniquement) |
| `nom` | VARCHAR(100) | NON | — | Libellé de l'étiquette (ex: bug, design) |
| `couleur` | VARCHAR(7) | NON | `#6B7280` | Couleur hexadécimale d'affichage |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(projet_id, nom)` unique

---

## 11. tache_etiquettes

Table pivot entre tâches et étiquettes.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → taches.id |
| `etiquette_id` | BIGINT UNSIGNED | NON | — | FK → projet_etiquettes.id |

**Clé primaire composite :** `(tache_id, etiquette_id)`

**Règle métier :** L'étiquette doit appartenir au même projet que la tâche.

---

## Récapitulatif des tables

| # | Table | Groupe | Dépendances principales |
|---|-------|--------|------------------------|
| 1 | `projets` | Noyau | entreprises, tiers, users, projets (self) |
| 2 | `projets_membres` | Noyau | projets, users |
| 3 | `phases` | Planification | projets, users |
| 4 | `jalons` | Planification | projets, phases |
| 5 | `taches` | Tâches | projets, phases, users, taches (self) |
| 6 | `taches_assignation` | Tâches | taches, users |
| 7 | `tache_dependances` | Tâches | taches |
| 8 | `tache_commentaires` | Tâches | taches, users, tache_commentaires (self) |
| 9 | `tache_fichier` | Tâches | taches, users |
| 10 | `projet_etiquettes` | Étiquettes | projets |
| 11 | `tache_etiquettes` | Étiquettes | taches, projet_etiquettes |

---

> **À valider :** certains champs peuvent être ajoutés, retirés ou renommés selon les besoins métier. Les types ENUM sont modifiables avant la génération des migrations.
