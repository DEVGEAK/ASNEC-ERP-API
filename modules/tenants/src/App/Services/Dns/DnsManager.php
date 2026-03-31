<?php

namespace Asnec\Tenants\App\Services\Dns;

use Asnec\Tenants\App\Interfaces\DnsProviderInterface;
use Illuminate\Support\Facades\Log;

/**
 * Point d'entrée unique pour la gestion DNS des sous-domaines tenant.
 *
 * Lit DNS_PROVIDER dans .env et délègue au bon provider :
 *   DNS_PROVIDER=cpanel      → CpanelDnsProvider  (o2Switch, LWS, tout hébergeur cPanel)
 *   DNS_PROVIDER=cloudflare  → CloudflareDnsProvider (universel, recommandé)
 *   DNS_PROVIDER=none        → NullDnsProvider (pas d'automation, création manuelle)
 *
 * Changer de provider = changer une seule ligne dans .env. Aucun code à modifier.
 */
class DnsManager implements DnsProviderInterface
{
    private DnsProviderInterface $provider;

    public function __construct()
    {
        $this->provider = $this->resolveProvider(config('tenants.dns.provider', 'none'));
    }

    private function resolveProvider(string $name): DnsProviderInterface
    {
        return match (strtolower($name)) {
            'cpanel'     => new CpanelDnsProvider(),
            'cloudflare' => new CloudflareDnsProvider(),
            default      => new NullDnsProvider(),
        };
    }

    /**
     * Retourne le nom du provider actif (utile pour les logs et le debug).
     */
    public function getProviderName(): string
    {
        return config('tenants.dns.provider', 'none');
    }

    public function isConfigured(): bool
    {
        return $this->provider->isConfigured();
    }

    public function createSubdomain(string $slug): bool
    {
        $provider = $this->getProviderName();

        if ($provider === 'none') {
            Log::info('[DNS] Provider = none — sous-domaine à créer manuellement.', ['slug' => $slug]);
            return false;
        }

        Log::info("[DNS] Création sous-domaine via provider [{$provider}].", ['slug' => $slug]);
        return $this->provider->createSubdomain($slug);
    }

    public function deleteSubdomain(string $slug): bool
    {
        return $this->provider->deleteSubdomain($slug);
    }
}
