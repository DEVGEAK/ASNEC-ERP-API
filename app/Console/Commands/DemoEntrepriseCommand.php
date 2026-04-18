<?php

namespace App\Console\Commands;

use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use Illuminate\Console\Command;
use Database\Seeders\DemoEntrepriseSeeder;

class DemoEntrepriseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:entreprise
                            {--tenant= : Slug(s) du/des tenant(s), séparés par des virgules}
                            {--all    : Exécuter sur tous les tenants actifs}
                            {--force  : Force l\'exécution sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère des données de démonstration pour le module entreprise (devises, catégories plan comptable, plan comptable avec au moins 5 comptes, types de taxe, taxes TVA 18% et CA 5%, entreprises, articles et services avec taxes sélectives, et tarifications)';

    /**
     * Execute the console command.
     */
    public function handle(TenantManager $tenantManager)
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║   🏭  GÉNÉRATION DES DONNÉES DE DÉMONSTRATION ENTREPRISE     ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->info('');

        $this->warn('⚠️  ATTENTION : Cette commande va générer des données de test dans votre base de données.');
        $this->info('');
        $this->info('📋 Données qui seront créées :');
        $this->info('   • 30 pays avec leurs villes :');
        $this->info('     - 10 pays Europe/Canada (10 villes chacun = 100 villes)');
        $this->info('     - 10 pays d\'Afrique (10 villes chacun = 100 villes)');
        $this->info('     - 10 pays d\'Amérique (20 villes/états chacun = 200 villes)');
        $this->info('     Total : 400 villes');
        $this->info('   • 6 devises (XAF, USD, EUR, GBP, CHF, CAD)');
        $this->info('   • 8 catégories plan comptable (OHADA)');
        $this->info('   • Plan comptable OHADA complet (Classes 1 à 8, ~110 comptes)');
        $this->info('   • 10 types de taxe');
        $this->info('   • 2 taxes (TVA 18% et CA 5% - enfant de TVA)');
        $this->info('   • 10 entreprises');
        $this->info('   • 10 articles (certains avec taxes, d\'autres sans)');
        $this->info('   • 10 services (tous avec taxes)');
        $this->info('   • 10 tarifications');
        $this->info('   • 500 leads (avec ville_id)');
        $this->info('   • Tiers (clients) générés depuis les leads gagnés');
        $this->info('   • 10 catégories d\'opportunité');
        $this->info('   • 1200 opportunités');
        $this->info('   • 11 propositions commerciales');
        $this->info('   • Notes pour les leads (1-4 par lead)');
        $this->info('   • Contacts pour les leads (1-3 par lead)');
        $this->info('   • Activités CRM pour les leads (1-3 par lead)');
        $this->info('   • Relances pour les leads (1-2 par lead)');
        $this->info('   • 1 configuration email');
        $this->info('   • 2 modèles de facture (Classique et Moderne)');
        $this->info('');

        // Vérifier si l'option --force est passée
        if (!$this->option('force')) {
            if (!$this->confirm('Voulez-vous continuer ?', false)) {
                $this->warn('❌ Opération annulée par l\'utilisateur.');
                return 0;
            }
        }

        $tenants = $this->resolveTenants();

        // Mode direct (sans option tenant) : connexion courante
        if ($tenants === null) {
            return $this->runSeeder();
        }

        if ($tenants->isEmpty()) {
            $this->error('Aucun tenant trouvé.');
            return 1;
        }

        $success = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            $this->info('');
            $this->line("  <info>▶</info>  [{$tenant->slug}] {$tenant->name}");
            try {
                $tenantManager->setTenant($tenant);
                $result = $this->runSeeder();
                $result === 0 ? $success++ : $failed++;
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->slug}] ERREUR : " . $e->getMessage());
                $failed++;
            } finally {
                $tenantManager->switchToMaster();
            }
        }

        $this->newLine();
        $this->info("Résultat : {$success} succès, {$failed} erreur(s).");
        return $failed > 0 ? 1 : 0;
    }

    private function runSeeder(): int
    {
        $this->info('');
        $this->info('🚀 Démarrage de la génération...');
        $this->info('');

        try {
            $seeder = new DemoEntrepriseSeeder();
            $seeder->setCommand($this);
            $seeder->run();

            $this->info('');
            $this->info('╔══════════════════════════════════════════════════════════════╗');
            $this->info('║             ✅  GÉNÉRATION RÉUSSIE !                         ║');
            $this->info('╚══════════════════════════════════════════════════════════════╝');
            $this->info('');
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Une erreur est survenue : ' . $e->getMessage());
            $this->error('📍 ' . $e->getFile() . ':' . $e->getLine());
            if ($this->getOutput()->isVerbose()) {
                $this->error($e->getTraceAsString());
            }
            return 1;
        }
    }

    private function resolveTenants(): ?\Illuminate\Support\Collection
    {
        if ($this->option('all')) {
            return Tenant::where('status', 'active')->get();
        }

        $slugs = $this->option('tenant');
        if (!$slugs) {
            return null; // pas d'option tenant → connexion courante
        }

        $slugList = array_map('trim', explode(',', $slugs));
        $tenants  = Tenant::whereIn('slug', $slugList)->get();

        foreach ($slugList as $slug) {
            if (!$tenants->firstWhere('slug', $slug)) {
                $this->warn("Tenant introuvable : {$slug}");
            }
        }

        return $tenants;
    }
}
