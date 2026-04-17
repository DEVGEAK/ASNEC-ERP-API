<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Ajoute un guard "tenant-only" dans les migrations applicatives
 * pour qu'elles ne s'exécutent pas sur la base master.
 *
 * Usage : php artisan migrations:patch-tenant-guard
 */
class PatchTenantMigrationsCommand extends Command
{
    protected $signature   = 'migrations:patch-tenant-guard {--dry-run : Affiche les fichiers qui seraient modifiés sans les toucher}';
    protected $description = 'Ajoute le guard tenant-only dans toutes les migrations applicatives (hors module tenants)';

    // Migrations infrastructure qui doivent rester sur la connexion master
    private array $masterOnlyFiles = [
        '0001_01_01_000001_create_cache_table.php',
        '0001_01_01_000002_create_jobs_table.php',
    ];

    public function handle(): int
    {
        $dryRun  = $this->option('dry-run');
        $guard   = $this->guardLine();
        $patched = 0;
        $skipped = 0;

        foreach ($this->migrationFiles() as $file) {
            $content  = File::get($file);
            $basename = basename($file);

            // Déjà patché
            if (str_contains($content, 'getDatabaseName')) {
                $this->line("  <comment>skip</comment>  $basename (déjà patché)");
                $skipped++;
                continue;
            }

            $newContent = $this->injectGuard($content, $guard);

            if ($newContent === $content) {
                $this->line("  <comment>skip</comment>  $basename (pattern up() non trouvé)");
                $skipped++;
                continue;
            }

            if ($dryRun) {
                $this->line("  <info>would patch</info>  $basename");
            } else {
                File::put($file, $newContent);
                $this->line("  <info>patched</info>  $basename");
            }

            $patched++;
        }

        $this->newLine();
        $this->info("Résultat : $patched fichiers " . ($dryRun ? 'à patcher' : 'patchés') . ", $skipped ignorés.");

        return self::SUCCESS;
    }

    private function injectGuard(string $content, string $guard): string
    {
        // Supporte LF (\n) et CRLF (\r\n)
        // Injecte le guard sur la ligne après le {
        return preg_replace(
            '/([ \t]+public function up\(\)[^\n]*\r?\n[ \t]*\{)(\r?\n)/m',
            '$1$2' . '        ' . $guard . "\n",
            $content,
            limit: 1
        );
    }

    private function guardLine(): string
    {
        return "if (\\Illuminate\\Support\\Facades\\DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }";
    }

    /** @return string[] */
    private function migrationFiles(): array
    {
        $files = [];

        // database/migrations — tout sauf les fichiers master-only
        foreach (File::files(database_path('migrations')) as $file) {
            if (!in_array($file->getFilename(), $this->masterOnlyFiles, true)) {
                $files[] = $file->getPathname();
            }
        }

        // modules/*/src/database/migrations — tout sauf le module tenants
        $moduleMigrations = File::glob(base_path('modules/*/src/database/migrations/*.php'));
        foreach ($moduleMigrations as $path) {
            // Normaliser le séparateur (Windows peut retourner / ou \)
            $normalized = str_replace('\\', '/', $path);
            // Exclure le module tenants (il gère lui-même master)
            if (!str_contains($normalized, '/tenants/')) {
                $files[] = $path;
            }
        }

        return $files;
    }
}
