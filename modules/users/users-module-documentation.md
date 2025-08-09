# Documentation technique du module users

## 1. Vue d'ensemble de l'architecture

Le module users est construit sur le framework Laravel et gère l'authentification, les rôles, les permissions et les groupes d'utilisateurs. L'architecture comprend les composants suivants :

- Controllers : Gestion des requêtes HTTP et des réponses
- Models : Représentation des entités de base de données
- Middleware : Interception et traitement des requêtes
- Migrations : Définition de la structure de la base de données

## 2. Composants principaux

### 2.1 Middleware

#### AuthenticateWithToken

Fonction : Authentification basée sur les tokens pour les requêtes API

Points clés :
- Vérifie la présence et la validité du token bearer
- Prolonge la durée de vie du token si valide
- Met à jour le statut en ligne de l'utilisateur
- Attache l'utilisateur à la requête

### 2.2 Controllers

#### AuthController

Fonctions principales :
- login() : Authentification de l'utilisateur et création du token
- logout() : Révocation du token actuel
- checkToken() : Vérification de la validité du token

#### IdentificationUserController

Fonctions principales :
- createUser() : Création d'un nouvel utilisateur avec personne et agent associés
- updateUser() : Mise à jour des informations de l'utilisateur, de la personne et de l'agent
- createUserByAgenId() : Création d'un utilisateur pour un agent existant

#### GroupController

Gère les opérations CRUD pour les groupes d'utilisateurs.

#### RoleController

Gère les opérations CRUD pour les rôles.

#### UserController

Fonctions principales :
- getAllUsers() : Liste tous les utilisateurs
- getUserById() : Récupère les détails d'un utilisateur spécifique
- deleteUser() : Supprime un utilisateur

### 2.3 Models

- User : Représente un utilisateur du système
- Role : Représente un rôle assignable aux utilisateurs
- Permission : Représente une permission individuelle
- Group : Représente un groupe d'utilisateurs
- UserToken : Stocke les tokens d'authentification actifs
- TokenConfigurationLastAction : Configure la durée des tokens

Relations clés :
- User belongsTo Agent
- User belongsToMany Role
- User belongsToMany Group
- Role belongsToMany Permission

### 2.4 Migrations

Définissent la structure de la base de données pour :
- users
- roles
- permissions
- groups
- user_role (table pivot)
- role_permission (table pivot)
- user_group (table pivot)
- asnec_secure_user_tokens
- asnec_last_action_time

## 3. Flux d'authentification

1. L'utilisateur envoie ses identifiants à la méthode login de AuthController
2. Le contrôleur vérifie les identifiants et le statut du compte
3. Si valides, un nouveau token est généré et stocké dans UserToken
4. Le token est renvoyé au client avec les informations de l'utilisateur
5. Pour les requêtes suivantes, le middleware AuthenticateWithToken :
   - Vérifie la présence et la validité du token
   - Prolonge la durée de vie du token
   - Met à jour le statut en ligne de l'utilisateur

## 4. Gestion des permissions

1. Les permissions sont définies dans la table `permissions`
2. Les rôles sont définis dans la table `roles` avec une relation many-to-many vers `permissions`
3. L'autorisation est vérifiée dans les controllers (ex: `Gate::allows("list-group")` dans GroupController)

## 5. API Endpoints

### Vue d'ensemble

Toutes les routes de l'API du module users sont préfixées par `api/v1/users`, indiquant qu'il s'agit de la version 1 de l'API. La plupart des routes sont protégées par les middlewares `auth:api` et `check.token.expiration`, assurant ainsi que seuls les utilisateurs authentifiés avec un token valide peuvent y accéder.

### Structure des routes

#### Routes d'authentification

Préfixe : `api/v1/users`
Contrôleur : `AuthController`

| Méthode | Route | Action | Description | Middleware |
|---------|-------|--------|-------------|------------|
| POST | `/login` | `login` | Authentification de l'utilisateur | - |
| POST | `/logout` | `logout` | Déconnexion de l'utilisateur | `auth:api` |
| GET | `/check-token` | `checkToken` | Vérification de la validité du token | `auth:api` |

#### Routes de gestion des utilisateurs

Préfixe : `api/v1/users`
Middleware : `auth:api`, `check.token.expiration`

| Méthode | Route | Contrôleur@Action | Description |
|---------|-------|-------------------|-------------|
| GET | `/all` | `UserController@getAllUsers` | Liste tous les utilisateurs |
| GET | `/find/{id}` | `UserController@getUserById` | Récupère les détails d'un utilisateur spécifique |
| DELETE | `/delete/{id}` | `UserController@deleteUser` | Supprime un utilisateur |
| POST | `/create` | `IdentificationUserController@createUser` | Crée un nouvel utilisateur avec personne et agent associés |
| PUT | `/update/{id}` | `IdentificationUserController@updateUser` | Met à jour les informations de l'utilisateur |
| POST | `/create-by-agent-id` | `IdentificationUserController@createUserByAgenId` | Crée un utilisateur pour un agent existant |

#### Routes de gestion des groupes

Préfixe : `api/v1/users/groups`
Middleware : `auth:api`, `check.token.expiration`
Contrôleur : `GroupController`

| Méthode | Route | Action | Description |
|---------|-------|--------|-------------|
| GET | `/all` | `getAllGroups` | Liste tous les groupes |
| GET | `/find/{id}` | `getGroupById` | Récupère les détails d'un groupe spécifique |
| POST | `/create` | `createGroup` | Crée un nouveau groupe |
| PUT | `/update/{id}` | `updateGroup` | Met à jour un groupe existant |
| DELETE | `/delete/{id}` | `deleteGroup` | Supprime un groupe |

#### Routes de gestion des rôles

Préfixe : `api/v1/users/roles`
Middleware : `auth:api`, `check.token.expiration`
Contrôleur : `RoleController`

| Méthode | Route | Action | Description |
|---------|-------|--------|-------------|
| GET | `/all` | `getAllRoles` | Liste tous les rôles |
| GET | `/find/{id}` | `getRole` | Récupère les détails d'un rôle spécifique |
| POST | `/create` | `createRole` | Crée un nouveau rôle |
| PUT | `/update/{id}` | `updateRole` | Met à jour un rôle existant |
| DELETE | `/delete/{id}` | `deleteRole` | Supprime un rôle |

#### Routes de gestion des permissions

Préfixe : `api/v1/users/permissions`
Middleware : `auth:api`, `check.token.expiration`
Contrôleur : `PermissionController`

| Méthode | Route | Action | Description |
|---------|-------|--------|-------------|
| GET | `/all` | `getAllPermissions` | Liste toutes les permissions |
| GET | `/find/{id}` | `getPermission` | Récupère les détails d'une permission spécifique |

### Exemple de requête et réponse

#### Création d'un utilisateur

Requête :
```http
POST /api/v1/users/create
Content-Type: application/json
Authorization: Bearer <token>

{
  "username": "johndoe",
  "email": "john.doe@example.com",
  "password": "securepassword123",
  "role_id": 2,
  "group_ids": [1, 3]
}
```

Réponse :
```json
{
  "id": 42,
  "username": "johndoe",
  "email": "john.doe@example.com",
  "role": {
    "id": 2,
    "name": "Manager"
  },
  "groups": [
    {
      "id": 1,
      "name": "Sales"
    },
    {
      "id": 3,
      "name": "Marketing"
    }
  ],
  "created_at": "2024-09-01T14:30:00Z",
  "updated_at": "2024-09-01T14:30:00Z"
}
```

Note : Toutes les routes, à l'exception de `/login`, nécessitent un token d'authentification valide dans l'en-tête de la requête.

## 6. Considérations de sécurité

- Hachage des mots de passe et des PINs avec la fonction Hash de Laravel
- Utilisation de tokens d'authentification avec une durée de vie limitée
- Vérification des permissions basée sur les rôles
- Gestion des sessions avec expiration automatique
