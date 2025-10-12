# API d'Analyse des Symptômes

## 📋 Vue d'ensemble

Cette API permet d'analyser les symptômes saisis pour un patient et de suggérer automatiquement les pathologies les plus probables avec leurs protocoles de traitement complets (médicaments, examens, soins).

## 🎯 Objectif

L'objectif est d'aider les professionnels de santé à :
- Identifier rapidement les pathologies probables en fonction des symptômes observés
- Obtenir immédiatement les protocoles de traitement recommandés
- Améliorer la qualité et la rapidité du diagnostic

## 🏗️ Architecture

### Composants créés

```
modules/referentiels/src/
├── App/
│   ├── Interfaces/
│   │   └── SymptomeAnalysisInterface.php          # Interface du service
│   ├── Services/
│   │   └── SymptomeAnalysisService.php            # Logique métier d'analyse
│   ├── Requests/
│   │   └── AnalyseSymptomesRequest.php            # Validation des données
│   └── Controllers/
│       └── SymptomeAnalysisController.php         # Contrôleur API
├── ReferentielServiceProvider.php                 # Enregistrement du service
└── routes/
    └── api.php                                     # Route POST /symptomes/analyser
```

## 🧮 Algorithme de Scoring

### Principe

Le système calcule un score de correspondance pour chaque `PropositionHypothese` active dans la base de données en fonction des symptômes saisis.

### Formule de calcul

Pour chaque symptôme présent dans la proposition ET saisi par l'utilisateur :

```
Score_symptome = Poids × (1 + max(0, (10 - ordre_importance) × 0.05))
```

**Où :**
- `Poids` : Valeur du champ `poids` dans `proposition_hypothese_symptome`
- `ordre_importance` : Rang du symptôme (1 = le plus important)

**Bonus d'importance :**
- Ordre 1 : +45% du poids
- Ordre 2 : +40% du poids
- Ordre 5 : +25% du poids
- Ordre 10 : 0% de bonus

### Règles de validation

1. **Présence obligatoire** : Si un symptôme marqué `presence_obligatoire = true` est absent, le score de la pathologie = 0 (éliminée)

2. **Score seuil** : Seules les pathologies atteignant ou dépassant leur `score_seuil` sont retournées

3. **Limite de résultats** : Maximum 5 pathologies retournées, triées par score décroissant

### Exemple de calcul

**Scénario :**
- Proposition : Paludisme
- Score seuil : 2.50
- Symptômes de la proposition :
  - Fièvre (poids: 3.00, ordre: 1, obligatoire: true)
  - Céphalées (poids: 1.50, ordre: 2, obligatoire: false)
  - Frissons (poids: 2.00, ordre: 3, obligatoire: false)

**Patient présente :**
- Fièvre ✅
- Céphalées ✅
- Frissons ✅

**Calcul :**
```
Score_fièvre = 3.00 × (1 + (10-1) × 0.05) = 3.00 × 1.45 = 4.35
Score_céphalées = 1.50 × (1 + (10-2) × 0.05) = 1.50 × 1.40 = 2.10
Score_frissons = 2.00 × (1 + (10-3) × 0.05) = 2.00 × 1.35 = 2.70

Score_total = 4.35 + 2.10 + 2.70 = 9.15
```

**Résultat : 9.15 ≥ 2.50** ✅ **Pathologie retenue**

## 🔌 Utilisation de l'API

### Endpoint

```
POST /api/v1/symptomes/analyser
```

### Authentification

Requiert un token Bearer valide.

### Headers

```http
Content-Type: application/json
Authorization: Bearer {token}
```

### Request Body

```json
{
    "symptomes_ids": [1, 2, 3, 5, 8]
}
```

| Champ | Type | Requis | Description |
|-------|------|--------|-------------|
| `symptomes_ids` | array | ✅ | Tableau d'IDs des symptômes observés (min 1) |
| `symptomes_ids.*` | integer | ✅ | ID d'un symptôme existant dans la table `symptomes` |

### Response Success (200)

```json
{
    "success": true,
    "message": "Analyse des symptômes effectuée avec succès",
    "data": {
        "symptomes_analyses": [1, 2, 3, 5, 8],
        "nombre_symptomes": 5,
        "pathologies_suggerees": [
            {
                "proposition_hypothese_id": 1,
                "assistant_consultation_id": 1,
                "assistant_consultation_nom": "Assistant Paludisme Complet",
                "pathologie": {
                    "id": 1,
                    "nom": "Paludisme",
                    "code": "PAL001"
                },
                "score": 9.15,
                "score_seuil": 2.50,
                "score_atteint": true,
                "type_presomption": "MOYENNE",
                "pourcentage_correspondance": 100.00,
                "symptomes_correspondants": [
                    {
                        "id": 1,
                        "nom": "Fièvre",
                        "poids": 3.00,
                        "ordre_importance": 1,
                        "commentaire": "Fièvre supérieure à 38.5°C"
                    },
                    {
                        "id": 2,
                        "nom": "Céphalées",
                        "poids": 1.50,
                        "ordre_importance": 2,
                        "commentaire": "Céphalées intenses"
                    },
                    {
                        "id": 3,
                        "nom": "Frissons",
                        "poids": 2.00,
                        "ordre_importance": 3,
                        "commentaire": "Frissons caractéristiques"
                    }
                ],
                "symptomes_manquants": [],
                "presence_obligatoire_respectee": true,
                "protocole": {
                    "id": 1,
                    "nom": "Protocole Paludisme",
                    "source": {
                        "id": 1,
                        "nom": "OMS",
                        "code": "OMS"
                    },
                    "version": {
                        "id": 1,
                        "nom": "Version 2024",
                        "code": "V2024"
                    },
                    "medicaments": [
                        {
                            "prestation_id": 10,
                            "prestation_nom": "Artéméther-Luméfantrine",
                            "posologie": "4 comprimés en 1 prise, puis 4 comprimés après 8h",
                            "duree_jours": 3,
                            "voie_administration": "ORALE",
                            "condition_prescription": "Si poids supérieur à 35kg"
                        }
                    ],
                    "examens": [
                        {
                            "prestation_id": 20,
                            "prestation_nom": "Test de diagnostic rapide (TDR) Paludisme",
                            "renseignements_cliniques": "Fièvre intermittente depuis 3 jours",
                            "indication": "Confirmation du diagnostic de paludisme",
                            "niveau_priorite": "URGENT",
                            "ordre": 1
                        }
                    ],
                    "soins": [
                        {
                            "prestation_id": 30,
                            "prestation_nom": "Surveillance température",
                            "instruction_specifique": "Prendre la température toutes les 4 heures",
                            "frequence_par_jour": 6,
                            "duree_jours": 3,
                            "niveau_priorite": "NORMAL",
                            "ordre": 1
                        }
                    ],
                    "medicaments_alternatifs": [
                        {
                            "prestation_id": 15,
                            "prestation_nom": "Quinine"
                        }
                    ]
                },
                "statistiques": {
                    "total_symptomes_proposition": 3,
                    "symptomes_correspondants": 3,
                    "symptomes_manquants": 0
                }
            }
        ],
        "nombre_pathologies_trouvees": 5
    },
    "meta": {
        "timestamp": "2025-10-10T14:30:45+00:00",
        "algorithme": "Scoring avancé avec poids, ordre d'importance et présence obligatoire",
        "limite_resultats": 5
    }
}
```

### Response - Aucune pathologie trouvée (200)

```json
{
    "success": true,
    "message": "Aucune pathologie ne correspond aux symptômes saisis",
    "data": {
        "symptomes_analyses": [99],
        "nombre_symptomes": 1,
        "pathologies_suggerees": [],
        "nombre_pathologies_trouvees": 0
    },
    "meta": {
        "timestamp": "2025-10-10T14:30:45+00:00",
        "algorithme": "Scoring avancé avec poids, ordre d'importance et présence obligatoire",
        "limite_resultats": 5
    }
}
```

### Response - Erreur de validation (422)

```json
{
    "success": false,
    "message": "Erreur de validation",
    "errors": {
        "symptomes_ids": [
            "La liste des symptômes est obligatoire"
        ]
    }
}
```

### Response - Erreur serveur (500)

```json
{
    "success": false,
    "message": "Une erreur est survenue lors de l'analyse des symptômes",
    "error": "Message d'erreur détaillé (en mode debug)"
}
```

## 📊 Structure des données

### Types de présomption

| Valeur | Description |
|--------|-------------|
| `FAIBLE` | Correspondance faible avec les symptômes |
| `MOYENNE` | Correspondance moyenne |
| `FORTE` | Forte correspondance |
| `CONFIRMEE` | Diagnostic confirmé |

### Niveaux de priorité

| Valeur | Description |
|--------|-------------|
| `NORMAL` | Priorité normale |
| `URGENT` | Priorité urgente |
| `TRES_URGENT` | Priorité très urgente |

### Voies d'administration

| Valeur | Description |
|--------|-------------|
| `ORALE` | Par voie orale |
| `IV` | Intraveineuse |
| `IM` | Intramusculaire |
| `SC` | Sous-cutanée |
| `TOPICALE` | Application topique |

## 🔍 Exemples d'utilisation

### Exemple 1 : Curl

```bash
curl -X POST https://api.example.com/api/v1/symptomes/analyser \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "symptomes_ids": [1, 2, 3]
  }'
```

### Exemple 2 : JavaScript (Fetch)

```javascript
const analyserSymptomes = async (symptomesIds) => {
  const response = await fetch('/api/v1/symptomes/analyser', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`
    },
    body: JSON.stringify({
      symptomes_ids: symptomesIds
    })
  });
  
  return await response.json();
};

// Utilisation
const resultats = await analyserSymptomes([1, 2, 3, 5, 8]);
console.log(resultats.data.pathologies_suggerees);
```

### Exemple 3 : PHP (Guzzle)

```php
use GuzzleHttp\Client;

$client = new Client([
    'base_uri' => 'https://api.example.com',
    'headers' => [
        'Authorization' => 'Bearer ' . $token,
        'Content-Type' => 'application/json',
    ]
]);

$response = $client->post('/api/v1/symptomes/analyser', [
    'json' => [
        'symptomes_ids' => [1, 2, 3, 5, 8]
    ]
]);

$data = json_decode($response->getBody(), true);
$pathologies = $data['data']['pathologies_suggerees'];
```

## 🧪 Tests

### Test unitaire du service

```php
use Tests\TestCase;
use Asnec\Referentiels\App\Services\SymptomeAnalysisService;

class SymptomeAnalysisServiceTest extends TestCase
{
    public function test_analyser_symptomes_retourne_pathologies()
    {
        $service = app(SymptomeAnalysisService::class);
        
        $resultats = $service->analyserSymptomes([1, 2, 3]);
        
        $this->assertNotEmpty($resultats);
        $this->assertLessThanOrEqual(5, $resultats->count());
        $this->assertArrayHasKey('score', $resultats->first());
    }
}
```

### Test d'intégration de l'API

```php
use Tests\TestCase;

class SymptomeAnalysisApiTest extends TestCase
{
    public function test_analyser_symptomes_endpoint()
    {
        $response = $this->postJson('/api/v1/symptomes/analyser', [
            'symptomes_ids' => [1, 2, 3]
        ]);
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'message',
                     'data' => [
                         'symptomes_analyses',
                         'pathologies_suggerees',
                     ]
                 ]);
    }
}
```

## 📝 Notes techniques

### Performance

- L'algorithme parcourt toutes les `PropositionHypothese` actives
- Utilise le eager loading pour optimiser les requêtes
- Limite automatique à 5 résultats pour une réponse rapide

### Logs

Le service génère des logs détaillés :
- Niveau INFO : Début/fin d'analyse, nombre de résultats
- Niveau ERROR : Erreurs lors de l'analyse

```php
Log::info('Début de l\'analyse des symptômes', ['symptomes' => $symptomesIds]);
Log::error('Erreur lors de l\'analyse', ['message' => $e->getMessage()]);
```

### Extensibilité

Le service peut être étendu pour :
- Ajouter des facteurs de pondération supplémentaires
- Implémenter des règles métier spécifiques
- Intégrer avec des systèmes d'IA/ML

## 🔐 Sécurité

- Authentification requise via middleware Laravel Passport
- Validation stricte des données entrantes
- Protection contre les injections SQL via Eloquent ORM
- Limitation du nombre de résultats retournés

## 🚀 Déploiement

### Prérequis

1. Avoir exécuté les migrations de la base de données
2. Avoir enregistré le ServiceProvider dans `config/app.php`
3. Avoir des données dans les tables :
   - `assistant_consultations`
   - `proposition_hypotheses`
   - `proposition_hypothese_symptome`
   - `pathologies`
   - `symptomes`
   - `protocoles`

### Commandes

```bash
# Exécuter les migrations
php artisan migrate

# Vérifier les routes
php artisan route:list | grep symptomes

# Clear cache
php artisan config:clear
php artisan route:clear
```

## 📚 Références

- [Documentation Laravel](https://laravel.com/docs)
- [Service Container](https://laravel.com/docs/container)
- [Validation](https://laravel.com/docs/validation)
- [Eloquent ORM](https://laravel.com/docs/eloquent)

## 👥 Support

Pour toute question ou problème, contactez l'équipe de développement.

---

**Version:** 1.0.0  
**Date:** 10 Octobre 2025  
**Auteur:** ASNEC Development Team

