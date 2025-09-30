# 📋 GUIDE COMPLET : CRÉATION DE CRUD EXAMENS

## 🎯 MISSION
Implémenter un CRUD complet pour les examens médicaux en suivant une architecture modulaire robuste, avec gestion des relations complexes et validation métier stricte.

## 🏗️ ARCHITECTURE GÉNÉRALE

### Backend (Laravel)
```
modules/referentiels/src/
├── App/
│   ├── Models/           # Modèles Eloquent avec relations
│   ├── Http/
│   │   ├── Controllers/  # Contrôleurs API
│   │   └── Request/      # Validation des requêtes
│   └── Services/         # Logique métier complexe
├── database/
│   └── migrations/       # Structure de base de données
└── routes/               # Routes API
```

### Frontend (Nuxt.js)
```
app/referentiels/
├── pages/referentiels/examens/
│   ├── index.vue         # Liste des examens
│   ├── create.vue        # Création d'examen
│   ├── view-[id].vue     # Vue détail
│   └── edit-[id].vue     # Modification
├── stores/examen.ts      # Gestion d'état Pinia
└── utils/models/examen.ts # Types TypeScript
```

## 📊 STRUCTURE DE DONNÉES COMPLEXE

### Tables Principales
1. **examens** (table centrale)
   - Relation 1:1 avec `prestations`
   - Relation 1:N avec `conditions_preanalytiques`
   - Relation N:N avec `parametres_analyse`

2. **parametres_analyse** (paramètres d'analyse)
   - Relation 1:1 avec `parametres_configuration`
   - Relation 1:N avec `valeurs_reference`
   - Relation 1:N avec `valeurs_critiques`
   - Relation 1:N avec `regles_interpretation`
   - Relation 1:N avec `modeles_commentaires`

3. **Relations pivot** complexes
   - `examen_parametres` avec métadonnées (ordre, obligations, etc.)

### Types d'Examens et Contraintes
- **Simple** : `groupe_id` DOIT être NULL
- **Composite** : Peut avoir des groupes de paramètres
- **Numérique** : `format_saisie` DOIT être `input_number`

## 🔄 PROCÉDURE DE DÉVELOPPEMENT

### Phase 1 : Planification
```markdown
1. Analyser les besoins métier spécifiques
2. Définir les contraintes de validation
3. Concevoir le schéma de base de données
4. Planifier l'ordre des migrations (dépendances)
```

### Phase 2 : Backend (Laravel)
```markdown
1. Créer les migrations dans l'ordre de dépendance :
   - Tables de référence d'abord (types_resultats, methode_analyses)
   - Tables principales (examens, parametres_analyse)
   - Tables de liaison et détails

2. Développer les modèles Eloquent :
   - Relations bidirectionnelles correctes
   - Casts pour les types de données
   - Scopes pour les requêtes courantes
   - Mutators/Accessors pour la logique métier

3. Implémenter les Request de validation :
   - Validation des données simples
   - Validation des relations (exists)
   - Validation des contraintes métier
   - Messages d'erreur explicites

4. Créer le Service métier :
   - Transactions pour les opérations complexes
   - Validation des règles métier
   - Gestion des relations multiples
   - Logs détaillés pour le débogage

5. Développer le Contrôleur API :
   - Endpoints CRUD standard
   - Chargement eager des relations
   - Gestion d'erreurs robuste
```

### Phase 3 : Frontend (Nuxt.js)
```markdown
1. Définir les types TypeScript :
   - Interfaces pour tous les modèles
   - Types pour les payloads
   - Énumérations pour les constantes

2. Créer le store Pinia :
   - Actions CRUD complètes
   - Gestion d'état réactive
   - Cache intelligent

3. Développer les composants Vue :
   - Formulaires avec validation
   - Vues de liste avec filtres
   - Vues détail avec onglets
   - Gestion des erreurs utilisateur
```

## 🛠️ BONNES PRATIQUES IDENTIFIÉES

### Gestion des Erreurs
```typescript
// Frontend : Validation de type pour les toasts
let description = 'Erreur par défaut'
if (error.data?.msg && typeof error.data.msg === 'string') {
    description = error.data.msg
} else if (error.message && typeof error.message === 'object') {
    description = JSON.stringify(error.message)
}
```

### Convention de Nommage
```markdown
⚠️ ATTENTION : Différence Backend/Frontend
- Backend Laravel : snake_case (conditions_preanalytiques)
- Frontend Vue : Utiliser snake_case pour les relations API
- Ne pas convertir automatiquement en camelCase
```

### Validation des Relations
```php
// Backend : Validation avec exists sur la bonne table
'examen.categorie_examen_id' => 'required|integer|exists:categorie_examens,id',
'prestation.categorie_bien_service_id' => 'required|integer|exists:categories_bien_services,id',
```

### Chargement des Relations
```php
// Service : Charger toutes les relations nécessaires
return Examen::with([
    'prestation',
    'categorieExamen',
    'parametres.typeResultat',
    'parametres.methodeAnalyse',
    'parametres.configuration',
    'parametres.valeursReference',
    'parametres.valeursCritiques',
    'parametres.reglesInterpretation',
    'parametres.modelesCommentaires',
    'conditionsPreanalytiques',
    'modelesCommentaires',        // Relations directes
    'reglesInterpretation',       // Relations directes
    'createdBy',
    'updatedBy'
])->findOrFail($id);
```

## 🔍 DÉBOGAGE ET RÉSOLUTION DE PROBLÈMES

### Problèmes Courants Rencontrés

1. **Erreur "Table not found"**
   - ✅ Vérifier l'ordre des migrations
   - ✅ Contrôler les noms de tables exact (pluriel/singulier)
   - ✅ Vider le cache Laravel : `php artisan cache:clear`

2. **Erreur "Unknown column 'id_methode'"**
   - ✅ Vérifier les clés primaires dans les modèles
   - ✅ Contrôler les relations (foreign keys)
   - ✅ Corriger les `protected $primaryKey`

3. **Relations non chargées**
   - ✅ Ajouter les relations dans le `with()`
   - ✅ Utiliser `load()` si nécessaire
   - ✅ Vérifier la convention de nommage

4. **Données présentes en base mais pas en frontend**
   - ✅ Vérifier les logs backend ET frontend
   - ✅ Contrôler la sérialisation JSON
   - ✅ Adapter les noms de propriétés (snake_case vs camelCase)

### Stratégie de Débogage
```markdown
1. Ajouter des logs détaillés temporaires
2. Vérifier chaque étape : création → base → API → frontend
3. Tester avec des données simples d'abord
4. Valider les types de données à chaque niveau
5. Nettoyer les logs après résolution
```

## 📝 TEMPLATE DE CRÉATION

### 1. Migration Template
```php
Schema::create('ma_table', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('parent_id');
    $table->string('code', 20)->unique();
    $table->string('libelle', 200);
    $table->boolean('actif')->default(true);
    $table->timestamps();
    $table->softDeletes();

    // Foreign keys
    $table->foreign('parent_id')->references('id')->on('parent_table');

    // Indexes
    $table->index(['actif', 'code']);
});
```

### 2. Service Template
```php
public function createComplexEntity(array $data): Model
{
    return DB::transaction(function () use ($data) {
        \Log::info('🚀 Début création entité', ['data' => $data]);

        // 1. Créer l'entité principale
        $entity = $this->createMainEntity($data);

        // 2. Créer les relations
        foreach ($data['relations'] as $relationData) {
            $this->createRelation($entity, $relationData);
        }

        return $this->getEntityById($entity->id);
    });
}
```

### 3. Vue Template
```vue
<template>
  <div class="space-y-6">
    <!-- Onglets -->
    <div class="border-b">
      <nav class="-mb-px flex space-x-8">
        <button @click="activeTab = 'general'">Général</button>
        <button @click="activeTab = 'relations'">Relations</button>
      </nav>
    </div>

    <!-- Contenu -->
    <div v-if="activeTab === 'general'">
      <!-- Utiliser snake_case pour les relations API -->
      <div v-if="entity.ma_relation && entity.ma_relation.length > 0">
        <!-- Contenu -->
      </div>
    </div>
  </div>
</template>
```

## 🎯 CHECKLIST DE VALIDATION

### Backend
- [ ] Migrations dans le bon ordre
- [ ] Modèles avec relations correctes
- [ ] Validation des contraintes métier
- [ ] Service avec transactions
- [ ] Tests des endpoints API

### Frontend
- [ ] Types TypeScript définis
- [ ] Store Pinia fonctionnel
- [ ] Formulaires avec validation
- [ ] Vues avec gestion d'erreurs
- [ ] Navigation cohérente

### Intégration
- [ ] Données créées en base
- [ ] API retourne les bonnes relations
- [ ] Frontend affiche toutes les données
- [ ] Gestion d'erreurs complète
- [ ] Performance acceptable

## 💡 AMÉLIORATIONS FUTURES

1. **Internationalisation** des messages d'erreur
2. **Validation côté client** en temps réel
3. **Cache intelligent** des relations
4. **Tests automatisés** complets
5. **Documentation API** avec Swagger

---

> **Note** : Ce guide est basé sur l'expérience de développement du CRUD examens et documente les solutions aux problèmes réels rencontrés. Adaptez selon vos besoins spécifiques.