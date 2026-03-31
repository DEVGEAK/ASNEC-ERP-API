<?php

namespace Asnec\Tenants\App\Services\Dns;

use Asnec\Tenants\App\Interfaces\DnsProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Provider DNS via l'API cPanel (UAPI).
 *
 * Compatible avec tous les hébergeurs utilisant cPanel :
 * o2Switch, LWS, Infomaniak, PlanetHoster, HostPapa, GreenGeeks, etc.
 *
 * Variables .env requises :
 *   DNS_CPANEL_HOST       — ex : pro1.o2switch.net
 *   DNS_CPANEL_USERNAME   — identifiant cPanel
 *   DNS_CPANEL_API_TOKEN  — jeton API généré dans cPanel > Manage API Tokens
 *   DNS_ZONE              — domaine principal, ex : erp.com
 */
class CpanelDnsProvider implements DnsProviderInterface
{
    private string $host;
    private string $username;
    private string $apiToken;
    private string $zone;

    public function __construct()
    {
        $this->host     = config('tenants.dns.cpanel.host', '');
        $this->username = config('tenants.dns.cpanel.username', '');
        $this->apiToken = config('tenants.dns.cpanel.api_token', '');
        $this->zone     = config('tenants.dns.zone', '');
    }

    public function isConfigured(): bool
    {
        $configured = $this->host !== ''
            && $this->username !== ''
            && $this->apiToken !== ''
            && $this->zone !== '';

        if (!$configured) {
            Log::warning('[DNS:cPanel] Configuration incomplète.', [
                'host'       => $this->host ?: '(vide)',
                'username'   => $this->username ?: '(vide)',
                'api_token'  => $this->apiToken ? '***' : '(vide)',
                'zone'       => $this->zone ?: '(vide — DNS_ZONE manquant)',
            ]);
        }

        return $configured;
    }

    public function createSubdomain(string $slug): bool
    {
        if (!$this->isConfigured()) {
            Log::info('[DNS:cPanel] Non configuré — sous-domaine ignoré.', ['slug' => $slug]);
            return false;
        }

        $subdomain = "{$slug}.{$this->zone}";

        // cPanel API2 (ZoneEdit::add_zone_record) — plus fiable que UAPI DNS::add_zone_record
        // qui n'existe pas sur certaines versions cPanel (o2Switch, etc.)
        $url     = "https://{$this->host}:2083/json-api/cpanel";
        $payload = [
            'cpanel_jsonapi_module'     => 'ZoneEdit',
            'cpanel_jsonapi_func'       => 'add_zone_record',
            'cpanel_jsonapi_apiversion' => '2',
            'domain'                    => $this->zone,
            'name'                      => $slug,
            'type'                      => 'CNAME',
            'cname'                     => $this->zone . '.',
            'ttl'                       => 3600,
        ];

        Log::info('[DNS:cPanel] Envoi requête.', [
            'url'       => $url,
            'subdomain' => $subdomain,
            'payload'   => $payload,
        ]);

        try {
            $response = Http::withHeaders([
                'Authorization' => "cpanel {$this->username}:{$this->apiToken}",
            ])
            ->timeout(15)
            ->withoutVerifying()
            ->get($url, $payload);

            $data = $response->json();

            Log::info('[DNS:cPanel] Réponse reçue.', [
                'http_status' => $response->status(),
                'body'        => $data,
            ]);

            // Réponse API2 : {"cpanelresult": {"data": [{"result": 1}]}}
            // result peut être int 1 ou string "1" selon la version cPanel
            $result = $data['cpanelresult']['data'][0]['result'] ?? 0;

            if ($response->successful() && (int) $result === 1) {
                Log::info('[DNS:cPanel] CNAME créé avec succès.', ['subdomain' => $subdomain]);
                return true;
            }

            $errors = $data['cpanelresult']['data'][0]['reason']
                ?? $data['cpanelresult']['error']
                ?? 'Réponse inattendue';

            Log::warning('[DNS:cPanel] Échec création.', [
                'subdomain'    => $subdomain,
                'errors'       => $errors,
                'http_status'  => $response->status(),
                'raw_response' => $data,   // log complet pour diagnostic
            ]);
            return false;

        } catch (\Throwable $e) {
            Log::error('[DNS:cPanel] Exception.', [
                'subdomain' => $subdomain,
                'error'     => $e->getMessage(),
                'class'     => get_class($e),
            ]);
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
            $listResponse = Http::withHeaders([
                'Authorization' => "cpanel {$this->username}:{$this->apiToken}",
            ])
            ->timeout(15)
            ->withoutVerifying()
            ->get("https://{$this->host}:2083/execute/DNS/parse_zone", ['zone' => $this->zone]);

            $lineIndex = null;
            foreach ($listResponse->json('data', []) as $record) {
                if (
                    ($record['type'] ?? '') === 'CNAME' &&
                    rtrim($record['name'] ?? '', '.') === $subdomain
                ) {
                    $lineIndex = $record['line_index'] ?? null;
                    break;
                }
            }

            if ($lineIndex === null) {
                Log::info('[DNS:cPanel] Enregistrement introuvable.', ['subdomain' => $subdomain]);
                return false;
            }

            $response = Http::withHeaders([
                'Authorization' => "cpanel {$this->username}:{$this->apiToken}",
            ])
            ->timeout(15)
            ->withoutVerifying()
            ->get("https://{$this->host}:2083/execute/DNS/remove_zone_record", [
                'zone'       => $this->zone,
                'line_index' => $lineIndex,
            ]);

            $data = $response->json();

            if ($response->successful() && ($data['status'] ?? 0) === 1) {
                Log::info('[DNS:cPanel] CNAME supprimé.', ['subdomain' => $subdomain]);
                return true;
            }

            Log::warning('[DNS:cPanel] Échec suppression.', [
                'subdomain' => $subdomain,
                'errors'    => $data['errors'] ?? 'Réponse inattendue',
            ]);
            return false;

        } catch (\Throwable $e) {
            Log::error('[DNS:cPanel] Exception suppression.', ['subdomain' => $subdomain, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
