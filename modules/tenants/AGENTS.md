# AGENTS — Module Tenants

Module d'infrastructure SaaS. Gère l'isolation des données par client (database-per-tenant),
la résolution du tenant à chaque requête, et les commandes de provisioning.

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
│   ├── Http/Middleware/
│   │   └── ResolveTenant.php           ← s'exécute en 1er sur chaque requête
│   ├── Interfaces/
│   │   └── TenantManagerInterface.php
│   ├── Models/
│   │   └── Tenant.php                  ← $connection = 'master' OBLIGATOIRE
│   ├── Services/
│   │   └── TenantManager.php           ← singleton, bascule la connexion DB
│   └── Traits/
│       └── TenantAwareJob.php          ← trait pour les jobs en queue
├── Console/Commands/
│   ├── TenantCreateCommand.php         ← tenant:create
│   ├── TenantMigrateCommand.php        ← tenant:migrate
│   ├── TenantMigrateAllCommand.php     ← tenant:migrate-all
│   └── TenantSetupCommand.php          ← tenant:setup (provisioning complet)
├── database/migrations/
│   └── 2026_03_30_000001_create_tenants_table.php  ← master DB uniquement
└── TenantsServiceProvider.php
```

---

## Architecture DB

```
DB MASTER (erp_api) — connexion 'master'
  └── tenants : id, name, slug, db_host, db_port, db_name, db_username, db_password, status

DB Tenant A (erp_tenant_clienta) — connexion 'tenant' dynamique
  └── toutes les tables ERP du client A

DB Tenant B (erp_tenant_clientb) — connexion 'tenant' dynamique
  └── toutes les tables ERP du client B
```

---

## Flux d'une requête

```
1. Header X-Tenant: clienta  (dev)  ou  sous-domaine clienta.erp.com  (prod)
2. ResolveTenant  → lit slug → Tenant::where('slug') sur master DB
3. TenantManager::setTenant() → configure connexion 'tenant' → bascule default
4. auth:api + check.token.expiration → interrogent la DB tenant
5. Controllers / Services / Models → tout va dans la DB tenant
```

---

## Composants clés

### `Tenant` model
- `$connection = 'master'` — NE JAMAIS RETIRER
- Toujours dans la master DB, même si la connexion par défaut est `tenant`

### `TenantManager` (singleton)
```php
setTenant(Tenant $tenant)   // configure + bascule vers tenant DB
switchToMaster()            // revenir à master (pour les commandes Artisan)
hasTenant(): bool           // vérifier si le contexte est résolu
getTenant(): ?Tenant        // récupérer le tenant courant
```

### `ResolveTenant` middleware
- Alias : `resolve.tenant`
- Doit être **avant** `auth:api` dans tous les groupes de routes
- Identification : sous-domaine (prod) ou header `X-Tenant` (dev)

### `TenantAwareJob` trait
À utiliser sur **tout job ShouldQueue qui interroge la DB tenant**.

```php
use Asnec\Tenants\App\Traits\TenantAwareJob;

class MonJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    public function __construct(/* ... */)
    {
        // ... initialisation
        $this->captureTenant(); // toujours en DERNIER dans le constructeur
    }

    public function handle(): void
    {
        $this->bootTenant(); // toujours en PREMIER dans handle()
        // ... logique métier
    }
}
```

**Pourquoi** : quand le worker exécute un job, la connexion par défaut est `master` (ou celle du job précédent). `bootTenant()` recharge le tenant depuis son slug sérialisé et rebascule la connexion vers la bonne DB tenant.

**Règle** : à l'intérieur d'un job, utiliser `Mail::send()` et **jamais** `Mail::queue()`.
`Mail::queue()` crée un job Laravel interne sans `TenantAwareJob` → connexion incorrecte.

---

## Queue — Configuration

La table `jobs`, `job_batches` et `failed_jobs` doit être dans la **master DB**.

```
# config/queue.php
'connection' => env('DB_QUEUE_CONNECTION', 'master')
'batching.database' => 'master'
'failed.database'   => 'master'

# .env
DB_QUEUE_CONNECTION=master
```

**Pourquoi** : après `bootTenant()`, la connexion par défaut est `tenant`. Sans ancrage explicite sur `master`, le worker chercherait la table `jobs` dans la DB tenant (inexistante) et crasherait après chaque job.

---

## Broadcasting — Auth

Le endpoint `/broadcasting/auth` est configuré dans `routes/channels.php` :

```php
Broadcast::routes(['middleware' => ['api', 'resolve.tenant', 'check.token.expiration']]);
```

Les callbacks `Broadcast::channel()` interrogent la DB tenant (`Message`, `Entreprise`, etc.).
Sans `resolve.tenant`, l'auth des canaux échouerait car aucune connexion tenant ne serait établie.

---

## Commandes Artisan

```bash
# Créer un tenant + sa DB MySQL
php artisan tenant:create "Nom Client" slug --db=erp_tenant_slug

# Migrer un tenant
php artisan tenant:migrate slug

# Migrer tous les tenants actifs
php artisan tenant:migrate-all

# Provisioning complet (create + migrate + seed optionnel)
php artisan tenant:setup slug --name="Nom Client" --seed

# Première installation : créer la table tenants dans master
php artisan migrate --database=master
```

---

## Règles impératives

- `Tenant::$connection = 'master'` — exception unique à la règle "pas de $connection dans les modèles"
- Ne jamais ajouter `$connection` aux modèles métier (Facture, User, Agent...)
- Ne jamais hardcoder `DB::connection('mysql')` dans le code métier
- Toute route doit avoir `resolve.tenant` dans son middleware
- La migration `create_tenants_table` utilise `Schema::connection('master')` — ne pas modifier
- Tout job `ShouldQueue` qui touche la DB tenant doit utiliser le trait `TenantAwareJob`
- Dans un job, utiliser `Mail::send()` — jamais `Mail::queue()` (le job interne serait sans contexte tenant)
- La connexion queue doit être explicitement `master` dans `config/queue.php` et `.env`

---

## Évolutions prévues (master DB)

Tables à ajouter dans la master DB pour la gestion SaaS complète :
- `plans` — offres commerciales (Starter, Pro, Enterprise)
- `subscriptions` — abonnements des tenants
- `payments` — paiements d'abonnement
- `licenses` — clés de licence et domaines autorisés
