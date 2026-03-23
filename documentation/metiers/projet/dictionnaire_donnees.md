# Module Projets — Dictionnaire de données
### Version 1.0 — À valider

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
11. [projet_tache_etiquettes](#11-projet_tache_etiquettes)
12. [projet_canaux](#12-projet_canaux)
13. [projet_messages](#13-projet_messages)
14. [projet_message_reactions](#14-projet_message_reactions)
15. [projet_temps_travail](#15-projet_temps_travail)
16. [projet_documents](#16-projet_documents)
17. [projet_document_versions](#17-projet_document_versions)
18. [projet_notifications](#18-projet_notifications)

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

Découpage séquentiel d'un projet en phases.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `responsable_id` | BIGINT UNSIGNED | OUI | NULL | FK → users.id |
| `nom` | VARCHAR(255) | NON | — | Nom de la phase (ex: Analyse, Développement) |
| `description` | TEXT | OUI | NULL | Description de la phase |
| `ordre` | SMALLINT UNSIGNED | NON | 1 | Position dans la feuille de route |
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

Points de contrôle clés dans la feuille de route (sans durée).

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

Dépendances entre tâches (réseau de planification).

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

## 11. projet_tache_etiquettes

Table pivot entre tâches et étiquettes.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `tache_id` | BIGINT UNSIGNED | NON | — | FK → projet_taches.id |
| `etiquette_id` | BIGINT UNSIGNED | NON | — | FK → projet_etiquettes.id |

**Clé primaire composite :** `(tache_id, etiquette_id)`

---

## 12. projet_canaux

Canaux de communication internes à un projet.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `created_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `nom` | VARCHAR(100) | NON | — | Nom du canal (ex: général, technique) |
| `description` | VARCHAR(255) | OUI | NULL | Objet du canal |
| `type` | ENUM | NON | `public` | `public` / `prive` (accès restreint aux membres invités) |
| `est_systeme` | BOOLEAN | NON | FALSE | TRUE = canal créé automatiquement (général), non supprimable |
| `archived_at` | TIMESTAMP | OUI | NULL | — |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`

---

## 13. projet_messages

Messages publiés dans un canal.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `canal_id` | BIGINT UNSIGNED | NON | — | FK → projet_canaux.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id (auteur) |
| `parent_message_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_messages.id (thread de réponse) |
| `contenu` | TEXT | NON | — | Corps du message |
| `est_epingle` | BOOLEAN | NON | FALSE | Message épinglé dans le canal |
| `edited_at` | TIMESTAMP | OUI | NULL | Date de modification |
| `deleted_at` | TIMESTAMP | OUI | NULL | Soft delete |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `canal_id`, `user_id`

---

## 14. projet_message_reactions

Réactions emoji sur les messages.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `message_id` | BIGINT UNSIGNED | NON | — | FK → projet_messages.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `emoji` | VARCHAR(10) | NON | — | Code ou caractère emoji (ex: 👍) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Contrainte :** `(message_id, user_id, emoji)` unique

---

## 15. projet_temps_travail

Saisies de temps de travail par tâche et par utilisateur.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id (dénormalisé pour requêtes rapides) |
| `tache_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_taches.id (NULL = temps projet générique) |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `description` | VARCHAR(255) | OUI | NULL | Ce qui a été fait pendant cette période |
| `date_travail` | DATE | NON | — | Date à laquelle le travail a été effectué |
| `duree_minutes` | SMALLINT UNSIGNED | NON | — | Durée en minutes (min: 1) |
| `heure_debut` | TIME | OUI | NULL | Heure de début (si chronomètre utilisé) |
| `heure_fin` | TIME | OUI | NULL | Heure de fin (si chronomètre utilisé) |
| `source` | ENUM | NON | `manuel` | `manuel` / `chronometre` |
| `taux_horaire` | DECIMAL(10,2) | OUI | NULL | Taux appliqué pour facturation (copié depuis user au moment de la saisie) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `tache_id`, `user_id`, `date_travail`

---

## 16. projet_documents

Espace documentaire par projet (distinct des fichiers de tâches).

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `dossier_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_documents.id (auto-référence, NULL = racine) |
| `uploaded_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `type` | ENUM | NON | `fichier` | `fichier` / `dossier` |
| `nom` | VARCHAR(255) | NON | — | Nom affiché (dossier ou fichier) |
| `description` | VARCHAR(500) | OUI | NULL | Description / objet du document |
| `visibilite` | ENUM | NON | `equipe` | `equipe` / `chef_projet` / `client` |
| `version_courante_id` | BIGINT UNSIGNED | OUI | NULL | FK → projet_document_versions.id |
| `deleted_at` | TIMESTAMP | OUI | NULL | Soft delete |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |
| `updated_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `projet_id`, `dossier_id`

> Les enregistrements de type `dossier` n'ont pas de `version_courante_id`.

---

## 17. projet_document_versions

Historique des versions d'un document.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `document_id` | BIGINT UNSIGNED | NON | — | FK → projet_documents.id |
| `uploaded_by` | BIGINT UNSIGNED | NON | — | FK → users.id |
| `numero_version` | SMALLINT UNSIGNED | NON | 1 | Numéro incrémentiel de version |
| `nom_original` | VARCHAR(255) | NON | — | Nom du fichier uploadé |
| `nom_stockage` | VARCHAR(255) | NON | — | Nom physique sur le disque |
| `chemin` | VARCHAR(500) | NON | — | Chemin relatif dans le storage |
| `mime_type` | VARCHAR(100) | NON | — | Type MIME |
| `taille` | INT UNSIGNED | NON | — | Taille en octets |
| `commentaire_version` | VARCHAR(255) | OUI | NULL | Note de modification (ex: "Ajout section 3") |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `document_id`

---

## 18. projet_notifications

Notifications générées par les événements du module.

| Champ | Type | Null | Défaut | Description |
|-------|------|------|--------|-------------|
| `id` | BIGINT UNSIGNED | NON | auto_increment | Identifiant unique |
| `projet_id` | BIGINT UNSIGNED | NON | — | FK → projets.id |
| `user_id` | BIGINT UNSIGNED | NON | — | FK → users.id (destinataire) |
| `declencheur_user_id` | BIGINT UNSIGNED | OUI | NULL | FK → users.id (qui a déclenché l'événement) |
| `type` | VARCHAR(100) | NON | — | Type d'événement (ex: `tache.assignee`, `commentaire.mention`) |
| `notifiable_type` | VARCHAR(100) | OUI | NULL | Classe du modèle concerné (polymorphique) |
| `notifiable_id` | BIGINT UNSIGNED | OUI | NULL | ID du modèle concerné |
| `titre` | VARCHAR(255) | NON | — | Titre court de la notification |
| `contenu` | TEXT | OUI | NULL | Message détaillé |
| `url` | VARCHAR(500) | OUI | NULL | Lien de redirection vers l'élément concerné |
| `lu_at` | TIMESTAMP | OUI | NULL | Date de lecture (NULL = non lu) |
| `created_at` | TIMESTAMP | NON | CURRENT_TIMESTAMP | — |

**Index :** `user_id`, `projet_id`, `lu_at`

---

## Récapitulatif des tables

| # | Table | Lignes estimées | Dépendances principales |
|---|-------|----------------|------------------------|
| 1 | `projets` | Faible | entreprises, tiers, users |
| 2 | `projet_membres` | Faible | projets, users |
| 3 | `projet_phases` | Faible | projets, users |
| 4 | `projet_jalons` | Faible | projets, projet_phases |
| 5 | `projet_taches` | Moyenne | projets, projet_phases, users |
| 6 | `projet_tache_assignations` | Moyenne | projet_taches, users |
| 7 | `projet_tache_dependances` | Faible | projet_taches |
| 8 | `projet_tache_commentaires` | Haute | projet_taches, users |
| 9 | `projet_tache_fichiers` | Moyenne | projet_taches, users |
| 10 | `projet_etiquettes` | Faible | projets |
| 11 | `projet_tache_etiquettes` | Moyenne | projet_taches, projet_etiquettes |
| 12 | `projet_canaux` | Faible | projets, users |
| 13 | `projet_messages` | Haute | projet_canaux, users |
| 14 | `projet_message_reactions` | Moyenne | projet_messages, users |
| 15 | `projet_temps_travail` | Haute | projets, projet_taches, users |
| 16 | `projet_documents` | Moyenne | projets, users |
| 17 | `projet_document_versions` | Moyenne | projet_documents, users |
| 18 | `projet_notifications` | Haute | projets, users |

---

> **À valider :** certains champs peuvent être ajoutés, retirés ou renommés selon les besoins métier. Les types ENUM sont modifiables avant la génération des migrations.
