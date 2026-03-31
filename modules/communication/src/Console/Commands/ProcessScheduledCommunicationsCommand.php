<?php

namespace Asnec\Communication\Console\Commands;

use Asnec\Communication\App\Jobs\ProcessScheduledJob;
use Asnec\Tenants\App\Models\Tenant;
use Illuminate\Console\Command;

class ProcessScheduledCommunicationsCommand extends Command
{
    protected $signature   = 'communication:process-scheduled {--tenant= : Slug d\'un tenant spécifique}';
    protected $description = 'Traite les communications planifiées pour tous les tenants actifs (ou un seul)';

    public function handle(): int
    {
        $slugFilter = $this->option('tenant');

        $query = Tenant::where('status', 'active');

        if ($slugFilter) {
            $query->where('slug', $slugFilter);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->warn('Aucun tenant actif trouvé.');
            return self::SUCCESS;
        }

        foreach ($tenants as $tenant) {
            ProcessScheduledJob::dispatchNow($tenant->slug);
            $this->line("  → Job dispatché pour tenant : {$tenant->slug}");
        }

        $this->info("communications:process-scheduled — {$tenants->count()} tenant(s) traité(s).");

        return self::SUCCESS;
    }
}
