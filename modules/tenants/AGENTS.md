# AGENTS — Module Tenants

Module d'infrastructure SaaS. Gère l'isolation des données par client (database-per-tenant),
la résolution du tenant à chaque requête, le provisioning automatique et l'automation DNS.

---

## Rôle du module

Ce module est le **seul** à connaître la notion de tenant. Tous les autres modules ERP
ignorent complètement l'existence du multi-tenant — ils utilisent simplement la connexion
par défaut qui a été basculée par ce module.

---

## Structure

```
modules/tenants/src/
├── App/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── TenantRegistrationController.php  ← register, status, setCustomDomain
│   │   ├── Middleware/
│   │   │   └── ResolveTenant.php                 ← s'exécute en 1er sur chaque requête
│   │   └── Requests/
│   │       ├── RegisterTenantRequest.php
│   │       └── SetCustomDomainRequest.php
│   ├── Interfaces/
│   │   ├── TenantManagerInterface.php
│   │   ├── TenantAdministrationInterface.php
│   │   └── DnsProviderInterface.php              ← contrat des providers DNS
│   ├── Jobs/
│   │   └── ProvisionTenantJob.php                ← CREATE DB → DNS → migrate → email
│   ├── Mail/
│   │   ├── TenantReadyMail.php
│   │   └── TenantProvisioningFailedMail.php
│   ├── Models/
│   │   └── Tenant.php                            ← $connection = 'master' OBLIGATOIRE
│   ├── Services/
│   │   ├── TenantManager.php                     ← singleton, bascule la connexion DB
│   │   ├── TenantAdministrationService.php
│   │   └── Dns/
│   │       ├── DnsManager.php                    ← point d'entrée, lit DNS_PROVIDER
│   │       ├── CpanelDnsProvider.php             ← o2Switch, LWS, tout hébergeur cPanel
│   │       ├── CloudflareDnsProvider.php         ← universel
│   │       └── NullDnsProvider.php               ← pas d'automation
│   └── Traits/
│       └── TenantAwareJob.php                    ← trait pour les jobs en queue
├── Console/Commands/
│   ├── TenantCreateCommand.php
│   ├── TenantMigrateCommand.php
│   ├── TenantMigrateAllCommand.php
│   └── TenantSetupCommand.php
├── config/
│   └── tenants.php                               ← config DNS (mergée via ServiceProvider)
├── database/migrations/
│   ├── 2026_03_30_000001_create_tenants_table.php
│   ├── 2026_03_31_000001_alter_tenants_add_contact_fields.php
│   └── 2026_03_31_000002_alter_tenants_add_dns_columns.php
└── TenantsServiceProvider.php
```

---

## Architecture DB

```
DB MASTER (erp_api)
  tenants : id, name, slug, db_*, status, provisioning_status,
            email, phone, website, country, subdomain, dns_status, custom_domain

DB Tenant A (erp_tenant_clienta) — connexion dynamique
  toutes les tables ERP du client A
```

---

## Flux d'inscription public

```
POST /api/v1/public/tenants/register  (middleware: cors seulement)
  → Tenant créé (pending)
  → ProvisionTenantJob dispatché

ProvisionTenantJob
  1. provisioning_status = provisioning
  2. CREATE DATABASE erp_tenant_{slug}
  3. DnsManager::createSubdomain(slug)   ← non bloquant
  4. TenantManager::setTenant()
  5. php artisan migrate --database=tenant
  6. Personne + Agent + User admin
  7. switchToMaster()
  8. status = active, provisioning_status = ready
  9. TenantReadyMail envoyé

GET /api/v1/public/tenants/status/{slug}
  → retourne: provisioning_status, subdomain, dns_status, ready (bool)
```

---

## DNS automation — DnsManager

**Changer de fournisseur = modifier `DNS_PROVIDER` dans `.env`. Aucun code à toucher.**

| DNS_PROVIDER | Provider | Hébergeurs compatibles |
|---|---|---|
| `cpanel` | CpanelDnsProvider | o2Switch, LWS, Infomaniak, PlanetHoster... |
| `cloudflare` | CloudflareDnsProvider | Tout hébergeur (si DNS délégués à Cloudflare) |
| `none` | NullDnsProvider | Création DNS manuelle |

Variables `.env` requises :

```env
DNS_PROVIDER=cpanel
DNS_ZONE=erp.com

DNS_CPANEL_HOST=pro1.o2switch.net
DNS_CPANEL_USERNAME=mon-identifiant
DNS_CPANEL_API_TOKEN=xxx

# Ou pour Cloudflare :
DNS_CLOUDFLARE_API_TOKEN=xxx
DNS_CLOUDFLARE_ZONE_ID=xxx
```

L'étape DNS est **non bloquante** — un échec DNS ne stoppe pas le provisioning.
Logs disponibles : `[DNS:cPanel]`, `[DNS:Cloudflare]`, `[Provisioning] Étape DNS`.

---

## Composants clés

### `Tenant` model
- `$connection = 'master'` — NE JAMAIS RETIRER

### `TenantManager` (singleton)

```php
setTenant(Tenant $tenant)   // bascule vers tenant DB
switchToMaster()            // revenir à master
hasTenant(): bool
getTenant(): ?Tenant
```

### `TenantAwareJob` trait

```php
class MonJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    public function __construct()
    {
        $this->captureTenant(); // en DERNIER dans le constructeur
    }

    public function handle(): void
    {
        $this->bootTenant(); // en PREMIER dans handle()
    }
}
```

---

## Queue — Configuration obligatoire

```env
DB_QUEUE_CONNECTION=master
```

Sans ça, le worker cherche la table `jobs` dans la DB tenant après `bootTenant()` et crashe.

---

## Routes publiques (sans resolve.tenant)

```php
Route::prefix('api/v1/public/tenants')->middleware(['cors'])->group(function () {
    Route::post('/register', ...);
    Route::get('/status/{slug}', ...);
});
```

---

## Règles impératives

- `Tenant::$connection = 'master'` — seule exception aux modèles
- Pas de `$connection` sur les modèles métier
- Pas de `DB::connection('mysql')` dans le code métier
- Routes publiques (register, status) → sans `resolve.tenant`
- Toute autre route → `resolve.tenant` obligatoire
- Tout job touchant la DB tenant → trait `TenantAwareJob`
- `Mail::queue()` interdit dans un job → utiliser `Mail::send()`
- Après tout déploiement : `php artisan queue:restart` + `php artisan config:clear`
