# CRUD AssistantConsultation

Documentation complète du CRUD pour les Assistants de Consultation dans le module Referentiels.

## Structure de la base de données

### Tables principales

1. **assistant_consultations** - Table principale
   - `id`, `nom`, `description`, `actif`, `timestamps`, `soft_deletes`

2. **proposition_hypotheses** - Propositions d'hypothèses diagnostiques
   - Liée à `assistant_consultations` et `pathologies`
   - Contient les symptômes avec leurs poids

3. **protocoles** - Protocoles de traitement
   - Liée à `assistant_consultations` et `pathologies`
   - Contient les prescriptions, examens et soins

4. **examen_protocole** - Examens à prescrire
5. **soin_protocole** - Soins à effectuer
6. **prescriptions_protocole** - Médicaments à prescrire
7. **alternatif_medicament_protocoles** - Médicaments alternatifs

## Architecture

### Modèle
- **Fichier**: `modules/referentiels/src/App/Models/AssistantConsultation.php`
- **Relations**:
  - `propositionHypotheses()` - HasMany vers PropositionHypothese
  - `protocoles()` - HasMany vers Protocole
  - `created_by()` - BelongsTo vers User
  - `updated_by()` - BelongsTo vers User
- **Scopes**:
  - `actif()` - Filtre les assistants actifs
  - `inactif()` - Filtre les assistants inactifs
  - `search($search)` - Recherche par nom ou description

### Service
- **Fichier**: `modules/referentiels/src/App/Services/AssistantConsultationService.php`
- **Interface**: `AssistantConsultationInterface`
- **Méthodes**:
  - `getAllAssistantConsultations(?int $id)` - Liste tous ou un seul assistant
  - `createAssistantConsultation(array $data)` - Création complète
  - `updateAssistantConsultation(array $data, int $id)` - Mise à jour complète
  - `deleteAssistantConsultation(int $id)` - Suppression (soft delete)
  - `toggleActif(int $id)` - Active/désactive un assistant
  - `getActiveAssistantConsultations()` - Liste uniquement les actifs
  - `searchAssistantConsultations(string $search)` - Recherche

### Contrôleur
- **Fichier**: `modules/referentiels/src/App/Http/Controllers/AssistantConsultationController.php`
- **Routes**: Toutes préfixées par `/api/v1/referentiels/assistants-consultation`

### Request Validation
- **StoreAssistantConsultationRequest** - Validation pour la création
- **UpdateAssistantConsultationRequest** - Validation pour la mise à jour

## Routes API

### Lister tous les assistants
```http
GET /api/v1/referentiels/assistants-consultation
```

**Réponse**:
```json
{
  "status": "success",
  "message": "Liste des assistants de consultation récupérée avec succès",
  "data": [...]
}
```

### Lister uniquement les assistants actifs
```http
GET /api/v1/referentiels/assistants-consultation/active
```

### Rechercher des assistants
```http
GET /api/v1/referentiels/assistants-consultation/search?q=recherche
```

### Afficher un assistant spécifique
```http
GET /api/v1/referentiels/assistants-consultation/{id}
```

### Créer un assistant de consultation
```http
POST /api/v1/referentiels/assistants-consultation
Content-Type: application/json
```

**Payload**:
```json
{
  "nom": "Assistant Paludisme Simple",
  "description": "Assistant pour le diagnostic et traitement du paludisme simple",
  "actif": true,
  "pathologie_id": 1,
  "type_presomption": "MOYENNE",
  "score_seuil": 2.50,
  "symptomes": [
    {
      "symptome_id": 1,
      "poids": 2.00,
      "presence_obligatoire": true,
      "ordre_importance": 1,
      "commentaire": "Fièvre caractéristique"
    },
    {
      "symptome_id": 2,
      "poids": 1.50,
      "presence_obligatoire": false,
      "ordre_importance": 2,
      "commentaire": "Céphalées fréquentes"
    }
  ],
  "source_id": 1,
  "version_protocole_id": 1,
  "medicaments": [
    {
      "prestation_id": 10,
      "posologie": "2 comprimés 2x/jour",
      "duree_jours": 3,
      "voie_administration": "ORALE",
      "condition_prescription": "Si poids > 30kg"
    }
  ],
  "examens": [
    {
      "prestation_id": 20,
      "renseignements_cliniques": "Fièvre depuis 3 jours",
      "indication": "Confirmation du diagnostic",
      "niveau_priorite": "URGENT",
      "ordre": 1
    }
  ],
  "soins": [
    {
      "prestation_id": 30,
      "instruction_specifique": "Surveiller la température",
      "frequence_par_jour": 2,
      "duree_jours": 3,
      "niveau_priorite": "NORMAL",
      "ordre": 1
    }
  ],
  "medicaments_alternatifs": [15, 16, 17]
}
```

**Champs obligatoires pour la création**:
- `nom` (string, max 255)
- `pathologie_id` (integer, exists in pathologies)
- `symptomes` (array, min 1 symptôme)
  - `symptome_id` (integer, exists)
  - `poids` (decimal 0-9.99)

**Champs optionnels**:
- `description` (string)
- `actif` (boolean, default: true)
- `type_presomption` (enum: FAIBLE, MOYENNE, FORTE, CONFIRMEE)
- `score_seuil` (decimal 0-99.99)
- `source_id` (integer)
- `version_protocole_id` (integer)
- `medicaments` (array)
- `examens` (array)
- `soins` (array)
- `medicaments_alternatifs` (array of IDs)

### Mettre à jour un assistant
```http
PUT /api/v1/referentiels/assistants-consultation/{id}
Content-Type: application/json
```

**Payload**: Identique à la création, mais tous les champs sont optionnels sauf `nom`.

### Activer/désactiver un assistant
```http
POST /api/v1/referentiels/assistants-consultation/{id}/toggle-actif
```

### Supprimer un assistant
```http
DELETE /api/v1/referentiels/assistants-consultation/{id}
```

Note: Suppression douce (soft delete), les données sont conservées avec `deleted_at`.

## Enums

### type_presomption
- `FAIBLE` - Présomption faible
- `MOYENNE` - Présomption moyenne (par défaut)
- `FORTE` - Présomption forte
- `CONFIRMEE` - Diagnostic confirmé

### voie_administration
- `ORALE` - Voie orale (par défaut)
- `IV` - Intraveineuse
- `IM` - Intramusculaire
- `SC` - Sous-cutanée
- `TOPICALE` - Application topique

### niveau_priorite
- `NORMAL` - Priorité normale (par défaut)
- `URGENT` - Urgent
- `TRES_URGENT` - Très urgent

## Relations chargées automatiquement

Le service charge automatiquement toutes les relations suivantes:
- `propositionHypotheses.pathologie`
- `propositionHypotheses.symptomes`
- `protocoles.sourceProtocole`
- `protocoles.versionProtocole`
- `protocoles.pathologie`
- `protocoles.prescriptions.prestation`
- `protocoles.examens.prestation`
- `protocoles.soins.prestation`
- `protocoles.medicamentsAlternatifs`
- `created_by`
- `updated_by`

## Transactions

Les opérations de création et mise à jour utilisent des transactions de base de données pour garantir la cohérence des données. En cas d'erreur, toutes les modifications sont annulées (rollback).

## Authentification

- Toutes les routes nécessitent une authentification (`auth:api` middleware)
- Le service enregistre automatiquement l'utilisateur qui crée/modifie (`created_by`, `updated_by`)

## Exemple d'utilisation dans le code

```php
use Asnec\Referentiels\App\Services\AssistantConsultationService;

// Injection du service
$service = app(AssistantConsultationService::class);

// Récupérer tous les assistants actifs
$assistants = $service->getActiveAssistantConsultations();

// Créer un nouvel assistant
$data = [
    'nom' => 'Assistant Test',
    'pathologie_id' => 1,
    'symptomes' => [
        ['symptome_id' => 1, 'poids' => 2.00]
    ]
];
$assistant = $service->createAssistantConsultation($data);

// Mettre à jour
$updateData = ['nom' => 'Nouveau nom'];
$assistant = $service->updateAssistantConsultation($updateData, $assistant->id);

// Activer/désactiver
$assistant = $service->toggleActif($assistant->id);

// Supprimer
$service->deleteAssistantConsultation($assistant->id);
```

## Gestion des erreurs

Toutes les méthodes du service lancent des exceptions en cas d'erreur. Le contrôleur les capture et renvoie une réponse JSON appropriée via `sendErrorResponse()`.

**Réponse d'erreur type**:
```json
{
  "status": "error",
  "message": "Message d'erreur détaillé",
  "error": "Exception message"
}
```

## Validation des données

La validation est gérée par les classes Request:
- Validation automatique avant l'exécution des méthodes du contrôleur
- Messages d'erreur personnalisés en français
- Retour des erreurs de validation en JSON

**Exemple de réponse de validation**:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "nom": ["Le nom de l'assistant de consultation est obligatoire"],
    "symptomes.0.poids": ["Le poids doit être au minimum 0"]
  }
}
```

## Migration

Les migrations nécessaires sont:
- `2025_10_05_180000_create_assistant_consultations_table.php`
- `2025_10_05_180001_create_proposition_hypotheses_table.php`
- `2025_10_05_180002_create_proposition_hypothese_symptome_table.php`
- `2025_10_05_180003_create_sources_protocole_table.php`
- `2025_10_05_180003_create_version_protocoles_table.php`
- `2025_10_05_181122_create_protocoles_table.php`
- `2025_10_05_181200_create_examen_protocole_table.php`
- `2025_10_05_181201_create_soin_protocole_table.php`
- `2025_10_05_181203_create_prescriptions_protocole_table.php`
- `2025_10_05_181247_create_alternatif_medicament_protocoles_table.php`

Exécuter les migrations:
```bash
php artisan migrate
```

