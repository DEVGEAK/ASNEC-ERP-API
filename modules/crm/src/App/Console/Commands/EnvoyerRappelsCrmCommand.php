<?php

namespace Asnec\Crm\App\Console\Commands;

use Asnec\Crm\App\Services\RappelCrmService;
use Illuminate\Console\Command;

class EnvoyerRappelsCrmCommand extends Command
{
    protected $signature = 'crm:envoyer-rappels
                            {--dry-run : Simulation — affiche les résultats sans dispatcher les jobs}';

    protected $description = 'Envoyer les rappels CRM du jour (activités et relances planifiées J et J-1)';

    public function handle(RappelCrmService $service): int
    {
        $dryRun = $this->option('dry-run');

        $this->info('');
        $this->info('╔══════════════════════════════════════════╗');
        $this->info('║       Rappels CRM — ' . now()->format('d/m/Y H:i') . '       ║');
        $this->info('╚══════════════════════════════════════════╝');

        if ($dryRun) {
            $this->warn('  [DRY RUN] Mode simulation — aucun envoi effectif');
            // En dry-run on retourne sans traitement réel
            $this->info('  Rappels potentiels calculés (sans envoi) :');
            $this->table(
                ['Type', 'Délai', 'Comptage'],
                [
                    ['Activités', 'Aujourd\'hui (J)', 'Non calculé (dry-run)'],
                    ['Activités', 'Demain (J-1)',     'Non calculé (dry-run)'],
                    ['Relances',  'Aujourd\'hui (J)', 'Non calculé (dry-run)'],
                    ['Relances',  'Demain (J-1)',     'Non calculé (dry-run)'],
                ]
            );
            return Command::SUCCESS;
        }

        $resultats = $service->traiterTousLesRappels();

        $total = array_sum($resultats);

        $this->table(
            ['Type', 'Délai', 'Rappels envoyés'],
            [
                ['Activités', 'Aujourd\'hui (J)', $resultats['activites_j']],
                ['Activités', 'Demain (J-1)',     $resultats['activites_j_m1']],
                ['Relances',  'Aujourd\'hui (J)', $resultats['relances_j']],
                ['Relances',  'Demain (J-1)',     $resultats['relances_j_m1']],
            ]
        );

        if ($total > 0) {
            $this->info("  ✓ Total : {$total} rappel(s) dispatché(s) en queue.");
        } else {
            $this->line('  ℹ Aucune activité ou relance à rappeler pour ce créneau.');
        }

        $this->info('');

        return Command::SUCCESS;
    }
}
