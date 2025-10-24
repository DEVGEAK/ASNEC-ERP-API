<?php

namespace Asnec\Crm\App\Console\Commands;

use Illuminate\Console\Command;
use Asnec\Crm\Database\Seeders\CrmSeeder;

class SeedCrmCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crm:seed {--fresh : Vider toutes les tables CRM avant de seeder}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer les données de test pour le module CRM';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║          🌱 SEEDING MODULE CRM - DONNÉES DE TEST           ║');
        $this->info('╚════════════════════════════════════════════════════════════╝');
        $this->newLine();

        if ($this->option('fresh')) {
            if ($this->confirm('⚠️  ATTENTION: Toutes les données CRM existantes seront supprimées. Continuer?', false)) {
                $this->info('🗑️  Suppression des données existantes...');
                $this->truncateTables();
                $this->newLine();
            } else {
                $this->info('❌ Opération annulée.');
                return 0;
            }
        }

        // Exécuter le seeder
        $seeder = new CrmSeeder();
        $seeder->setCommand($this);
        $seeder->run();

        $this->newLine();
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║          ✅ SEEDING TERMINÉ AVEC SUCCÈS!                   ║');
        $this->info('╚════════════════════════════════════════════════════════════╝');
        $this->newLine();

        $this->displayStatistics();

        return 0;
    }

    /**
     * Vider toutes les tables CRM
     */
    private function truncateTables(): void
    {
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $tables = [
            'historique_leads',
            'lead_contacts',
            'activite_crm',
            'suivi_relances_tiers',
            'notes',
            'leads_agents',
            'leads',
            'villes',
            'pays',
            'objet_relances',
            'type_note_tiers',
            'type_relance_tiers',
            'type_activites_tiers',
            'secteur_activites_tiers',
            'source_leads',
        ];

        foreach ($tables as $table) {
            try {
                \DB::table($table)->truncate();
                $this->line("  ✓ Table '{$table}' vidée");
            } catch (\Exception $e) {
                $this->warn("  ⚠ Erreur lors du vidage de '{$table}': " . $e->getMessage());
            }
        }

        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Afficher les statistiques des données créées
     */
    private function displayStatistics(): void
    {
        $stats = [
            ['Table', 'Nombre d\'enregistrements'],
            ['─────────────────────────────', '───────────────────────────'],
            ['source_leads', \DB::table('source_leads')->count()],
            ['secteur_activites_tiers', \DB::table('secteur_activites_tiers')->count()],
            ['type_activites_tiers', \DB::table('type_activites_tiers')->count()],
            ['type_relance_tiers', \DB::table('type_relance_tiers')->count()],
            ['type_note_tiers', \DB::table('type_note_tiers')->count()],
            ['objet_relances', \DB::table('objet_relances')->count()],
            ['pays', \DB::table('pays')->count()],
            ['villes', \DB::table('villes')->count()],
            ['leads', \DB::table('leads')->count()],
            ['leads_agents', \DB::table('leads_agents')->count()],
            ['notes', \DB::table('notes')->count()],
            ['suivi_relances_tiers', \DB::table('suivi_relances_tiers')->count()],
            ['activite_crm', \DB::table('activite_crm')->count()],
            ['lead_contacts', \DB::table('lead_contacts')->count()],
            ['historique_leads', \DB::table('historique_leads')->count()],
        ];

        $this->table($stats[0], array_slice($stats, 2));
        
        $this->newLine();
        $this->info('📊 Vous pouvez maintenant utiliser ces données de test dans votre application CRM!');
        $this->newLine();
    }
}

