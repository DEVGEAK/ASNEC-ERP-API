<?php

namespace Asnec\Tenants\App\Jobs;

use Asnec\Communication\App\Services\CommunicationManager;
use Asnec\Tenants\App\Mail\TenantProvisioningFailedMail;
use Asnec\Tenants\App\Mail\TenantReadyMail;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\Dns\DnsManager;
use Asnec\Tenants\App\Services\TenantManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ProvisionTenantJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    /**
     * Nombre de tentatives maximum avant que le job soit considéré comme échoué.
     */
    public int $tries = 1;

    public string $queue = 'default';

    public function __construct(
        public int    $tenantId,
        public string $adminFirstName,
        public string $adminLastName,
        public string $adminEmail,
        public string $adminPassword,
        public bool   $createSubdomain = false,
    ) {}

    public function handle(): void
    {
        /** @var Tenant $tenant */
        $tenant = Tenant::findOrFail($this->tenantId);

        try {
            // 1. Marquer comme en cours
            $tenant->update(['provisioning_status' => 'provisioning']);

            // 2. Créer la base de données MySQL dédiée
            DB::connection('master')->statement(
                "CREATE DATABASE IF NOT EXISTS `{$tenant->db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );

            // 2c. Créer un utilisateur MySQL dédié pour ce tenant
            $tenantDbUser     = config('tenants.db.user_prefix') . $tenant->slug;
            $tenantDbPassword = Str::random(32);

            $grantHosts = array_map('trim', explode(',', config('tenants.db.grant_hosts', 'localhost')));

            foreach ($grantHosts as $grantHost) {
                DB::connection('master')->statement(
                    "CREATE USER IF NOT EXISTS '{$tenantDbUser}'@'{$grantHost}' IDENTIFIED BY '{$tenantDbPassword}'"
                );
                DB::connection('master')->statement(
                    "GRANT ALL PRIVILEGES ON `{$tenant->db_name}`.* TO '{$tenantDbUser}'@'{$grantHost}'"
                );
            }

            // Stocker les credentials dédiés dans le tenant (db_password chiffré via cast)
            $tenant->update([
                'db_username' => $tenantDbUser,
                'db_password' => $tenantDbPassword,
            ]);

            // 2b. Créer l'enregistrement DNS (CNAME {slug}.domain → domain)
            // Non bloquant : un échec DNS ne stoppe pas le provisioning
            // Uniquement si le tenant a demandé un sous-domaine dédié (create_subdomain = true)
            if ($this->createSubdomain) {
                $dns          = app(DnsManager::class);
                $dnsProvider  = $dns->getProviderName();
                $dnsZone      = config('tenants.dns.zone', '');

                Log::info('[Provisioning] Étape DNS.', [
                    'tenant'       => $tenant->slug,
                    'dns_provider' => $dnsProvider,
                    'dns_zone'     => $dnsZone ?: '(vide — DNS_ZONE non défini)',
                    'configured'   => $dns->isConfigured() ? 'oui' : 'non',
                ]);

                if ($dnsProvider !== 'none') {
                    if (!$dns->isConfigured()) {
                        Log::warning('[Provisioning] DNS provider non configuré — vérifiez les variables DNS_* dans .env.', [
                            'tenant'       => $tenant->slug,
                            'dns_provider' => $dnsProvider,
                        ]);
                    } else {
                        $dnsCreated = $dns->createSubdomain($tenant->slug);
                        $tenant->update([
                            'subdomain'  => $tenant->slug . '.' . $dnsZone,
                            'dns_status' => $dnsCreated ? 'created' : 'failed',
                        ]);
                        Log::info('[Provisioning] DNS terminé.', [
                            'tenant'     => $tenant->slug,
                            'subdomain'  => $tenant->slug . '.' . $dnsZone,
                            'dns_status' => $dnsCreated ? 'created' : 'failed',
                        ]);
                    }
                }
            } else {
                Log::info('[Provisioning] Étape DNS ignorée — domaine par défaut utilisé.', ['tenant' => $tenant->slug]);
            }

            // 3. Basculer sur la DB du tenant
            app(TenantManager::class)->setTenant($tenant);

            // 4. Exécuter toutes les migrations tenant
            Artisan::call('migrate', ['--database' => 'tenant', '--force' => true]);

            // 4b. Créer le client Passport (personal access) dans la DB tenant
            Artisan::call('passport:client', [
                '--personal'       => true,
                '--name'           => 'Personal Access Client',
                '--no-interaction' => true,
            ]);

            // 4c. Seeder les modules et permissions de base
            Artisan::call('db:seed', ['--class' => \Asnec\Referentiels\database\seeders\ModuleSeeder::class, '--force' => true]);
            Artisan::call('db:seed', ['--class' => \Asnec\Referentiels\database\seeders\PermissionSeeder::class, '--force' => true]);

            // 5. Créer les rôles de base du tenant
            $rolesData = [
                ['name' => 'System',           'description' => 'Administrateur Système',    'code_role_sys' => 'SYS-ADM'],
                ['name' => 'Admin-Entreprise', 'description' => 'Administrateur Entreprise', 'code_role_sys' => 'ADM-ENT'],
                ['name' => 'Comptable',        'description' => 'Comptable',                 'code_role_sys' => 'CPT-RES'],
                ['name' => 'Commercial',       'description' => 'Responsable Commercial',    'code_role_sys' => 'COM-RES'],
            ];

            foreach ($rolesData as $roleData) {
                \Asnec\Referentiels\App\Models\Role::firstOrCreate(
                    ['code_role_sys' => $roleData['code_role_sys']],
                    $roleData
                );
            }

            $roleSystem = \Asnec\Referentiels\App\Models\Role::where('code_role_sys', 'SYS-ADM')->first();

            // Attacher toutes les permissions au rôle System
            if ($roleSystem) {
                $allPermissions = \Asnec\Referentiels\App\Models\Permission::pluck('id');
                $roleSystem->permissions()->sync($allPermissions);
            }

            // 6. Créer l'utilisateur administrateur (Personne → Agent → User)
            $personne = \App\Models\Personne::create([
                'nom'    => $this->adminLastName,
                'prenom' => $this->adminFirstName,
                'sexe'   => 'M',
            ]);

            $agent = \App\Models\Agent::create([
                'personne_id' => $personne->id,
            ]);

            $adminUser = \Asnec\Users\App\Models\User::create([
                'username' => $this->adminEmail,
                'email'    => $this->adminEmail,
                'password' => $this->adminPassword,
                'agent_id' => $agent->id,
                'status'   => 'active',
            ]);

            // Assigner le rôle System à l'administrateur
            if ($roleSystem) {
                $adminUser->roles()->attach($roleSystem->id);
            }

            // 7. Revenir à la master DB
            app(TenantManager::class)->switchToMaster();

            // 7b. Initialiser le référentiel de base de l'entreprise (plan comptable, journaux, taxes, etc.)
            try {
                $setupExitCode = Artisan::call('setup:entreprise', [
                    '--tenant' => $tenant->slug,
                    '--force'  => true,
                ]);
                $setupOutput = Artisan::output();

                if ($setupExitCode !== 0) {
                    Log::warning('[Provisioning] setup:entreprise a échoué — le référentiel de base est peut-être incomplet.', [
                        'tenant'    => $tenant->slug,
                        'exit_code' => $setupExitCode,
                        'output'    => $setupOutput,
                    ]);
                } else {
                    Log::info('[Provisioning] setup:entreprise terminé avec succès.', [
                        'tenant' => $tenant->slug,
                    ]);
                }
            } catch (\Throwable $setupException) {
                Log::error('[Provisioning] setup:entreprise a levé une exception — provisioning continue quand même.', [
                    'tenant' => $tenant->slug,
                    'error'  => $setupException->getMessage(),
                    'file'   => $setupException->getFile(),
                    'line'   => $setupException->getLine(),
                ]);
            } finally {
                // S'assurer qu'on est bien sur master après setup:entreprise
                app(TenantManager::class)->switchToMaster();
            }

            // 8. Marquer le tenant comme prêt et actif
            $tenant->update([
                'provisioning_status' => 'ready',
                'status'              => 'active',
            ]);

            // 9. Notifier l'administrateur via CommunicationManager (même canal que le CRM — Brevo)
            try {
                app(TenantManager::class)->setTenant($tenant);
                $mailable = new TenantReadyMail($tenant, $this->adminEmail);
                app(CommunicationManager::class)->send(
                    'email',
                    $this->adminEmail,
                    $mailable->render(),
                    [
                        'subject'      => 'Votre espace ' . config('app.name') . ' est prêt !',
                        'content_type' => 'html',
                    ]
                );
            } catch (\Throwable $mailException) {
                Log::warning('[Provisioning] Échec envoi email — provisioning reste valide.', [
                    'tenant' => $tenant->slug,
                    'error'  => $mailException->getMessage(),
                    'file'   => $mailException->getFile(),
                    'line'   => $mailException->getLine(),
                ]);
            } finally {
                app(TenantManager::class)->switchToMaster();
            }

        } catch (\Throwable $e) {
            // Toujours revenir à la master DB avant de traiter l'erreur
            app(TenantManager::class)->switchToMaster();

            // Recharger le tenant depuis la master pour s'assurer qu'il existe
            $tenant = Tenant::find($this->tenantId);

            if ($tenant) {
                $tenant->update([
                    'provisioning_status' => 'failed',
                    'provisioning_error'  => $e->getMessage(),
                ]);

                try {
                    Mail::to($this->adminEmail)->send(
                        new TenantProvisioningFailedMail($tenant, $this->adminEmail, $e->getMessage())
                    );
                } catch (\Throwable) {
                    // Ignorer les erreurs d'envoi de mail en cas d'échec
                }
            }

            throw $e;
        }
    }

    /**
     * Gestion des jobs qui ont définitivement échoué (après épuisement des tentatives).
     */
    public function failed(\Throwable $exception): void
    {
        app(TenantManager::class)->switchToMaster();

        $tenant = Tenant::find($this->tenantId);

        if ($tenant && $tenant->provisioning_status !== 'failed') {
            $tenant->update([
                'provisioning_status' => 'failed',
                'provisioning_error'  => $exception->getMessage(),
            ]);
        }
    }
}
