<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MasterFreshCommand extends Command
{
    protected $signature = 'master:fresh {--force : Bypass confirmation}';

    protected $description = 'Fresh la base master (uniquement les migrations master + tenants)';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Cette opération va supprimer toutes les tables master. Continuer ?')) {
            $this->line('Annulé.');
            return self::SUCCESS;
        }

        $this->info('Fresh de la base master...');

        Artisan::call('migrate:fresh', [
            '--database' => 'master',
            '--force'    => true,
            '--path'     => [
                'database/migrations/master',
                'modules/tenants/src/database/migrations',
            ],
        ]);

        $this->line(Artisan::output());

        $this->info('Base master réinitialisée.');

        return self::SUCCESS;
    }
}
