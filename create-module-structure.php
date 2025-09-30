<?php

/**
 * Script de création de structure de module ASNEC (Structure, Provider, Routes uniquement)
 * Usage: php create-module-structure.php nomdumodule
 */

if ($argc !== 2) {
    echo "Usage: php create-module-structure.php nomdumodule\n";
    exit(1);
}

$moduleName = $argv[1];
$moduleNameStudly = ucwords(str_replace(['-', '_'], ' ', $moduleName));
$moduleNameStudly = str_replace(' ', '', $moduleNameStudly);
$moduleNameLower = strtolower($moduleName);
$moduleNamePlural = $moduleNameLower . 's'; // Simple pluralisation

echo "Création de la structure du module: {$moduleNameStudly}\n";

// Créer la structure de dossiers
$basePath = __DIR__ . "/modules/{$moduleNameLower}";
$srcPath = "{$basePath}/src";

$directories = [
    $basePath,
    $srcPath,
    "{$srcPath}/App",
    "{$srcPath}/App/Http",
    "{$srcPath}/App/Http/Controllers",
    "{$srcPath}/App/Http/Controllers/identification",
    "{$srcPath}/App/Http/Interfaces",
    "{$srcPath}/App/Http/Middleware",
    "{$srcPath}/App/Http/Request",
    "{$srcPath}/App/Http/Services",
    "{$srcPath}/App/Models",
    "{$srcPath}/database",
    "{$srcPath}/database/factories",
    "{$srcPath}/database/migrations",
    "{$srcPath}/database/seeders",
    "{$srcPath}/routes",
    "{$basePath}/vendor",
    "{$basePath}/vendor/composer"
];

// Créer tous les dossiers
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "Dossier créé: {$dir}\n";
    } else {
        echo "Dossier existe déjà: {$dir}\n";
    }
}

// 1. Routes API
$routesContent = "<?php

use Illuminate\\Support\\Facades\\Route;

/*
|--------------------------------------------------------------------------
| API Routes pour le module {$moduleNameStudly}
|--------------------------------------------------------------------------
|
| Ici vous pouvez enregistrer les routes API pour votre module.
| Ces routes sont chargées par le ServiceProvider et sont automatiquement
| assignées au middleware \"api\" group.
|
*/

Route::prefix(\"api/v1/{$moduleNamePlural}\")->middleware(['cors'])->group(function(){

    Route::middleware([\"auth:api\", \"check.token.expiration\"])->group(function(){
        // Définir vos routes ici
        // Exemple:
        // Route::get(\"/\", [Controller::class, \"index\"]);
        // Route::get(\"/{id}\", [Controller::class, \"show\"]);
        // Route::post(\"/\", [Controller::class, \"store\"]);
        // Route::put(\"/{id}\", [Controller::class, \"update\"]);
        // Route::delete(\"/{id}\", [Controller::class, \"destroy\"]);
    });
});
";

// 2. ServiceProvider
$serviceProviderContent = "<?php

namespace Asnec\\{$moduleNameStudly};

use Illuminate\\Support\\ServiceProvider;

class {$moduleNameStudly}ServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Charger les routes du module
        \$this->loadRoutesFrom(__DIR__.\"/routes/api.php\");

        // Charger les migrations du module
        \$this->loadMigrationsFrom(__DIR__.\"/database/migrations\");

        // Vous pouvez également enregistrer des services ici
        // \$this->app->singleton(SomeService::class, function (\$app) {
        //     return new SomeService();
        // });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publier les ressources si nécessaire
        // \$this->publishes([
        //     __DIR__.'/config/{$moduleNameLower}.php' => config_path('{$moduleNameLower}.php'),
        // ], '{$moduleNameLower}-config');

        // Enregistrer les middlewares si nécessaire
        // \$router = \$this->app['router'];
        // \$router->aliasMiddleware('{$moduleNameLower}', YourMiddleware::class);
    }
}
";

// 3. README pour le module
$readmeContent = "# Module {$moduleNameStudly}

## Description
Description du module {$moduleNameStudly}.

## Installation
Le module est automatiquement chargé via le ServiceProvider.

## Structure
```
{$moduleNameLower}/
├── src/
│   ├── App/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   ├── Interfaces/
│   │   │   ├── Middleware/
│   │   │   ├── Request/
│   │   │   └── Services/
│   │   └── Models/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   └── api.php
│   └── {$moduleNameStudly}ServiceProvider.php
└── vendor/
```

## Routes
Les routes sont définies dans `src/routes/api.php` avec le préfixe `/api/v1/{$moduleNamePlural}`.

## Développement
1. Créez vos contrôleurs dans `src/App/Http/Controllers/`
2. Créez vos modèles dans `src/App/Models/`
3. Définissez vos routes dans `src/routes/api.php`
4. Créez vos migrations dans `src/database/migrations/`
";

// Écrire les fichiers
$files = [
    "{$srcPath}/routes/api.php" => $routesContent,
    "{$srcPath}/{$moduleNameStudly}ServiceProvider.php" => $serviceProviderContent,
    "{$basePath}/README.md" => $readmeContent,
];

foreach ($files as $filePath => $content) {
    file_put_contents($filePath, $content);
    echo "Fichier créé: {$filePath}\n";
}

// Ajouter automatiquement dans composer.json
echo "\nMise à jour de composer.json...\n";
$composerJsonPath = __DIR__ . '/composer.json';
$composerData = json_decode(file_get_contents($composerJsonPath), true);

// Ajouter les namespaces dans autoload
$namespaceAdded = false;

if (!isset($composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\"])) {
    $composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\"] = "modules/{$moduleNameLower}/src/";
    echo "Namespace principal ajouté: Asnec\\{$moduleNameStudly}\\\n";
    $namespaceAdded = true;
}

if (!isset($composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Seeders\\"])) {
    $composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Seeders\\"] = "modules/{$moduleNameLower}/src/database/seeders/";
    echo "Namespace Seeders ajouté: Asnec\\{$moduleNameStudly}\\Database\\Seeders\\\n";
    $namespaceAdded = true;
}

if (!isset($composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Factories\\"])) {
    $composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Factories\\"] = "modules/{$moduleNameLower}/src/database/factories/";
    echo "Namespace Factories ajouté: Asnec\\{$moduleNameStudly}\\Database\\Factories\\\n";
    $namespaceAdded = true;
}

// Ajouter dans autoload-dev
if (!isset($composerData['autoload-dev']['psr-4']["Asnec\\{$moduleNameStudly}\\"])) {
    $composerData['autoload-dev']['psr-4']["Asnec\\{$moduleNameStudly}\\"] = "modules/{$moduleNameLower}/src/";
    echo "Namespace dev ajouté: Asnec\\{$moduleNameStudly}\\\n";
    $namespaceAdded = true;
}

// Sauvegarder composer.json seulement si des changements ont été faits
if ($namespaceAdded) {
    file_put_contents($composerJsonPath, json_encode($composerData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "composer.json mis à jour\n";
} else {
    echo "Aucune modification nécessaire dans composer.json\n";
}

// Ajouter dans bootstrap/providers.php
echo "\nMise à jour de bootstrap/providers.php...\n";
$providersPath = __DIR__ . '/bootstrap/providers.php';
$providersContent = file_get_contents($providersPath);

$serviceProviderClass = "\\Asnec\\{$moduleNameStudly}\\{$moduleNameStudly}ServiceProvider::class";

// Vérifier si le provider n'est pas déjà présent
if (strpos($providersContent, $serviceProviderClass) === false) {
    // Trouver la position du dernier provider et ajouter le nouveau
    $lastProviderPos = strrpos($providersContent, '::class,');
    if ($lastProviderPos !== false) {
        $insertPos = strpos($providersContent, "\n", $lastProviderPos);
        if ($insertPos !== false) {
            $newProvidersContent = substr($providersContent, 0, $insertPos) .
                                 "\n    {$serviceProviderClass}," .
                                 substr($providersContent, $insertPos);

            file_put_contents($providersPath, $newProvidersContent);
            echo "ServiceProvider ajouté dans bootstrap/providers.php\n";
        }
    }
} else {
    echo "ServiceProvider déjà présent dans bootstrap/providers.php\n";
}

// Exécuter composer dump-autoload automatiquement
if ($namespaceAdded) {
    echo "\nExécution de composer dump-autoload...\n";
    exec('composer dump-autoload 2>&1', $output, $returnCode);
    if ($returnCode === 0) {
        echo "Autoloader regénéré avec succès\n";
    } else {
        echo "Erreur lors de la regénération de l'autoloader:\n";
        echo implode("\n", $output) . "\n";
    }
}

echo "\n";
echo "========================================\n";
echo "Structure du module '{$moduleNameStudly}' créée avec succès!\n";
echo "========================================\n";
echo "\n";
echo "Fichiers créés:\n";
echo "- ServiceProvider: {$moduleNameStudly}ServiceProvider\n";
echo "- Routes: src/routes/api.php\n";
echo "- Documentation: README.md\n";
echo "\n";
echo "Structure de dossiers créée:\n";
echo "- Controllers: src/App/Http/Controllers/\n";
echo "- Models: src/App/Models/\n";
echo "- Requests: src/App/Http/Request/\n";
echo "- Services: src/App/Http/Services/\n";
echo "- Interfaces: src/App/Http/Interfaces/\n";
echo "- Middleware: src/App/Http/Middleware/\n";
echo "- Migrations: src/database/migrations/\n";
echo "- Factories: src/database/factories/\n";
echo "- Seeders: src/database/seeders/\n";
echo "\n";
echo "Configuration automatique effectuée:\n";
echo "✅ Namespaces ajoutés dans composer.json\n";
echo "✅ ServiceProvider ajouté dans bootstrap/providers.php\n";
if ($namespaceAdded) {
    echo "✅ Autoloader regénéré\n";
}
echo "\n";
echo "Prochaines étapes:\n";
echo "1. Créez vos contrôleurs dans src/App/Http/Controllers/\n";
echo "2. Créez vos modèles dans src/App/Models/\n";
echo "3. Définissez vos routes dans src/routes/api.php\n";
echo "4. Créez vos migrations dans src/database/migrations/\n";
echo "5. Testez vos routes: /api/v1/{$moduleNamePlural}\n";
echo "\n";