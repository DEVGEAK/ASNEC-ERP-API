<?php

namespace Asnec\Tenants\App\Services\Dns;

use Asnec\Tenants\App\Interfaces\DnsProviderInterface;
use Illuminate\Support\Facades\Log;

/**
 * Provider DNS no-op — aucune automation.
 *
 * Utilisé quand DNS_PROVIDER=none (ou non défini).
 * Le sous-domaine doit être créé manuellement dans le panneau DNS.
 */
class NullDnsProvider implements DnsProviderInterface
{
    public function isConfigured(): bool
    {
        return true; // toujours "configuré" — c'est le fallback
    }

    public function createSubdomain(string $slug): bool
    {
        Log::info('[DNS:Null] Aucun provider configuré — créez manuellement le sous-domaine.', [
            'slug' => $slug,
        ]);
        return false;
    }

    public function deleteSubdomain(string $slug): bool
    {
        return false;
    }
}
