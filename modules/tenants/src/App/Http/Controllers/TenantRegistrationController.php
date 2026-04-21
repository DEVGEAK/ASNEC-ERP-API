<?php

namespace Asnec\Tenants\App\Http\Controllers;

use Asnec\Tenants\App\Http\Requests\RegisterTenantRequest;
use Asnec\Tenants\App\Http\Requests\SetCustomDomainRequest;
use Asnec\Tenants\App\Jobs\ProvisionTenantJob;
use Asnec\Tenants\App\Models\Country;
use Asnec\Tenants\App\Models\Tenant;
use Asnec\Tenants\App\Services\TenantManager;
use App\Http\Controllers\ApiResponse;
use Illuminate\Support\Str;

class TenantRegistrationController extends ApiResponse
{
    /**
     * Génère un slug unique depuis le nom de l'entreprise.
     * Si "mon-entreprise" existe déjà, essaie "mon-entreprise-2", "mon-entreprise-3"...
     */
    private function generateUniqueSlug(string $companyName): string
    {
        $base = Str::slug($companyName);

        if (!Tenant::where('slug', $base)->exists()) {
            return $base;
        }

        $counter = 2;
        do {
            $candidate = $base . '-' . $counter++;
        } while (Tenant::where('slug', $candidate)->exists());

        return $candidate;
    }

    /**
     * Enregistre un nouveau tenant et déclenche le provisionnement asynchrone.
     */
    public function register(RegisterTenantRequest $request)
    {
        try {
            $slug = $request->filled('slug')
                ? $request->slug
                : $this->generateUniqueSlug($request->company_name);

            $country = Country::find($request->country_id);

            $tenant = Tenant::create([
                'name'                => $request->company_name,
                'slug'                => $slug,
                'email'               => $request->email,
                'phone'               => $request->phone,
                'website'             => $request->website,
                'country'             => $country?->name_fr,
                'country_id'          => $request->country_id,
                'custom_domain'       => $request->custom_domain,
                'db_host'             => config('database.connections.master.host'),
                'db_port'             => config('database.connections.master.port'),
                'db_name'             => config('tenants.db.db_prefix') . str_replace('-', '_', $slug),
                'db_username'         => config('database.connections.master.username'),
                'db_password'         => config('database.connections.master.password'),
                'status'              => 'suspended',
                'provisioning_status' => 'pending',
            ]);

            ProvisionTenantJob::dispatch(
                $tenant->id,
                $request->first_name,
                $request->last_name,
                $request->email,
                $request->password,
                $request->boolean('create_subdomain', false),
            );

            return $this->sendSuccessResponse(
                'Votre espace est en cours de création. Vous recevrez un email quand il sera prêt.',
                ['slug' => $tenant->slug]
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Retourne le statut de provisionnement d'un tenant par son slug.
     */
    public function info(string $slug)
    {
        $tenant = Tenant::where('slug', $slug)->where('status', 'active')->first();

        if (!$tenant) {
            return $this->sendErrorResponse('Tenant introuvable.', [], 404);
        }

        return $this->sendSuccessResponse('Informations tenant', [
            'name'      => $tenant->name,
            'slug'      => $tenant->slug,
            'subdomain' => $tenant->subdomain,
        ]);
    }

    public function status(string $slug)
    {
        $tenant = Tenant::where('slug', $slug)->first();

        if (!$tenant) {
            return $this->sendErrorResponse('Tenant introuvable.', [], 404);
        }

        $message = match ($tenant->provisioning_status) {
            'pending'      => 'En attente de traitement...',
            'provisioning' => 'Création en cours, cela peut prendre quelques minutes...',
            'ready'        => 'Votre espace est prêt. Vous pouvez vous connecter.',
            'failed'       => 'La création a échoué. Contactez le support.',
            default        => 'Statut inconnu.',
        };

        return $this->sendSuccessResponse('Statut récupéré', [
            'slug'                => $tenant->slug,
            'subdomain'           => $tenant->subdomain,
            'dns_status'          => $tenant->dns_status,
            'provisioning_status' => $tenant->provisioning_status,
            'ready'               => $tenant->provisioning_status === 'ready',
            'message'             => $message,
        ]);
    }

    /**
     * Définit ou met à jour le domaine personnalisé du tenant courant.
     */
    public function setCustomDomain(SetCustomDomainRequest $request)
    {
        try {
            /** @var Tenant $tenant */
            $tenant = app(TenantManager::class)->getTenant();

            // Mise à jour sur la connexion master (Tenant::$connection = 'master')
            Tenant::where('id', $tenant->id)->update(['custom_domain' => $request->domain]);

            return $this->sendSuccessResponse(
                'Domaine personnalisé configuré.',
                ['custom_domain' => $request->domain]
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
