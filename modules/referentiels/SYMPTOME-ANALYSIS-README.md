# 🩺 Système d'Analyse des Symptômes - Guide Rapide

## 🎯 Objectif

Analyser automatiquement les symptômes saisis pour suggérer les pathologies probables avec leurs protocoles de traitement.

## 🚀 Utilisation rapide

### Endpoint API

```
POST /api/v1/symptomes/analyser
```

### Request

```json
{
    "symptomes_ids": [1, 2, 3, 5]
}
```

### Response

```json
{
    "success": true,
    "message": "Analyse des symptômes effectuée avec succès",
    "data": {
        "pathologies_suggerees": [
            {
                "pathologie": { "id": 1, "nom": "Paludisme" },
                "score": 9.15,
                "type_presomption": "FORTE",
                "protocole": {
                    "medicaments": [...],
                    "examens": [...],
                    "soins": [...]
                }
            }
        ]
    }
}
```

## 📂 Architecture

```
modules/referentiels/src/
├── App/
│   ├── Interfaces/
│   │   └── SymptomeAnalysisInterface.php
│   ├── Services/
│   │   └── SymptomeAnalysisService.php
│   ├── Requests/
│   │   └── AnalyseSymptomesRequest.php
│   └── Controllers/
│       └── SymptomeAnalysisController.php
```

## 🧮 Algorithme

**Score = Σ (Poids × Bonus_Importance)**

- ✅ Poids : Importance du symptôme
- ✅ Bonus : +0% à +45% selon l'ordre d'importance
- ❌ Si symptôme obligatoire manquant → Score = 0

**Résultats :** Top 5 pathologies avec score ≥ score_seuil

## 📖 Documentation complète

- **[API Documentation](./SYMPTOME-ANALYSIS-API.md)** - Documentation technique complète
- **[Exemples de code](./examples/SymptomeAnalysisExample.php)** - 6 exemples pratiques

## 🧪 Test rapide

### Via Curl

```bash
curl -X POST http://your-api.com/api/v1/symptomes/analyser \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"symptomes_ids": [1, 2, 3]}'
```

### Via PHP

```php
use Asnec\Referentiels\App\Services\SymptomeAnalysisService;

$service = app(SymptomeAnalysisService::class);
$resultats = $service->analyserSymptomes([1, 2, 3]);

foreach ($resultats as $resultat) {
    echo $resultat['pathologie']['nom'] . " : " . $resultat['score'] . "\n";
}
```

## 📊 Tables utilisées

| Table | Usage |
|-------|-------|
| `assistant_consultations` | Configuration des assistants |
| `proposition_hypotheses` | Hypothèses de pathologies |
| `proposition_hypothese_symptome` | Liaison symptômes-pathologies avec poids |
| `protocoles` | Protocoles de traitement |
| `prescriptions_protocole` | Médicaments |
| `examen_protocole` | Examens à prescrire |
| `soin_protocole` | Soins à réaliser |

## ⚙️ Configuration

### 1. Enregistrer le service (déjà fait)

Le service est automatiquement enregistré dans `ReferentielServiceProvider.php`.

### 2. Migrations

```bash
php artisan migrate
```

### 3. Routes

Route automatiquement chargée :
```php
POST /api/v1/symptomes/analyser
```

## 🔍 Exemple de données

### Créer une proposition d'hypothèse

```php
// 1. Créer un assistant consultation
$assistant = AssistantConsultation::create([
    'nom' => 'Assistant Paludisme',
    'actif' => true
]);

// 2. Créer une proposition hypothèse
$proposition = PropositionHypothese::create([
    'nom' => 'Paludisme Simple',
    'assistant_consultation_id' => $assistant->id,
    'pathologie_id' => 1,
    'score_seuil' => 2.50,
    'actif' => true
]);

// 3. Attacher des symptômes avec poids
$proposition->symptomes()->attach(1, [
    'poids' => 3.00,
    'presence_obligatoire' => true,
    'ordre_importance' => 1
]);
```

## 🎨 Cas d'usage

### 1. Interface de consultation

```javascript
// Frontend : Sélection des symptômes
const symptomesSelectionnes = [1, 2, 3, 5, 8];

// Appel API
const response = await analyserSymptomes(symptomesSelectionnes);

// Affichage des pathologies suggérées
afficherPathologies(response.data.pathologies_suggerees);
```

### 2. Aide à la décision

```php
$resultats = $service->analyserSymptomes($symptomesIds);

if ($resultats->isEmpty()) {
    // Aucun protocole automatique
    // → Consultation approfondie
} else {
    $meilleurMatch = $resultats->first();
    if ($meilleurMatch['score'] > $meilleurMatch['score_seuil'] * 2) {
        // Forte probabilité
        // → Appliquer protocole automatiquement
    }
}
```

### 3. Pré-remplissage d'ordonnance

```php
$pathologie = $resultats->first();
$protocole = $pathologie['protocole'];

// Pré-remplir l'ordonnance avec les médicaments du protocole
foreach ($protocole['medicaments'] as $med) {
    ajouterMedicamentOrdonnance($med);
}

// Suggérer les examens
foreach ($protocole['examens'] as $exam) {
    suggerExamen($exam);
}
```

## ⚠️ Points d'attention

### Performance
- ✅ Eager loading des relations
- ✅ Limite à 5 résultats max
- ⚡ Cache possible pour optimiser

### Précision
- Qualité des données = qualité des résultats
- Bien configurer les **poids** des symptômes
- Marquer les symptômes **obligatoires** pertinents
- Ajuster les **scores seuils**

### Sécurité
- 🔒 Authentification requise
- ✅ Validation des données entrantes
- 🛡️ Protection SQL injection

## 📈 Amélioration continue

### Ajustement des algorithmes

```php
// Dans SymptomeAnalysisService.php, ligne ~107
$scoreSymptome = (float) $pivot->poids;

// Ajuster la formule de bonus
$bonusImportance = (10 - $pivot->ordre_importance) * 0.05; // Modifier ce facteur
```

### Ajout de règles métier

```php
// Exemple : Facteur d'âge
if ($patientAge < 5) {
    $score *= 1.2; // +20% si enfant
}
```

## 🆘 Troubleshooting

### Aucune pathologie trouvée

- Vérifier que des `PropositionHypothese` actives existent
- Vérifier que les symptômes sont liés via `proposition_hypothese_symptome`
- Vérifier les `score_seuil` (peut-être trop élevés)

### Score toujours à 0

- Un symptôme obligatoire est probablement absent
- Vérifier les colonnes `presence_obligatoire`

### Erreur 422

- Validation échouée : vérifier le format du payload
- Les IDs de symptômes doivent exister dans la table `symptomes`

## 📞 Support

Pour toute question :
- 📖 Lire [SYMPTOME-ANALYSIS-API.md](./SYMPTOME-ANALYSIS-API.md)
- 💻 Consulter [SymptomeAnalysisExample.php](./examples/SymptomeAnalysisExample.php)
- 📧 Contacter l'équipe de développement

---

**Version :** 1.0.0  
**Dernière mise à jour :** 10 Octobre 2025

