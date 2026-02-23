<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Database\Seeders\DemoEntrepriseSeeder;

class DemoEntrepriseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:entreprise {--force : Force l\'exécution sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère des données de démonstration pour le module entreprise (devises, catégories plan comptable, plan comptable avec au moins 5 comptes, types de taxe, taxes TVA 18% et CA 5%, entreprises, articles et services avec taxes sélectives, et tarifications)';

    /**
     * Execute the console command.
     */
    public function handle()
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

        $this->info('');
        $this->info('🚀 Démarrage de la génération...');
        $this->info('');

        try {
            // Exécuter le seeder
            $seeder = new DemoEntrepriseSeeder();
            $seeder->setCommand($this);
            $seeder->run();

            $this->info('');
            $this->newLine();
            $this->info('╔══════════════════════════════════════════════════════════════╗');
            $this->info('║             ✅  GÉNÉRATION RÉUSSIE !                         ║');
            $this->info('╚══════════════════════════════════════════════════════════════╝');
            $this->info('');
            $this->info('💡 Les données de démonstration ont été générées avec succès.');
            $this->info('   Vous pouvez maintenant les utiliser pour tester l\'application.');
            $this->info('');

            return 0;
        } catch (\Exception $e) {
            $this->error('');
            $this->error('❌ Une erreur est survenue lors de la génération des données :');
            $this->error('   ' . $e->getMessage());
            $this->error('');
            $this->error('📍 Fichier : ' . $e->getFile());
            $this->error('📍 Ligne : ' . $e->getLine());
            $this->error('');

            if ($this->getOutput()->isVerbose()) {
                $this->error('Stack trace :');
                $this->error($e->getTraceAsString());
            }

            return 1;
        }
    }
}
