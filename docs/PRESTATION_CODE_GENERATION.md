# Génération Automatique des Codes Prestations

## Vue d'ensemble

Ce document décrit la fonctionnalité de génération automatique des codes prestations lors de la création d'articles et de services dans le système ASNEC.

## Problème résolu

Avant cette implémentation, lors de la création d'articles et de services, les prestations associées étaient créées sans codes automatiques, ce qui rendait difficile leur identification et leur gestion.

## Solution implémentée

### 1. Modèle Prestation

Le modèle `Prestation` a été modifié pour inclure la génération automatique de codes :

```php
protected static function boot()
{
    parent::boot();
    
    static::creating(function ($model) {
        $model->code_prestation = self::generateSystemCode();
    });
}

public static function generateSystemCode()
{
    $prefix = 'PREST';
    $lastPrestation = self::withTrashed()->orderBy('id', 'desc')->first();
    $nextNumber = $lastPrestation ? $lastPrestation->id + 1 : 1;
    
    return $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
}
```

### 2. Migration de base de données

Une migration a été créée pour ajouter le champ `code_prestation` à la table `prestations` :

```php
Schema::table('prestations', function (Blueprint $table) {
    $table->string('code_prestation')->unique()->nullable()->after('id');
});
```

### 3. Services mis à jour

#### ArticleService
- Crée automatiquement une prestation avec le type 'ARTICLE'
- Le tag par défaut est 'ARTICLE' (peut être personnalisé)
- Génère automatiquement le code prestation

#### ServiceService
- Crée automatiquement une prestation avec le type 'SERVICE'
- Le tag par défaut est 'PRESTATION' (peut être personnalisé)
- Génère automatiquement le code prestation

## Format des codes

- **Préfixe** : `PREST`
- **Numéro séquentiel** : 6 chiffres avec zéros de remplissage
- **Exemple** : `PREST000001`, `PREST000002`, etc.

## Utilisation

### Création d'un article

```php
$articleService = new ArticleService();
$articleData = [
    'designation' => 'Paracétamol 500mg',
    'description' => 'Antidouleur et antipyrétique',
    'categories_bien_service_id' => $categoryId,
    'destine_vente' => true,
    'perissable' => false,
    'stock_minimum' => 50,
    'is_active' => true,
    'tag' => 'MEDICAMENT' // Optionnel, défaut: 'ARTICLE'
];

$article = $articleService->createArticle($articleData);
// $article->prestation->code_prestation contient le code généré
```

### Création d'un service

```php
$serviceService = new ServiceService();
$serviceData = [
    'designation' => 'Consultation générale',
    'description' => 'Consultation médicale générale',
    'categories_bien_service_id' => $categoryId,
    'destine_vente' => true,
    'is_free' => false,
    'is_active' => true,
    'tag' => 'CONSULTATION' // Optionnel, défaut: 'PRESTATION'
];

$service = $serviceService->createService($serviceData);
// $service->prestation->code_prestation contient le code généré
```

## Tests

Des tests unitaires et de fonctionnalité ont été créés pour valider le comportement :

- `tests/Unit/PrestationCodeGenerationTest.php` : Tests unitaires pour la génération de codes
- `tests/Feature/ArticleAndServiceCreationTest.php` : Tests d'intégration pour la création d'articles et services

## Script de démonstration

Un script de démonstration est disponible dans `scripts/demo_prestation_code_generation.php` qui montre comment utiliser cette fonctionnalité.

## Migration

Pour appliquer les changements de base de données :

```bash
php artisan migrate
```

## Avantages

1. **Identification unique** : Chaque prestation a un code unique et séquentiel
2. **Automatisation** : Pas besoin de gérer manuellement les codes
3. **Cohérence** : Format uniforme pour toutes les prestations
4. **Traçabilité** : Facilite le suivi et la gestion des prestations
5. **Intégration** : Fonctionne automatiquement avec les services existants

## Notes importantes

- Les codes sont générés automatiquement lors de la création
- Le format est `PREST` + numéro séquentiel sur 6 chiffres
- Les codes sont uniques dans la base de données
- La génération prend en compte les enregistrements supprimés (soft deletes)
- Les tags peuvent être personnalisés lors de la création
