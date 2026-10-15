<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode tenant : multi (défaut) ou single
    |--------------------------------------------------------------------------
    |
    | En mode "single", le middleware ResolveTenant est bypassé et la
    | connexion 'tenant' pointe directement vers la DB master.
    | Utile pour expérimenter sans provisionner de tenant.
    |
    */
    'mode' => env('TENANT_MODE', 'multi'),

    /*
    |--------------------------------------------------------------------------
    | Base de données — Conventions de nommage
    |--------------------------------------------------------------------------
    |
    | Ces préfixes sont utilisés lors du provisioning pour nommer
    | automatiquement la DB et l'utilisateur MySQL de chaque tenant.
    |
    | DB tenant  : {DB_TENANT_DB_PREFIX}{slug}    ex: erp_tenant_clienta
    | User MySQL : {DB_TENANT_USER_PREFIX}{slug}  ex: user_tenant_clienta
    |
    */
    'db' => [
        'db_prefix'   => env('DB_TENANT_DB_PREFIX', 'erp_tenant_'),
        'user_prefix' => env('DB_TENANT_USER_PREFIX', 'user_tenant_'),
        // Hôtes autorisés pour les GRANT MySQL du tenant.
        // En local : 'localhost,127.0.0.1' | En prod (serveur séparé) : l'IP du serveur app
        'grant_hosts' => env('DB_TENANT_GRANT_HOSTS', 'localhost,127.0.0.1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | DNS — Automation sous-domaines tenant
    |--------------------------------------------------------------------------
    |
    | DNS_PROVIDER détermine le provider utilisé pour créer automatiquement
    | le sous-domaine de chaque tenant lors du provisioning.
    |
    | Valeurs possibles :
    |   cpanel      → tout hébergeur utilisant cPanel (o2Switch, LWS, Infomaniak...)
    |   cloudflare  → universel, recommandé si les DNS pointent vers Cloudflare
    |   none        → pas d'automation, création manuelle dans le panneau DNS
    |
    | Pour changer de provider : modifier DNS_PROVIDER dans .env. C'est tout.
    |
    */
    'dns' => [

        'provider' => env('DNS_PROVIDER', 'none'),

        // Domaine principal partagé entre tous les providers
        // ex : erp.com  →  clienta.erp.com, clientb.erp.com
        'zone' => env('DNS_ZONE', ''),

        // ── cPanel (o2Switch, LWS, Infomaniak, PlanetHoster, etc.) ──────────
        'cpanel' => [
            'host'      => env('DNS_CPANEL_HOST', ''),       // ex : pro1.o2switch.net
            'username'  => env('DNS_CPANEL_USERNAME', ''),   // identifiant cPanel
            'api_token' => env('DNS_CPANEL_API_TOKEN', ''),  // Menu cPanel > Manage API Tokens
        ],

        // ── Cloudflare (universel) ───────────────────────────────────────────
        'cloudflare' => [
            'api_token' => env('DNS_CLOUDFLARE_API_TOKEN', ''), // API Token (Zone > DNS > Edit)
            'zone_id'   => env('DNS_CLOUDFLARE_ZONE_ID', ''),   // Dashboard > domaine > colonne droite
        ],

    ],

];
