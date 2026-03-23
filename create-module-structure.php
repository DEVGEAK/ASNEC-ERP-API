<?php

/**
 * Script de création de structure de module ASNEC
 * Usage: php create-module-structure.php nomdumodule
 *
 * Structure générée :
 *   modules/{nom}/src/
 *   ├── App/
 *   │   ├── Http/
 *   │   │   ├── Controllers/
 *   │   │   ├── Request/
 *   │   │   └── Resources/
 *   │   ├── Interfaces/
 *   │   ├── Models/
 *   │   └── Services/
 *   ├── database/
 *   │   ├── migrations/
 *   │   ├── factories/
 *   │   └── seeders/
 *   │       └── {Nom}Seeder.php  ← agrégateur
 *   ├── routes/
 *   │   └── api.php
 *   └── {Nom}ServiceProvider.php
 */

if ($argc !== 2) {
    echo "Usage: php create-module-structure.php nomdumodule\n";
    exit(1);
}

$moduleName      = $argv[1];
$moduleNameStudly = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $moduleName)));
$moduleNameLower  = strtolower($moduleName);

echo "Création de la structure du module: {$moduleNameStudly}\n\n";

$basePath = __DIR__ . "/modules/{$moduleNameLower}";
$srcPath  = "{$basePath}/src";

// ─── Dossiers ────────────────────────────────────────────────────────────────
$directories = [
    $basePath,
    $srcPath,
    "{$srcPath}/App",
    "{$srcPath}/App/Http",
    "{$srcPath}/App/Http/Controllers",
    "{$srcPath}/App/Http/Request",
    "{$srcPath}/App/Http/Resources",
    "{$srcPath}/App/Interfaces",
    "{$srcPath}/App/Models",
    "{$srcPath}/App/Services",
    "{$srcPath}/database",
    "{$srcPath}/database/factories",
    "{$srcPath}/database/migrations",
    "{$srcPath}/database/seeders",
    "{$srcPath}/routes",
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "  [+] {$dir}\n";
    } else {
        echo "  [~] existe déjà: {$dir}\n";
    }
}

// ─── 1. Routes ───────────────────────────────────────────────────────────────
$routesContent = <<<PHP
<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/{$moduleNameLower}')
    ->middleware(['cors'])
    ->group(function () {

        Route::middleware(['auth:api', 'check.token.expiration'])->group(function () {
            // Définir vos routes ici
            // Route::get('/',            [{$moduleNameStudly}Controller::class, 'index']);
            // Route::get('/show/{id}',   [{$moduleNameStudly}Controller::class, 'show']);
            // Route::post('/create',     [{$moduleNameStudly}Controller::class, 'store']);
            // Route::put('/update/{id}', [{$moduleNameStudly}Controller::class, 'update']);
            // Route::delete('/delete/{id}', [{$moduleNameStudly}Controller::class, 'destroy']);
        });
    });
PHP;

// ─── 2. ServiceProvider ──────────────────────────────────────────────────────
$serviceProviderContent = <<<PHP
<?php

namespace Asnec\\{$moduleNameStudly};

use Illuminate\Support\ServiceProvider;

// use Asnec\\{$moduleNameStudly}\\App\\Interfaces\\{$moduleNameStudly}Interface;
// use Asnec\\{$moduleNameStudly}\\App\\Services\\{$moduleNameStudly}Service;

class {$moduleNameStudly}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        \$this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        \$this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Liaisons Interface → Implémentation
        // \$this->app->bind({$moduleNameStudly}Interface::class, {$moduleNameStudly}Service::class);
    }

    public function boot(): void
    {
        //
    }
}
PHP;

// ─── 3. Seeder agrégateur ────────────────────────────────────────────────────
$seederContent = <<<PHP
<?php

namespace Asnec\\{$moduleNameStudly}\\Database\\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entrée unique pour les seeders du module {$moduleNameStudly}.
 * C'est ce seeder qui est appelé depuis DatabaseSeeder — jamais les seeders individuels.
 */
class {$moduleNameStudly}Seeder extends Seeder
{
    public function run(): void
    {
        \$this->call([
            // Ajouter ici les seeders individuels du module
            // MonEntiteSeeder::class,
        ]);
    }
}
PHP;

// ─── 4. README ───────────────────────────────────────────────────────────────
$readmeContent = <<<MD
# Module {$moduleNameStudly}

## Description
Description du module {$moduleNameStudly}.

## Structure
```
{$moduleNameLower}/
└── src/
    ├── App/
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   ├── Request/
    │   │   └── Resources/
    │   ├── Interfaces/
    │   ├── Models/
    │   └── Services/
    ├── database/
    │   ├── factories/
    │   ├── migrations/
    │   └── seeders/
    │       └── {$moduleNameStudly}Seeder.php  ← agrégateur
    ├── routes/
    │   └── api.php
    └── {$moduleNameStudly}ServiceProvider.php
```

## Routes
Préfixe : `/api/v1/{$moduleNameLower}/`
Middleware : `cors`, `auth:api`, `check.token.expiration`

## Développement
1. Créer le modèle dans `src/App/Models/`
2. Créer l'interface dans `src/App/Interfaces/`
3. Créer le service dans `src/App/Services/` (implémente l'interface)
4. Créer les FormRequests dans `src/App/Http/Request/`
5. Créer le controller dans `src/App/Http/Controllers/`
6. Créer les resources dans `src/App/Http/Resources/`
7. Déclarer le binding Interface→Service dans le ServiceProvider
8. Définir les routes dans `src/routes/api.php`
9. Créer les migrations dans `src/database/migrations/`

## Seeders
Appeler `{$moduleNameStudly}Seeder` depuis `DatabaseSeeder`.
Ajouter les seeders individuels dans `{$moduleNameStudly}Seeder::run()` uniquement.
MD;

// ─── Écriture des fichiers ────────────────────────────────────────────────────
$files = [
    "{$srcPath}/routes/api.php"                                        => $routesContent,
    "{$srcPath}/{$moduleNameStudly}ServiceProvider.php"                => $serviceProviderContent,
    "{$srcPath}/database/seeders/{$moduleNameStudly}Seeder.php"       => $seederContent,
    "{$basePath}/README.md"                                            => $readmeContent,
];

echo "\n";
foreach ($files as $filePath => $content) {
    file_put_contents($filePath, $content);
    echo "  [+] {$filePath}\n";
}

// ─── composer.json ────────────────────────────────────────────────────────────
echo "\nMise à jour de composer.json...\n";
$composerJsonPath = __DIR__ . '/composer.json';
$composerData     = json_decode(file_get_contents($composerJsonPath), true);
$namespaceAdded   = false;

$namespacesToAdd = [
    "autoload" => [
        "Asnec\\{$moduleNameStudly}\\"                        => "modules/{$moduleNameLower}/src/",
        "Asnec\\{$moduleNameStudly}\\Database\\Seeders\\"    => "modules/{$moduleNameLower}/src/database/seeders/",
        "Asnec\\{$moduleNameStudly}\\Database\\Factories\\"  => "modules/{$moduleNameLower}/src/database/factories/",
    ],
    "autoload-dev" => [
        "Asnec\\{$moduleNameStudly}\\" => "modules/{$moduleNameLower}/src/",
    ],
];

foreach ($namespacesToAdd as $section => $namespaces) {
    foreach ($namespaces as $ns => $path) {
        if (!isset($composerData[$section]['psr-4'][$ns])) {
            $composerData[$section]['psr-4'][$ns] = $path;
            echo "  [+] {$ns}\n";
            $namespaceAdded = true;
        } else {
            echo "  [~] existe déjà: {$ns}\n";
        }
    }
}

if ($namespaceAdded) {
    file_put_contents($composerJsonPath, json_encode($composerData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "  composer.json mis à jour\n";
}

// ─── bootstrap/providers.php ──────────────────────────────────────────────────
echo "\nMise à jour de bootstrap/providers.php...\n";
$providersPath    = __DIR__ . '/bootstrap/providers.php';
$providersContent = file_get_contents($providersPath);
$providerClass    = "\\Asnec\\{$moduleNameStudly}\\{$moduleNameStudly}ServiceProvider::class";

if (strpos($providersContent, $providerClass) === false) {
    $lastPos   = strrpos($providersContent, '::class,');
    $insertPos = strpos($providersContent, "\n", $lastPos);
    if ($insertPos !== false) {
        $providersContent = substr($providersContent, 0, $insertPos)
            . "\n    {$providerClass},"
            . substr($providersContent, $insertPos);
        file_put_contents($providersPath, $providersContent);
        echo "  [+] ServiceProvider enregistré\n";
    }
} else {
    echo "  [~] ServiceProvider déjà présent\n";
}

// ─── composer dump-autoload ───────────────────────────────────────────────────
if ($namespaceAdded) {
    echo "\nRegénération de l'autoloader...\n";
    exec('composer dump-autoload 2>&1', $output, $returnCode);
    if ($returnCode === 0) {
        echo "  [✓] Autoloader regénéré\n";
    } else {
        echo "  [!] Erreur autoloader:\n" . implode("\n", $output) . "\n";
    }
}

// ─── Résumé ───────────────────────────────────────────────────────────────────
echo "\n========================================\n";
echo "Module '{$moduleNameStudly}' créé avec succès !\n";
echo "========================================\n\n";
echo "Fichiers générés :\n";
echo "  src/{$moduleNameStudly}ServiceProvider.php\n";
echo "  src/routes/api.php\n";
echo "  src/database/seeders/{$moduleNameStudly}Seeder.php\n";
echo "  README.md\n\n";
echo "Structure :\n";
echo "  src/App/Http/Controllers/   ← controllers\n";
echo "  src/App/Http/Request/       ← FormRequests\n";
echo "  src/App/Http/Resources/     ← ApiResources\n";
echo "  src/App/Interfaces/         ← interfaces\n";
echo "  src/App/Models/             ← modèles Eloquent\n";
echo "  src/App/Services/           ← services métier\n";
echo "  src/database/migrations/\n";
echo "  src/database/factories/\n";
echo "  src/database/seeders/       ← {$moduleNameStudly}Seeder (agrégateur)\n\n";
echo "Prochaines étapes :\n";
echo "  1. Ajouter le modèle dans src/App/Models/\n";
echo "  2. Ajouter l'interface dans src/App/Interfaces/\n";
echo "  3. Ajouter le service dans src/App/Services/\n";
echo "  4. Décommenter le binding dans {$moduleNameStudly}ServiceProvider\n";
echo "  5. Ajouter les routes dans src/routes/api.php\n";
echo "  6. Appeler {$moduleNameStudly}Seeder depuis DatabaseSeeder\n\n";