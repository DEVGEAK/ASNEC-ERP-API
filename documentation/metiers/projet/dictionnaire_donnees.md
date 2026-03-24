# Module Projets — Dictionnaire de données
### Version 1.1 — À valider

---

## Sommaire

1. [projets](#1-projets)
2. [projet_membres](#2-projet_membres)
3. [projet_phases](#3-projet_phases)
4. [projet_jalons](#4-projet_jalons)
5. [projet_taches](#5-projet_taches)
6. [projet_tache_assignations](#6-projet_tache_assignations)
7. [projet_tache_dependances](#7-projet_tache_dependances)
8. [projet_tache_commentaires](#8-projet_tache_commentaires)
9. [projet_tache_fichiers](#9-projet_tache_fichiers)
10. [projet_etiquettes](#10-projet_etiquettes)
11. [projet_feuilles_de_route](#11-projet_feuilles_de_route)
12. [projet_fdr_phases](#12-projet_fdr_phases)
13. [projet_fdr_elements](#13-projet_fdr_elements)
14. [projet_fdr_dependances](#14-projet_fdr_dependances)

---

## 1. projets

Entité racine du module. Représente un projet de bout en bout.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `entreprise_id` | BIGINT UNSIGNED | NON | — | FK → entreprises.id |
| `tiers_id` | BIGINT UNSIGNED | OUI | NULL | FK → tiers.id (client rattaché au projet) |
| `facture_id` | BIGINT UNSIGNED | OUI | NULL | FK → factures.id (devis/facture lié) |
| `created_by` | BIGINT UNSIGNED | NON | — | FK → users.id (créateur) |
| `chef_projet_id` | BIGINT UNSIGNED | OUI | NULL | FK → users.id (chef de projet désigné) |
| `code` | VARCHAR(50) | NON | — | Code unique du projet (ex: PROJ-2026-001) |
| `nom` | VARCHAR(255) | NON | — | Nom du projet |
| `description` | TEXT | OUI | NULL | Description longue |
| `statut` | ENUM | NON | `brouillon` | `brouillon` / `actif` / `en_pause` / `termine` / `annule` |
| `priorite` | ENUM | NON | `normale` | `basse` / `normale` / `haute` / `urgente` |
| `visibilite` | ENUM | NON | `equipe` | `prive` / `equipe` / `public` |
| `date_debut_prevue` | DATE | OUI | NULL | Date de démarrage planifiée |
| `date_fin_prevue` | DATE | OUI | NULL | Date de livraison planifiée |
| `date_debut_reelle` | DATE | OUI | NULL | Date de démarrage effective |
| `date_fin_reelle` | DATE | OUI | NULL | Date de clôture effective |
| `budget_estime` | DECIMAL(15,2) | OUI | NULL | Budget prévisionnel (devise entreprise) |
| `budget_consomme` | DECIMAL(15,2) | NON | 0.00 | Budget consommé (calculé depuis temps de travail) |
| `avancement` | TINYINT UNSIGNED | NON | 0 | Pourcentage d'avancement global (0–100) |
| `couleur` | VARCHAR(7) | OUI | NULL | Couleur hex d'affichage (ex: #3B82F6) |
| `archived_at` | TIMESTAMP | OUI | NULL | Date d'archivage (NULL = non archivé) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `entreprise_id`, `tiers_id`, `statut`, `code` (unique par entreprise)

---

## 2. projet_membres

Membres rattachés à un projet avec leur rôle.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `role` | ENUM | NON | `membre` | `chef_projet` / `membre` / `observateur` / `client` |
| `date_ajout` | DATE | OUI | NULL | Date d'entrée dans le projet |
| `date_retrait` | DATE | OUI | NULL | Date de sortie (NULL = encore actif) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(projet_id, user_id)` unique (un utilisateur a un seul rôle actif par projet)

**Index :** `projet_id`, `user_id`

---

## 3. projet_phases

Découpage séquentiel d'un projet en phases opérationnelles. Les tâches sont rattachées à ces phases.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `responsable_id` | BIGINT UNSIGNED | OUI | NULL | FK → users.id |
| `nom` | VARCHAR(255) | NON | — | Nom de la phase (ex: Analyse, Développement) |
| `description` | TEXT | OUI | NULL | Description de la phase |
| `ordre` | SMALLINT UNSIGNED | NON | 1 | Position dans le projet |
| `statut` | ENUM | NON | `a_venir` | `a_venir` / `en_cours` / `terminee` / `bloquee` |
| `date_debut_prevue` | DATE | OUI | NULL | — |
| `date_fin_prevue` | DATE | OUI | NULL | — |
| `date_debut_reelle` | DATE | OUI | NULL | — |
| `date_fin_reelle` | DATE | OUI | NULL | — |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `ordre`

---

## 4. projet_jalons

Points de contrôle clés dans un projet (sans durée).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `phase_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_phases.id (jalon rattaché à une phase) |
| `nom` | VARCHAR(255) | NON | — | Nom du jalon (ex: Validation client) |
| `description` | TEXT | OUI | NULL | — |
| `date_cible` | DATE | NON | — | Date à laquelle le jalon doit être atteint |
| `date_atteinte` | DATE | OUI | NULL | Date effective d'atteinte (NULL = non atteint) |
| `statut` | ENUM | NON | `en_attente` | `en_attente` / `atteint` / `manque` |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `phase_id`

---

## 5. projet_taches

Unité de travail élémentaire d'un projet.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `phase_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_phases.id |
| `parent_tache_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_taches.id (sous-tâche) |
| `created_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `titre` | VARCHAR(255) | NON | — | Titre de la tâche |
| `description` | TEXT | OUI | NULL | Description détaillée |
| `statut` | ENUM | NON | `a_faire` | `a_faire` / `en_cours` / `en_revue` / `terminee` / `bloquee` |
| `priorite` | ENUM | NON | `normale` | `basse` / `normale` / `haute` / `urgente` |
| `date_debut` | DATE | OUI | NULL | Date de démarrage prévue |
| `date_echeance` | DATE | OUI | NULL | Date limite |
| `duree_estimee` | SMALLINT UNSIGNED | OUI | NULL | Durée estimée en **minutes** |
| `duree_reelle` | SMALLINT UNSIGNED | OUI | NULL | Durée réelle (calculée depuis temps_travail) |
| `ordre` | SMALLINT UNSIGNED | NON | 0 | Position dans la liste (drag & drop) |
| `completed_at` | TIMESTAMP | OUI | NULL | Date de passage en statut `terminee` |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `phase_id`, `parent_tache_id`, `statut`, `date_echeance`

> La profondeur des sous-tâches est limitée à 1 niveau (`parent_tache_id` ne peut pointer que sur une tâche sans parent).

---

## 6. projet_tache_assignations

Association entre tâches et membres assignés.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → projet_taches.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `assigned_by` | BIGINT UNSIGNED | NON | — | FK → users.id (qui a assigné) |
| `assigned_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | Date d'assignation |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(tache_id, user_id)` unique

**Index :** `tache_id`, `user_id`

---

## 7. projet_tache_dependances

Dépendances entre tâches (réseau de planification opérationnel).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → projet_taches.id (tâche successeur) |
| `tache_predecesseur_id` | BIGINT UNSIGNED | NON | — | FK → projet_taches.id (tâche prédécesseur) |
| `type` | ENUM | NON | `finish_to_start` | `finish_to_start` / `start_to_start` / `finish_to_finish` / `start_to_finish` |
| `decalage_jours` | SMALLINT | NON | 0 | Décalage en jours (positif = délai, négatif = chevauchement) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(tache_id, tache_predecesseur_id)` unique

**Règle métier :** Pas de dépendance circulaire (à contrôler en service).

---

## 8. projet_tache_commentaires

Fil de discussion attaché à une tâche.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → projet_taches.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id (auteur) |
| `parent_commentaire_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_tache_commentaires.id (réponse) |
| `contenu` | TEXT | NON | — | Corps du commentaire (markdown autorisé) |
| `edited_at` | TIMESTAMP | OUI | NULL | Date de dernière modification |
| `deleted_at` | TIMESTAMP | OUI | NULL | Soft delete |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `tache_id`, `user_id`

---

## 9. projet_tache_fichiers

Fichiers attachés à une tâche.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → projet_taches.id |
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

Étiquettes colorées définies au niveau d'un projet.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `nom` | VARCHAR(100) | NON | — | Libellé de l'étiquette (ex: bug, design) |
| `couleur` | VARCHAR(7) | NON | `#6B7280` | Couleur hexadécimale d'affichage |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(projet_id, nom)` unique

---

## 11. projet_feuilles_de_route

Vue de planification visuelle d'un projet. Un projet peut avoir plusieurs feuilles de route (ex: vue client, vue technique, par version…).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `created_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `nom` | VARCHAR(255) | NON | — | Nom de la feuille de route (ex: Planning v1.0) |
| `description` | TEXT | OUI | NULL | Objectif ou périmètre de cette feuille de route |
| `statut` | ENUM | NON | `brouillon` | `brouillon` / `active` / `archivee` |
| `date_debut` | DATE | OUI | NULL | Borne de début de la timeline |
| `date_fin` | DATE | OUI | NULL | Borne de fin de la timeline |
| `est_publique` | BOOLEAN | NON | FALSE | Visible par les membres avec rôle `client` |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`

---

## 12. projet_fdr_phases

Phases propres à une feuille de route. Servent à regrouper visuellement les éléments sur la timeline.

> Distinctes des `projet_phases` (phases opérationnelles). Une phase FDR peut cependant faire référence à une phase opérationnelle via `phase_id`.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `feuille_de_route_id` | BIGINT UNSIGNED | NON | — | FK → projet_feuilles_de_route.id |
| `phase_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_phases.id (lien optionnel vers phase opérationnelle) |
| `nom` | VARCHAR(255) | NON | — | Nom de la phase sur la feuille de route |
| `couleur` | VARCHAR(7) | OUI | NULL | Couleur d'affichage de la bande |
| `ordre` | SMALLINT UNSIGNED | NON | 1 | Position dans la feuille de route |
| `date_debut` | DATE | NON | — | Début de la bande temporelle |
| `date_fin` | DATE | NON | — | Fin de la bande temporelle |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `feuille_de_route_id`, `ordre`

---

## 13. projet_fdr_elements

Éléments affichés sur la feuille de route dans une phase. Un élément peut être lié à une tâche ou un jalon existant (sans dupliquer leurs données), ou être un item autonome propre à la feuille de route.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `fdr_phase_id` | BIGINT UNSIGNED | NON | — | FK → projet_fdr_phases.id |
| `type` | ENUM | NON | `element` | `tache` / `jalon` / `element` |
| `tache_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_taches.id (si type = `tache`) |
| `jalon_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_jalons.id (si type = `jalon`) |
| `titre` | VARCHAR(255) | OUI | NULL | Titre affiché (obligatoire si type = `element`, sinon hérité de la tâche/jalon) |
| `description` | TEXT | OUI | NULL | Description (si type = `element`) |
| `statut` | ENUM | OUI | NULL | `a_venir` / `en_cours` / `termine` / `bloque` (si type = `element`, sinon hérité) |
| `date_debut` | DATE | OUI | NULL | Date de début sur la timeline (si type = `element`) |
| `date_fin` | DATE | OUI | NULL | Date de fin sur la timeline (si type = `element`) |
| `couleur` | VARCHAR(7) | OUI | NULL | Couleur de la barre sur la timeline |
| `ordre` | SMALLINT UNSIGNED | NON | 0 | Position dans la phase |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `fdr_phase_id`, `tache_id`, `jalon_id`

**Règles métier :**
- Si `type = tache` → `tache_id` obligatoire, `titre`/`statut`/`date_debut`/`date_fin` hérités de la tâche liée
- Si `type = jalon` → `jalon_id` obligatoire, `titre`/`statut`/`date_debut` hérités du jalon lié
- Si `type = element` → `titre`, `date_debut`, `date_fin` obligatoires, `tache_id` et `jalon_id` NULL

---

## 14. projet_fdr_dependances

Dépendances entre éléments d'une feuille de route (flèches sur la timeline).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `element_id` | BIGINT UNSIGNED | NON | — | FK → projet_fdr_elements.id (élément successeur) |
| `element_predecesseur_id` | BIGINT UNSIGNED | NON | — | FK → projet_fdr_elements.id (élément prédécesseur) |
| `type` | ENUM | NON | `finish_to_start` | `finish_to_start` / `start_to_start` / `finish_to_finish` / `start_to_finish` |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(element_id, element_predecesseur_id)` unique

**Règle métier :** Pas de dépendance circulaire (à contrôler en service). Les deux éléments doivent appartenir à la même feuille de route.

---

## Récapitulatif des tables

| # | Table | Groupe | Dépendances principales |
|---|-------|--------|------------------------|
| 1 | `projets` | Noyau | entreprises, tiers, users |
| 2 | `projet_membres` | Noyau | projets, users |
| 3 | `projet_phases` | Tâches | projets, users |
| 4 | `projet_jalons` | Tâches | projets, projet_phases |
| 5 | `projet_taches` | Tâches | projets, projet_phases, users |
| 6 | `projet_tache_assignations` | Tâches | projet_taches, users |
| 7 | `projet_tache_dependances` | Tâches | projet_taches |
| 8 | `projet_tache_commentaires` | Tâches | projet_taches, users |
| 9 | `projet_tache_fichiers` | Tâches | projet_taches, users |
| 10 | `projet_etiquettes` | Tâches | projets |
| 11 | `projet_feuilles_de_route` | Feuille de route | projets, users |
| 12 | `projet_fdr_phases` | Feuille de route | projet_feuilles_de_route, projet_phases |
| 13 | `projet_fdr_elements` | Feuille de route | projet_fdr_phases, projet_taches, projet_jalons |
| 14 | `projet_fdr_dependances` | Feuille de route | projet_fdr_elements |

---

> **À valider :** certains champs peuvent être ajoutés, retirés ou renommés selon les besoins métier. Les types ENUM sont modifiables avant la génération des migrations.
