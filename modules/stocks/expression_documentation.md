# Documentation - Module Expression de Besoin

## Vue d'ensemble

Le module Expression de Besoin permet de gérer les demandes d'articles et de matériels au sein de l'organisation. Il couvre l'ensemble du cycle de vie d'une expression de besoin, depuis la création jusqu'à l'archivage.

## Structure des données

### Champs principaux

| Champ | Type | Description |
|-------|------|-------------|
| `id` | Integer | Identifiant unique |
| `code_eb` | String | Code généré automatiquement (Ex: EB-2025-001) |
| `objet` | String | Objet de la demande |
| `description` | Text | Description détaillée |
| `demandeur_id` | Integer | ID de l'utilisateur demandeur |
| `departement_id` | Integer | ID du département concerné |
| `date_emission` | Date | Date d'émission |
| `module` | Enum | Module concerné ('stock', 'depense') |
| `date_besoin` | Date | Date à laquelle les articles sont nécessaires |

### Champs d'état et de statut

| Champ | Type | Valeurs | Description |
|-------|------|---------|-------------|
| `priorite` | Enum | 'URGENT', 'HAUTE', 'NORMALE', 'BASSE' | Niveau de priorité |
| `statut` | Enum | 'BROUILLON', 'REJETEE', 'VALIDEE' | Statut de validation |
| `etat` | Enum | 'EN_ATTENTE', 'TRAITE', 'ANNULEE' | État de traitement |
| `statut_archive` | Enum | 'ARCHIVEE', 'NON_ARCHIVEE' | Statut d'archivage |
| `type_expression` | Enum | 'COMMANDE_FOURNISSEUR', 'REAPPRO_ENTREPOT' | Type d'expression |

### Champs de traçabilité

| Champ | Type | Description |
|-------|------|-------------|
| `created_by` | Integer | Utilisateur créateur |
| `updated_by` | Integer | Utilisateur modificateur |
| `validation_by` | Integer | Utilisateur validateur |
| `rejet_by` | Integer | Utilisateur ayant rejeté |
| `annulation_by` | Integer | Utilisateur ayant annulé |
| `traite_by` | Integer | Utilisateur ayant traité |
| `archive_by` | Integer | Utilisateur ayant archivé |

### Dates de traçabilité

| Champ | Type | Description |
|-------|------|-------------|
| `date_validation` | Datetime | Date de validation |
| `date_rejet` | Datetime | Date de rejet |
| `date_traite` | Datetime | Date de traitement |
| `date_annulation` | Datetime | Date d'annulation |
| `date_archive` | Datetime | Date d'archivage |

## API Endpoints

### CRUD de base

#### Lister les expressions de besoin
```http
GET /api/v1/stocks/expression-besoins
```
**Paramètres de filtrage :**
- `statut` : Filtrer par statut
- `etat` : Filtrer par état
- `statut_archivage` : Filtrer par statut d'archivage
- `priorite` : Filtrer par priorité
- `module` : Filtrer par module
- `departement_id` : Filtrer par département
- `search` : Recherche textuelle (code, objet, description)

#### Créer une expression de besoin
```http
POST /api/v1/stocks/expression-besoins
```
**Payload requis :**
```json
{
  "objet": "Demande de fournitures de bureau",
  "description": "Description optionnelle",
  "departement_id": 1,
  "date_besoin": "2025-09-01"
}
```

#### Afficher une expression de besoin
```http
GET /api/v1/stocks/expression-besoins/{id}
```

#### Modifier une expression de besoin
```http
PUT /api/v1/stocks/expression-besoins/{id}
```
**Champs modifiables :**
- `objet`
- `description`
- `date_besoin`

#### Supprimer une expression de besoin
```http
DELETE /api/v1/stocks/expression-besoins/{id}
```

### Routes de filtrage

#### Filtrer par statut
```http
GET /api/v1/stocks/expression-besoins/filter/statut/{statut}
```
Valeurs acceptées : `BROUILLON`, `REJETEE`, `VALIDEE`

#### Filtrer par état
```http
GET /api/v1/stocks/expression-besoins/filter/etat/{etat}
```
Valeurs acceptées : `EN_ATTENTE`, `TRAITE`, `ANNULEE`

#### Filtrer par statut d'archivage
```http
GET /api/v1/stocks/expression-besoins/filter/statut-archivage/{statutArchivage}
```
Valeurs acceptées : `ARCHIVEE`, `NON_ARCHIVEE`

#### Filtrer par priorité
```http
GET /api/v1/stocks/expression-besoins/filter/priorite/{priorite}
```
Valeurs acceptées : `URGENT`, `HAUTE`, `NORMALE`, `BASSE`

#### Filtrer par module
```http
GET /api/v1/stocks/expression-besoins/filter/module/{module}
```
Valeurs acceptées : `stock`, `depense`

### Actions de workflow

#### Valider une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/valider
```
**Conditions :** Statut = `BROUILLON` et contient des articles

#### Rejeter une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/rejeter
```
**Payload requis :**
```json
{
  "motif_rejet": "Motif du rejet"
}
```
**Conditions :** Statut = `BROUILLON` ou `VALIDEE` et état = `EN_ATTENTE`

#### Traiter une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/traiter
```
**Conditions :** Statut = `VALIDEE` et état = `EN_ATTENTE`

#### Annuler une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/annuler
```
**Conditions :** État = `EN_ATTENTE` ou `TRAITE`

#### Archiver une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/archiver
```
**Conditions :** Statut d'archivage = `NON_ARCHIVEE`

## Règles de gestion

### Création
- Le code est généré automatiquement (format : EB-YYYY-XXX)
- Les valeurs par défaut sont appliquées :
  - `module` : 'stock'
  - `priorite` : 'NORMALE'
  - `statut` : 'BROUILLON'
  - `etat` : 'EN_ATTENTE'
  - `statut_archive` : 'NON_ARCHIVEE'
  - `type_expression` : 'COMMANDE_FOURNISSEUR'

### Modification
- Seuls certains champs peuvent être modifiés après création
- La modification dépend de l'état actuel de l'expression

### Workflow de validation
1. **BROUILLON** → `valider()` → **VALIDEE**
2. **VALIDEE** → `traiter()` → **TRAITE**
3. **BROUILLON/VALIDEE** → `rejeter()` → **REJETEE**
4. **EN_ATTENTE/TRAITE** → `annuler()` → **ANNULEE**
5. **NON_ARCHIVEE** → `archiver()` → **ARCHIVEE**

### Permissions et contrôles
- Une expression ne peut être validée que si elle contient des articles
- Les actions sont tracées (utilisateur et date)
- Certaines actions sont irréversibles (archivage)

## Réponses API

### Structure de réponse standard
```json
{
  "status": true,
  "msg": "Message de succès",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "objet": "Demande de fournitures",
    "statut": "BROUILLON",
    "etat": "EN_ATTENTE",
    "created_at": "2025-08-28T10:00:00.000000Z",
    "demandeur": {...},
    "departement": {...}
  }
}
```

### Codes de statut HTTP
- `200` : Succès
- `201` : Création réussie
- `422` : Erreur de validation
- `404` : Ressource non trouvée
- `500` : Erreur serveur

## Relations

### Avec d'autres entités
- **User** : Relations avec demandeur, créateur, validateur, etc.
- **Department** : Département concerné par la demande
- **ExpressionBesoinArticle** : Articles demandés dans l'expression

### Chargement des relations
Les relations suivantes sont automatiquement chargées :
- `demandeur`
- `departement`
- `articles.article`
- `created_by`, `updated_by`, `validation_by`, etc.

## Exemples d'utilisation

### Créer une nouvelle expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer {token}" \
-d '{
  "objet": "Demande équipements informatiques",
  "description": "Remplacement des ordinateurs du service comptabilité",
  "departement_id": 2,
  "date_besoin": "2025-10-15"
}'
```

### Filtrer par priorité urgente
```bash
curl -X GET "http://localhost/api/v1/stocks/expression-besoins/filter/priorite/URGENT" \
-H "Authorization: Bearer {token}"
```

### Valider une expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins/1/valider" \
-H "Authorization: Bearer {token}"
```

---

*Documentation générée pour le module Expression de Besoin - Version 1.0*