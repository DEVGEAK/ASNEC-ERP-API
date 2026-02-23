<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Database\Seeders\DemoEntrepriseSeeder;

class DemoClientEntrepriseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo-client:entreprise
                            {--leads=20 : Nombre de leads à créer}
                            {--opportunites=30 : Nombre d\'opportunités à créer}
                            {--factures=35 : Nombre de propositions commerciales (factures) à créer}
                            {--force : Force l\'exécution sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère des données de démonstration allégées pour démo client (même contenu que demo:entreprise, avec 20 leads, 30 opportunités, 35 factures)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║   🏭  DÉMO CLIENT - DONNÉES DE DÉMONSTRATION ENTREPRISE      ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->info('');

        $leads = (int) $this->option('leads');
        $opportunites = (int) $this->option('opportunites');
        $factures = (int) $this->option('factures');

        $this->warn('⚠️  Cette commande génère un jeu de données réduit pour démo client.');
        $this->info('');
        $this->info('📋 Volumes générés :');
        $this->info('   • Même référentiels que demo:entreprise (pays, villes, devises, plan comptable, taxes, entreprises, prestations, etc.)');
        $this->info("   • {$leads} leads");
        $this->info("   • {$opportunites} opportunités");
        $this->info("   • {$factures} propositions commerciales (factures pro-forma)");
        $this->info('   • Tiers, notes, contacts, activités, relances dérivés des leads');
        $this->info('');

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
            $seeder = new DemoEntrepriseSeeder();
            $seeder->maxLeads = $leads;
            $seeder->maxOpportunites = $opportunites;
            $seeder->maxFactures = $factures;
            $seeder->setCommand($this);
            $seeder->run();

            $this->info('');
            $this->newLine();
            $this->info('╔══════════════════════════════════════════════════════════════╗');
            $this->info('║             ✅  DÉMO CLIENT GÉNÉRÉE AVEC SUCCÈS !           ║');
            $this->info('╚══════════════════════════════════════════════════════════════╝');
            $this->info('');

            return 0;
        } catch (\Exception $e) {
            $this->error('');
            $this->error('❌ Une erreur est survenue :');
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
