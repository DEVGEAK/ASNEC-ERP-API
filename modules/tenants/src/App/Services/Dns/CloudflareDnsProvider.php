<?php

namespace Asnec\Tenants\App\Services\Dns;

use Asnec\Tenants\App\Interfaces\DnsProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Provider DNS via l'API Cloudflare v4.
 *
 * Provider universel : fonctionne peu importe l'hébergeur (o2Switch, LWS,
 * Hostinger, OVH, Hetzner, AWS, etc.) du moment que les DNS du domaine
 * pointent vers les nameservers Cloudflare.
 *
 * Variables .env requises :
 *   DNS_CLOUDFLARE_API_TOKEN  — API Token Cloudflare (permission : Zone > DNS > Edit)
 *   DNS_CLOUDFLARE_ZONE_ID    — Zone ID du domaine (Dashboard > domaine > colonne de droite)
 *   DNS_ZONE                  — domaine principal, ex : erp.com
 *
 * Crée un enregistrement CNAME : {slug}.erp.com  →  {slug}.erp.com (proxied via Cloudflare).
 */
class CloudflareDnsProvider implements DnsProviderInterface
{
    private const API_BASE = 'https://api.cloudflare.com/client/v4';

    private string $apiToken;
    private string $zoneId;
    private string $zone;

    public function __construct()
    {
        $this->apiToken = config('tenants.dns.cloudflare.api_token', '');
        $this->zoneId   = config('tenants.dns.cloudflare.zone_id', '');
        $this->zone     = config('tenants.dns.zone', '');
    }

    public function isConfigured(): bool
    {
        return $this->apiToken !== ''
            && $this->zoneId !== ''
            && $this->zone !== '';
    }

    public function createSubdomain(string $slug): bool
    {
        if (!$this->isConfigured()) {
            Log::info('[DNS:Cloudflare] Non configuré — sous-domaine ignoré.', ['slug' => $slug]);
            return false;
        }

        $subdomain = "{$slug}.{$this->zone}";

        try {
            $response = Http::withToken($this->apiToken)
                ->timeout(15)
                ->post(self::API_BASE . "/zones/{$this->zoneId}/dns_records", [
                    'type'    => 'CNAME',
                    'name'    => $subdomain,
                    'content' => $this->zone,   // pointe vers le domaine racine
                    'ttl'     => 1,             // 1 = Auto (géré par Cloudflare)
                    'proxied' => true,          // passe par le proxy Cloudflare (CDN + DDoS)
                ]);

            $data = $response->json();

            if ($response->successful() && ($data['success'] ?? false)) {
                Log::info('[DNS:Cloudflare] CNAME créé.', [
                    'subdomain' => $subdomain,
                    'record_id' => $data['result']['id'] ?? null,
                ]);
                return true;
            }

            Log::warning('[DNS:Cloudflare] Échec création.', [
                'subdomain'   => $subdomain,
                'errors'      => $data['errors'] ?? [],
                'http_status' => $response->status(),
            ]);
            return false;

        } catch (\Throwable $e) {
            Log::error('[DNS:Cloudflare] Exception.', ['subdomain' => $subdomain, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function deleteSubdomain(string $slug): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $subdomain = "{$slug}.{$this->zone}";

        try {
            // Chercher l'enregistrement par nom
            $listResponse = Http::withToken($this->apiToken)
                ->timeout(15)
                ->get(self::API_BASE . "/zones/{$this->zoneId}/dns_records", [
                    'type' => 'CNAME',
                    'name' => $subdomain,
                ]);

            $records = $listResponse->json('result', []);

            if (empty($records)) {
                Log::info('[DNS:Cloudflare] Enregistrement introuvable.', ['subdomain' => $subdomain]);
                return false;
            }

            $recordId = $records[0]['id'];

            $deleteResponse = Http::withToken($this->apiToken)
                ->timeout(15)
                ->delete(self::API_BASE . "/zones/{$this->zoneId}/dns_records/{$recordId}");

            $data = $deleteResponse->json();

            if ($deleteResponse->successful() && ($data['success'] ?? false)) {
                Log::info('[DNS:Cloudflare] CNAME supprimé.', ['subdomain' => $subdomain]);
                return true;
            }

            Log::warning('[DNS:Cloudflare] Échec suppression.', [
                'subdomain' => $subdomain,
                'errors'    => $data['errors'] ?? [],
            ]);
            return false;

        } catch (\Throwable $e) {
            Log::error('[DNS:Cloudflare] Exception suppression.', ['subdomain' => $subdomain, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
