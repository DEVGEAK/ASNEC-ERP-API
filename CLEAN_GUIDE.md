# Guide de nettoyage — Projet Laravel modulaire

Ce guide documente les étapes de nettoyage effectuées sur ce projet pour supprimer des modules entiers et refactorer l'architecture des seeders.

---

## 1. Suppression d'un module

### 1.1 Supprimer le dossier du module

```bash
rm -rf modules/nom_du_module
```

### 1.2 `bootstrap/providers.php`

Retirer les providers du module supprimé.

```php
// Supprimer ces lignes
\Asnec\NomModule\NomModuleServiceProvider::class,
\Asnec\NomModule\App\Providers\AutreProvider::class,
```

### 1.3 `composer.json`

Retirer les entrées `autoload` et `autoload-dev` liées au module :

```json
// autoload > psr-4
"Asnec\\NomModule\\": "modules/nom_module/src",
"Asnec\\NomModule\\Database\\Seeders\\": "modules/nom_module/src/database/seeders/",
"Asnec\\NomModule\\Database\\Factories\\": "modules/nom_module/src/database/factories/",

// autoload-dev > psr-4 (même chose)
```

Puis régénérer l'autoload :

```bash
composer dump-autoload
```

### 1.4 `database/seeders/DatabaseSeeder.php`

Retirer les `use` et les appels aux seeders du module supprimé.

### 1.5 `routes/console.php`

Retirer les commandes schedulées enregistrées par le module :

```php
// Supprimer
Schedule::command('module:commande')->daily();
```

### 1.6 `app/Providers/AppServiceProvider.php`

Retirer les commandes Artisan du module de la liste `$this->commands([])`.

### 1.7 Supprimer les fichiers de commandes

```bash
rm app/Console/Commands/CommandeDuModule.php
```

### 1.8 README principal

Retirer les sections de documentation liées au module (commandes Artisan, données de démo, etc.).

---

## 2. Nettoyage de migrations orphelines

Après suppression d'un module, certaines migrations dans `database/migrations/` (racine du projet) peuvent référencer des tables du module supprimé.

### 2.1 Migration de modification sur une table supprimée

```bash
# Supprimer la migration
rm database/migrations/2025_xx_xx_modifier_table_supprimee.php
```

### 2.2 Migration qui crée une FK vers une table supprimée

Ne pas supprimer la migration — la corriger en rendant la FK conditionnelle :

```php
// Avant
$table->foreign('reception_id')->references('id')->on('receptions')->cascadeOnDelete();

// Après
if (Schema::hasTable('receptions')) {
    $table->foreign('reception_id')->references('id')->on('receptions')->cascadeOnDelete();
}
```

Si la colonne entière n'a plus de sens sans le module supprimé, la supprimer directement de la migration.

---

## 3. Nettoyage interne d'un module (dossier `aaa`)

Quand un module contient un sous-dossier de migrations archivées (ex: `migrations/aaa/`), supprimer tout le code associé avant de supprimer le dossier.

### Ordre de suppression

Pour chaque table dans les migrations archivées, supprimer dans cet ordre :

1. **Controllers** — `App/Http/Controllers/`
2. **Models** — `App/Models/`
3. **Services** — `App/Services/`
4. **Interfaces** — `App/Interfaces/`
5. **Requests** — `App/Http/Request/` et `App/Http/Requests/`
6. **Seeders** — `database/seeders/`
7. **Routes** — retirer les groupes de routes dans `routes/api.php`
8. **ServiceProvider** — retirer les `bind()` des interfaces supprimées
9. **Dossier `aaa`** — `rm -rf database/migrations/aaa/`

### Commande batch pour supprimer plusieurs fichiers

```bash
BASE="modules/referentiels/src"

rm -f \
  "$BASE/App/Http/Controllers/TicketController.php" \
  "$BASE/App/Models/Ticket.php" \
  "$BASE/App/Services/TicketService.php" \
  "$BASE/App/Interfaces/TicketInterface.php" \
  "$BASE/App/Http/Request/StoreTicketRequest.php" \
  "$BASE/App/Http/Request/UpdateTicketRequest.php"
```

---

## 4. Refactoring des seeders — Pattern `DatabaseModuleSeeder`

### Principe

Au lieu d'appeler individuellement chaque seeder dans `DatabaseSeeder`, chaque module expose une seule classe `DatabaseXxxSeeder` qui orchestre ses propres seeders.

### 4.1 Créer le `DatabaseXxxSeeder` dans le module

```php
// modules/nom_module/src/database/seeders/DatabaseNomModuleSeeder.php

namespace Asnec\NomModule\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseNomModuleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SeederA::class, // sans dépendances d'abord
            SeederB::class, // dépend de A
            SeederC::class, // dépend de A et B
        ]);
    }
}
```

> **Important** : respecter l'ordre des dépendances entre tables (clés étrangères).

### 4.2 Mettre à jour `DatabaseSeeder`

```php
// database/seeders/DatabaseSeeder.php

use Asnec\NomModule\Database\Seeders\DatabaseNomModuleSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DatabaseReferentielSeeder::class,
            DatabaseUserSeeder::class,
            DatabaseCrmSeeder::class,
            DatabaseComptabiliteSeeder::class,
            DatabaseStocksSeeder::class,
            DatabaseSettingsErpSeeder::class,
        ]);
    }
}
```

### 4.3 Résultat

| Avant | Après |
|---|---|
| ~25 `use` dans DatabaseSeeder | 1 `use` par module |
| ~25 appels individuels | 1 appel par module |
| Couplage fort au DatabaseSeeder | Chaque module gère ses seeders |

---

## 5. Pièges courants

| Problème | Cause | Solution |
|---|---|---|
| `Class not found` au seed | Seeder supprimé mais encore dans `DatabaseSeeder` ou dans l'autoload composer | Retirer le `use` + `composer dump-autoload` |
| `Table not found` à la migration | Migration qui modifie une table d'un module supprimé | Supprimer la migration orpheline |
| `Failed to open stream` | Fichier supprimé mais encore dans le classmap composer | `composer dump-autoload` |
| FK vers table supprimée | Migration existante avec `foreign()` vers une table disparue | Rendre la FK conditionnelle avec `Schema::hasTable()` |
| Mauvais namespace `App\Models\Xxx` | Modèle déplacé dans un module mais import non mis à jour | Corriger avec le bon namespace `Asnec\Module\App\Models\Xxx` |

---

## 6. Checklist de suppression d'un module

- [ ] Supprimer le dossier `modules/nom_module/`
- [ ] Retirer le provider dans `bootstrap/providers.php`
- [ ] Retirer les entrées dans `composer.json` (autoload + autoload-dev)
- [ ] Retirer les seeders dans `DatabaseSeeder.php`
- [ ] Retirer les commandes dans `AppServiceProvider.php`
- [ ] Supprimer les fichiers de commandes Artisan dans `app/Console/Commands/`
- [ ] Retirer les schedules dans `routes/console.php`
- [ ] Vérifier les migrations orphelines dans `database/migrations/`
- [ ] Mettre à jour le README principal
- [ ] Lancer `composer dump-autoload`
- [ ] Lancer `php artisan migrate:fresh --seed` pour vérifier
