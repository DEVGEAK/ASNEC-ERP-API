<?php

/**
 * Script de création de module ASNEC
 * Usage: php create-module.php nomdumodule
 */

if ($argc !== 2) {
    echo "Usage: php create-module.php nomdumodule\n";
    exit(1);
}

$moduleName = $argv[1];
$moduleNameStudly = ucwords(str_replace(['-', '_'], ' ', $moduleName));
$moduleNameStudly = str_replace(' ', '', $moduleNameStudly);
$moduleNameLower = strtolower($moduleName);
$moduleNamePlural = $moduleNameLower . 's'; // Simple pluralisation

echo "Création du module: {$moduleNameStudly}\n";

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
    }
}

// Générer le contenu des fichiers

// 1. Controller principal
$controllerContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Http\\Controllers;

use App\\Http\\Controllers\\ApiResponse;
use Asnec\\{$moduleNameStudly}\\App\\Models\\{$moduleNameStudly};
use Exception;

class {$moduleNameStudly}Controller extends ApiResponse
{
    protected \$relations = [
        // Définir les relations à charger
    ];

    public function getAll{$moduleNameStudly}(): \\Illuminate\\Http\\JsonResponse
    {
        try {
            \$items = {$moduleNameStudly}::with(\$this->relations)->get();
            return \$this->sendSuccessResponse(\"Liste des {$moduleNamePlural}\", \$items);
        } catch (Exception \$e) {
            return \$this->sendErrorResponse(\$e);
        }
    }

    public function get{$moduleNameStudly}ById(\$id): \\Illuminate\\Http\\JsonResponse
    {
        try {
            \$item = {$moduleNameStudly}::with(\$this->relations)->findOrFail(\$id);
            return \$this->sendSuccessResponse(\"{$moduleNameStudly} trouvé\", \$item);
        } catch (Exception \$e) {
            return \$this->sendErrorResponse(\$e);
        }
    }

    public function store{$moduleNameStudly}(Store{$moduleNameStudly}Request \$request): \\Illuminate\\Http\\JsonResponse
    {
        try {
            \$item = {$moduleNameStudly}::create(\$request->validated());
            return \$this->sendSuccessResponse(\"{$moduleNameStudly} créé avec succès\", \$item, 201);
        } catch (Exception \$e) {
            return \$this->sendErrorResponse(\$e);
        }
    }

    public function update{$moduleNameStudly}(Update{$moduleNameStudly}Request \$request, \$id): \\Illuminate\\Http\\JsonResponse
    {
        try {
            \$item = {$moduleNameStudly}::findOrFail(\$id);
            \$item->update(\$request->validated());
            return \$this->sendSuccessResponse(\"{$moduleNameStudly} mis à jour avec succès\", \$item);
        } catch (Exception \$e) {
            return \$this->sendErrorResponse(\$e);
        }
    }

    public function destroy{$moduleNameStudly}(\$id): \\Illuminate\\Http\\JsonResponse
    {
        try {
            \$item = {$moduleNameStudly}::findOrFail(\$id);
            \$item->delete();
            return \$this->sendSuccessResponse(\"{$moduleNameStudly} supprimé avec succès\");
        } catch (Exception \$e) {
            return \$this->sendErrorResponse(\$e);
        }
    }
}
";

// 2. Model
$modelContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Models;

use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;
use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

class {$moduleNameStudly} extends Model
{
    use HasFactory, SoftDeletes;

    protected \$table = '{$moduleNamePlural}';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected \$guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected \$hidden = [
        // Attributs à cacher
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    // Relations
    // public function relation()
    // {
    //     return \$this->belongsTo(RelatedModel::class);
    // }
}
";

// 3. Store Request
$storeRequestContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Http\\Request;

use Illuminate\\Foundation\\Http\\FormRequest;

class Store{$moduleNameStudly}Request extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \\Illuminate\\Contracts\\Validation\\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'created_by' => 'nullable|exists:users,id',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire',
            'name.string' => 'Le nom doit être une chaîne de caractères',
            'name.max' => 'Le nom ne doit pas dépasser :max caractères',
            'description.string' => 'La description doit être une chaîne de caractères',
            'status.in' => 'Le statut doit être actif ou inactif',
            'created_by.exists' => 'L\\'utilisateur créateur sélectionné est invalide',
        ];
    }
}
";

// 4. Update Request
$updateRequestContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Http\\Request;

use Illuminate\\Foundation\\Http\\FormRequest;

class Update{$moduleNameStudly}Request extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \\Illuminate\\Contracts\\Validation\\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'updated_by' => 'nullable|exists:users,id',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire',
            'name.string' => 'Le nom doit être une chaîne de caractères',
            'name.max' => 'Le nom ne doit pas dépasser :max caractères',
            'description.string' => 'La description doit être une chaîne de caractères',
            'status.in' => 'Le statut doit être actif ou inactif',
            'updated_by.exists' => 'L\\'utilisateur modificateur sélectionné est invalide',
        ];
    }
}
";

// 5. Routes API
$routesContent = "<?php

use Asnec\\{$moduleNameStudly}\\App\\Http\\Controllers\\{$moduleNameStudly}Controller;
use Illuminate\\Support\\Facades\\Route;

Route::prefix(\"api/v1/{$moduleNamePlural}\")->middleware(['cors'])->group(function(){

    Route::middleware([\"auth:api\", \"check.token.expiration\"])->group(function(){
        Route::get(\"/\", [{$moduleNameStudly}Controller::class, \"getAll{$moduleNameStudly}\"]);
        Route::get(\"/{id}\", [{$moduleNameStudly}Controller::class, \"get{$moduleNameStudly}ById\"]);
        Route::post(\"/\", [{$moduleNameStudly}Controller::class, \"store{$moduleNameStudly}\"]);
        Route::put(\"/{id}\", [{$moduleNameStudly}Controller::class, \"update{$moduleNameStudly}\"]);
        Route::delete(\"/{id}\", [{$moduleNameStudly}Controller::class, \"destroy{$moduleNameStudly}\"]);
    });
});
";

// 6. Factory
$factoryContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\Database\\Factories;

use Asnec\\{$moduleNameStudly}\\App\\Models\\{$moduleNameStudly};
use Illuminate\\Database\\Eloquent\\Factories\\Factory;

/**
 * @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\Asnec\\{$moduleNameStudly}\\App\\Models\\{$moduleNameStudly}>
 */
class {$moduleNameStudly}Factory extends Factory
{
    protected \$model = {$moduleNameStudly}::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => \$this->faker->name(),
            'description' => \$this->faker->text(200),
            'status' => \$this->faker->randomElement(['active', 'inactive']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
";

// 7. Seeder
$seederContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\Database\\Seeders;

use Asnec\\{$moduleNameStudly}\\App\\Models\\{$moduleNameStudly};
use Illuminate\\Database\\Seeder;

class {$moduleNameStudly}Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        {$moduleNameStudly}::factory(10)->create();
    }
}
";

// 8. Migration
$timestamp = date('Y_m_d_His');
$migrationContent = "<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('{$moduleNamePlural}', function (Blueprint \$table) {
            \$table->id();
            \$table->string('name');
            \$table->text('description')->nullable();
            \$table->enum('status', ['active', 'inactive'])->default('active');
            \$table->foreignId('created_by')->nullable()->constrained('users');
            \$table->foreignId('updated_by')->nullable()->constrained('users');
            \$table->timestamps();
            \$table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('{$moduleNamePlural}');
    }
};
";

// 9. Interface
$interfaceContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Http\\Interfaces;

interface {$moduleNameStudly}Interface
{
    public function getAll();
    public function getById(\$id);
    public function create(array \$data);
    public function update(\$id, array \$data);
    public function delete(\$id);
}
";

// 10. Service
$serviceContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Http\\Services;

use Asnec\\{$moduleNameStudly}\\App\\Models\\{$moduleNameStudly};
use Exception;

class {$moduleNameStudly}Service
{
    /**
     * Formate les données pour la création ou mise à jour
     */
    public function formatData(array \$data): array
    {
        return [
            'name' => \$data['name'] ?? null,
            'description' => \$data['description'] ?? null,
            'status' => \$data['status'] ?? 'active',
            'created_by' => \$data['created_by'] ?? null,
            'updated_by' => \$data['updated_by'] ?? null,
        ];
    }

    /**
     * Valide les données métier
     */
    public function validateBusinessRules(array \$data): bool
    {
        // Ajouter ici les règles de validation métier
        return true;
    }
}
";

// 11. Middleware
$middlewareContent = "<?php

namespace Asnec\\{$moduleNameStudly}\\App\\Http\\Middleware;

use Closure;
use Illuminate\\Http\\Request;
use Symfony\\Component\\HttpFoundation\\Response;

class {$moduleNameStudly}Middleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \\Closure(\\Illuminate\\Http\\Request): (\\Symfony\\Component\\HttpFoundation\\Response)  \$next
     */
    public function handle(Request \$request, Closure \$next): Response
    {
        // Logique du middleware pour le module {$moduleNameStudly}

        return \$next(\$request);
    }
}
";

// 12. ServiceProvider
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
        \$this->loadRoutesFrom(__DIR__.\"/routes/api.php\");
        \$this->loadMigrationsFrom(__DIR__.\"/database/migrations\");
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
";

// Écrire tous les fichiers
$files = [
    "{$srcPath}/App/Http/Controllers/{$moduleNameStudly}Controller.php" => $controllerContent,
    "{$srcPath}/App/Models/{$moduleNameStudly}.php" => $modelContent,
    "{$srcPath}/App/Http/Request/Store{$moduleNameStudly}Request.php" => $storeRequestContent,
    "{$srcPath}/App/Http/Request/Update{$moduleNameStudly}Request.php" => $updateRequestContent,
    "{$srcPath}/routes/api.php" => $routesContent,
    "{$srcPath}/database/factories/{$moduleNameStudly}Factory.php" => $factoryContent,
    "{$srcPath}/database/seeders/{$moduleNameStudly}Seeder.php" => $seederContent,
    "{$srcPath}/database/migrations/{$timestamp}_create_{$moduleNamePlural}_table.php" => $migrationContent,
    "{$srcPath}/App/Http/Interfaces/{$moduleNameStudly}Interface.php" => $interfaceContent,
    "{$srcPath}/App/Http/Services/{$moduleNameStudly}Service.php" => $serviceContent,
    "{$srcPath}/App/Http/Middleware/{$moduleNameStudly}Middleware.php" => $middlewareContent,
    "{$srcPath}/{$moduleNameStudly}ServiceProvider.php" => $serviceProviderContent,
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
if (!isset($composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\"])) {
    $composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\"] = "modules/{$moduleNameLower}/src";
    echo "Namespace principal ajouté: Asnec\\{$moduleNameStudly}\\\n";
}

if (!isset($composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Seeders\\"])) {
    $composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Seeders\\"] = "modules/{$moduleNameLower}/src/database/seeders/";
    echo "Namespace Seeders ajouté: Asnec\\{$moduleNameStudly}\\Database\\Seeders\\\n";
}

if (!isset($composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Factories\\"])) {
    $composerData['autoload']['psr-4']["Asnec\\{$moduleNameStudly}\\Database\\Factories\\"] = "modules/{$moduleNameLower}/src/database/factories/";
    echo "Namespace Factories ajouté: Asnec\\{$moduleNameStudly}\\Database\\Factories\\\n";
}

// Ajouter dans autoload-dev
if (!isset($composerData['autoload-dev']['psr-4']["Asnec\\{$moduleNameStudly}\\"])) {
    $composerData['autoload-dev']['psr-4']["Asnec\\{$moduleNameStudly}\\"] = "modules/{$moduleNameLower}/src";
    echo "Namespace dev ajouté: Asnec\\{$moduleNameStudly}\\\n";
}

if (!isset($composerData['autoload-dev']['psr-4']["Asnec\\{$moduleNameStudly}\\App\\Models\\"])) {
    $composerData['autoload-dev']['psr-4']["Asnec\\{$moduleNameStudly}\\App\\Models\\"] = "modules/{$moduleNameLower}/src/App/Models/";
    echo "Namespace Models dev ajouté: Asnec\\{$moduleNameStudly}\\App\\Models\\\n";
}

// Sauvegarder composer.json
file_put_contents($composerJsonPath, json_encode($composerData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "composer.json mis à jour\n";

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
echo "\nExécution de composer dump-autoload...\n";
exec('composer dump-autoload 2>&1', $output, $returnCode);
if ($returnCode === 0) {
    echo "Autoloader regénéré avec succès\n";
} else {
    echo "Erreur lors de la regénération de l'autoloader:\n";
    echo implode("\n", $output) . "\n";
}

echo "\n";
echo "========================================\n";
echo "Module '{$moduleNameStudly}' créé avec succès!\n";
echo "========================================\n";
echo "\n";
echo "Structure créée:\n";
echo "- Controller: {$moduleNameStudly}Controller\n";
echo "- Model: {$moduleNameStudly}\n";
echo "- Requests: Store{$moduleNameStudly}Request, Update{$moduleNameStudly}Request\n";
echo "- Routes API: /api/v1/{$moduleNamePlural}\n";
echo "- Factory: {$moduleNameStudly}Factory\n";
echo "- Seeder: {$moduleNameStudly}Seeder\n";
echo "- Migration: create_{$moduleNamePlural}_table\n";
echo "- Interface: {$moduleNameStudly}Interface\n";
echo "- Service: {$moduleNameStudly}Service\n";
echo "- Middleware: {$moduleNameStudly}Middleware\n";
echo "- ServiceProvider: {$moduleNameStudly}ServiceProvider\n";
echo "\n";
echo "Configuration automatique effectuée:\n";
echo "✅ Namespaces ajoutés dans composer.json\n";
echo "✅ ServiceProvider ajouté dans bootstrap/providers.php\n";
echo "✅ Autoloader regénéré\n";
echo "\n";
echo "Prochaines étapes:\n";
echo "1. Exécutez la migration: php artisan migrate\n";
echo "2. Personnalisez le modèle, les validations et les relations selon vos besoins\n";
echo "3. Testez les routes: /api/v1/{$moduleNamePlural}\n";
echo "4. Adaptez les règles de validation dans les Request classes\n";
echo "5. Implémentez votre logique métier dans les Services\n";
echo "\n";