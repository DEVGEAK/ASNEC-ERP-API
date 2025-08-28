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

## Fonctions implémentées

### Service ExpressionBesoinService

#### Fonctions CRUD
- `getAllExpressionBesoins(int $id = null)` : Récupérer toutes les expressions ou une spécifique
- `createExpressionBesoin(array $data)` : Créer une nouvelle expression
- `updateExpressionBesoin(array $data, int $id)` : Modifier une expression existante
- `deleteExpressionBesoin(int $id)` : Supprimer une expression

#### Fonctions de workflow
- `validerExpressionBesoin(int $id)` : Valider une expression de besoin
- `rejeterExpressionBesoin(int $id, string $motifRejet)` : Rejeter une expression
- `traiterExpressionBesoin(int $id)` : Marquer comme traitée
- `annulerExpressionBesoin(int $id)` : Annuler une expression
- `archiverExpressionBesoin(int $id)` : Archiver une expression

#### Fonctions de filtrage
- `filterByStatut(string $statut)` : Filtrer par statut
- `filterByEtat(string $etat)` : Filtrer par état
- `filterByStatutArchivage(string $statutArchivage)` : Filtrer par statut d'archivage
- `filterByPriorite(string $priorite)` : Filtrer par priorité
- `filterByModule(string $module)` : Filtrer par module
- `filterExpressionBesoins(array $filters = [])` : Filtrage multiple

### Controller ExpressionBesoinController

#### Méthodes CRUD
- `index(Request $request)` : Liste avec filtres
- `store(StoreExpressionBesoinRequest $request)` : Création
- `show($id)` : Affichage détaillé
- `update(UpdateExpressionBesoinRequest $request, $id)` : Modification
- `destroy($id)` : Suppression

#### Méthodes de workflow
- `valider($id)` : Validation
- `rejeter(Request $request, $id)` : Rejet
- `traiter($id)` : Traitement
- `annuler($id)` : Annulation
- `archiver($id)` : Archivage

#### Méthodes de filtrage
- `filterByStatut($statut)` : Filtrer par statut
- `filterByEtat($etat)` : Filtrer par état
- `filterByStatutArchivage($statutArchivage)` : Filtrer par statut archivage
- `filterByPriorite($priorite)` : Filtrer par priorité
- `filterByModule($module)` : Filtrer par module

## API Endpoints

### CRUD de base

#### Lister les expressions de besoin
```http
GET /api/v1/stocks/expression-besoins
```
**Paramètres de filtrage :**
- `statut` : Filtrer par statut ('BROUILLON', 'REJETEE', 'VALIDEE')
- `etat` : Filtrer par état ('EN_ATTENTE', 'TRAITE', 'ANNULEE')
- `statut_archivage` : Filtrer par statut d'archivage ('ARCHIVEE', 'NON_ARCHIVEE')
- `priorite` : Filtrer par priorité ('URGENT', 'HAUTE', 'NORMALE', 'BASSE')
- `module` : Filtrer par module ('stock', 'depense')
- `departement_id` : Filtrer par département
- `search` : Recherche textuelle (code, objet, description)
- `date_emission_debut` / `date_emission_fin` : Plage de dates d'émission
- `date_besoin_debut` / `date_besoin_fin` : Plage de dates de besoin

**Exemple de réponse :**
```json
{
  "status": true,
  "msg": "Liste des expressions de besoin",
  "data": [
    {
      "id": 1,
      "code_eb": "EB-2025-001",
      "objet": "Demande fournitures bureau",
      "description": "Fournitures pour le service comptabilité",
      "demandeur_id": 5,
      "departement_id": 2,
      "date_emission": "2025-08-28",
      "module": "stock",
      "date_besoin": "2025-09-15",
      "priorite": "NORMALE",
      "statut": "BROUILLON",
      "etat": "EN_ATTENTE",
      "statut_archive": "NON_ARCHIVEE",
      "type_expression": "COMMANDE_FOURNISSEUR",
      "motif_rejet": null,
      "created_by": 1,
      "updated_by": null,
      "validation_by": null,
      "rejet_by": null,
      "annulation_by": null,
      "traite_by": null,
      "archive_by": null,
      "date_validation": null,
      "date_rejet": null,
      "date_traite": null,
      "date_annulation": null,
      "date_archive": null,
      "created_at": "2025-08-28T10:00:00.000000Z",
      "updated_at": "2025-08-28T10:00:00.000000Z",
      "demandeur": {
        "id": 5,
        "name": "John Doe"
      },
      "departement": {
        "id": 2,
        "nom": "Comptabilité"
      },
      "articles": []
    }
  ]
}
```

#### Créer une expression de besoin
```http
POST /api/v1/stocks/expression-besoins
```
**Payload minimum requis :**
```json
{
  "objet": "Demande de fournitures de bureau",
  "departement_id": 1,
  "date_besoin": "2025-09-01"
}
```

**Payload complet avec articles :**
```json
{
  "objet": "Demande équipements informatiques",
  "description": "Remplacement des ordinateurs du service comptabilité",
  "demandeur_id": 5,
  "departement_id": 2,
  "date_emission": "2025-08-28",
  "date_besoin": "2025-10-15",
  "articles": [
    {
      "article_id": 1,
      "quantite_demandee": 5,
      "unite_mesure": "pièce",
      "justification": "Remplacement ordinateurs obsolètes"
    },
    {
      "article_id": 2,
      "quantite_demandee": 5,
      "unite_mesure": "pièce",
      "justification": "Écrans pour nouveaux postes"
    }
  ]
}
```

**Réponse de création :**
```json
{
  "status": true,
  "msg": "Expression de besoin créée",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "objet": "Demande équipements informatiques",
    "description": "Remplacement des ordinateurs du service comptabilité",
    "demandeur_id": 5,
    "departement_id": 2,
    "date_emission": "2025-08-28",
    "module": "stock",
    "date_besoin": "2025-10-15",
    "priorite": "NORMALE",
    "statut": "BROUILLON",
    "etat": "EN_ATTENTE",
    "statut_archive": "NON_ARCHIVEE",
    "type_expression": "COMMANDE_FOURNISSEUR",
    "created_by": 1,
    "created_at": "2025-08-28T10:00:00.000000Z",
    "articles": [
      {
        "id": 1,
        "expression_besoin_id": 1,
        "article_id": 1,
        "quantite_demandee": 5,
        "unite_mesure": "pièce",
        "justification": "Remplacement ordinateurs obsolètes",
        "statut": "EN_ATTENTE"
      }
    ]
  }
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
**Payload de modification :**
```json
{
  "objet": "Nouveau titre modifié",
  "description": "Description mise à jour",
  "date_besoin": "2025-11-01",
  "articles": [
    {
      "article_id": 1,
      "quantite_demandee": 10,
      "unite_mesure": "pièce",
      "justification": "Quantité mise à jour"
    }
  ]
}
```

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

**Exemple de réponse :**
```json
{
  "status": true,
  "msg": "Expression de besoin validée",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "statut": "VALIDEE",
    "validation_by": 1,
    "date_validation": "2025-08-28T12:30:00.000000Z",
    "updated_by": 1,
    "updated_at": "2025-08-28T12:30:00.000000Z"
  }
}
```

#### Rejeter une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/rejeter
```
**Payload requis :**
```json
{
  "motif_rejet": "Budget insuffisant pour cette période"
}
```
**Conditions :** Statut = `BROUILLON` ou `VALIDEE` et état = `EN_ATTENTE`

**Exemple de réponse :**
```json
{
  "status": true,
  "msg": "Expression de besoin rejetée",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "statut": "REJETEE",
    "motif_rejet": "Budget insuffisant pour cette période",
    "rejet_by": 1,
    "date_rejet": "2025-08-28T12:45:00.000000Z",
    "updated_by": 1,
    "updated_at": "2025-08-28T12:45:00.000000Z"
  }
}
```

#### Traiter une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/traiter
```
**Conditions :** Statut = `VALIDEE` et état = `EN_ATTENTE`

**Exemple de réponse :**
```json
{
  "status": true,
  "msg": "Expression de besoin traitée",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "etat": "TRAITE",
    "traite_by": 1,
    "date_traite": "2025-08-28T14:00:00.000000Z",
    "updated_by": 1,
    "updated_at": "2025-08-28T14:00:00.000000Z"
  }
}
```

#### Annuler une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/annuler
```
**Conditions :** État = `EN_ATTENTE` ou `TRAITE`

**Exemple de réponse :**
```json
{
  "status": true,
  "msg": "Expression de besoin annulée",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "etat": "ANNULEE",
    "annulation_by": 1,
    "date_annulation": "2025-08-28T15:30:00.000000Z",
    "updated_by": 1,
    "updated_at": "2025-08-28T15:30:00.000000Z"
  }
}
```

#### Archiver une expression de besoin
```http
POST /api/v1/stocks/expression-besoins/{id}/archiver
```
**Conditions :** Statut d'archivage = `NON_ARCHIVEE`

**Exemple de réponse :**
```json
{
  "status": true,
  "msg": "Expression de besoin archivée",
  "data": {
    "id": 1,
    "code_eb": "EB-2025-001",
    "statut_archive": "ARCHIVEE",
    "archive_by": 1,
    "date_archive": "2025-08-28T16:00:00.000000Z",
    "updated_by": 1,
    "updated_at": "2025-08-28T16:00:00.000000Z"
  }
}
```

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

### Créer une nouvelle expression de besoin avec articles
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer {token}" \
-d '{
  "objet": "Demande équipements informatiques",
  "description": "Remplacement des ordinateurs du service comptabilité",
  "departement_id": 2,
  "date_besoin": "2025-10-15",
  "articles": [
    {
      "article_id": 1,
      "quantite_demandee": 5,
      "unite_mesure": "pièce",
      "justification": "Remplacement ordinateurs obsolètes"
    }
  ]
}'
```

### Lister avec filtres multiples
```bash
curl -X GET "http://localhost/api/v1/stocks/expression-besoins?statut=VALIDEE&etat=EN_ATTENTE&priorite=URGENT&module=stock" \
-H "Authorization: Bearer {token}"
```

### Filtrer par priorité urgente
```bash
curl -X GET "http://localhost/api/v1/stocks/expression-besoins/filter/priorite/URGENT" \
-H "Authorization: Bearer {token}"
```

### Filtrer par statut archivage
```bash
curl -X GET "http://localhost/api/v1/stocks/expression-besoins/filter/statut-archivage/NON_ARCHIVEE" \
-H "Authorization: Bearer {token}"
```

### Valider une expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins/1/valider" \
-H "Authorization: Bearer {token}"
```

### Rejeter une expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins/1/rejeter" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer {token}" \
-d '{
  "motif_rejet": "Budget insuffisant pour cette période"
}'
```

### Traiter une expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins/1/traiter" \
-H "Authorization: Bearer {token}"
```

### Annuler une expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins/1/annuler" \
-H "Authorization: Bearer {token}"
```

### Archiver une expression de besoin
```bash
curl -X POST "http://localhost/api/v1/stocks/expression-besoins/1/archiver" \
-H "Authorization: Bearer {token}"
```

### Modifier une expression existante
```bash
curl -X PUT "http://localhost/api/v1/stocks/expression-besoins/1" \
-H "Content-Type: application/json" \
-H "Authorization: Bearer {token}" \
-d '{
  "objet": "Titre modifié",
  "description": "Description mise à jour",
  "date_besoin": "2025-11-01",
  "articles": [
    {
      "article_id": 1,
      "quantite_demandee": 10,
      "unite_mesure": "pièce",
      "justification": "Quantité mise à jour"
    }
  ]
}'
```

---

*Documentation générée pour le module Expression de Besoin - Version 1.0*