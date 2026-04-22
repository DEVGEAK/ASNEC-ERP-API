# ASNEC ERP — API Laravel

> Socle API REST multi-tenant SaaS pour la suite ERP ASNEC.

---

## Table des matières

- [Architecture](#architecture)
- [Installation locale](#installation-locale)
- [Déploiement production](#déploiement-production)
- [Multi-tenant](#multi-tenant)
- [Panneau super-admin](#panneau-super-admin)
- [Commandes Artisan](#commandes-artisan)
- [Files de travail (queues)](#files-de-travail-queues)
- [Realtime (Reverb)](#realtime-reverb)

---

## Architecture

```
ASNEC-ERP-API/
├── app/
│   ├── Http/Controllers/Admin/   ← Contrôleurs du panneau super-admin
│   ├── Models/                   ← AdminUser, AdminToken
│   └── Http/Middleware/          ← EnsureSuperAdmin (admin.auth)
├── modules/
│   └── tenants/src/
│       ├── App/Models/           ← Tenant, Country, Plan, License, TenantModule…
│       ├── App/Services/         ← TenantAdministrationService, TenantManager
│       ├── database/migrations/  ← Migrations master DB
│       └── database/seeders/     ← CountrySeeder, TenantsSeeder
├── database/seeders/
│   └── MasterSeeder.php          ← Point d'entrée seed master
└── routes/api.php                ← Routes admin + routes tenant
```

**Deux bases de données :**

| Base               | Rôle                                                                                   |
|--------------------|----------------------------------------------------------------------------------------|
| `erp_api` (master) | `tenants`, `countries`, `plans`, `licenses`, `tenant_modules`, infrastructure Laravel  |
| `erp_tenant_<slug>`| Toutes les tables applicatives du client (isolées par tenant)                          |

---

## Installation locale

### Prérequis

- PHP 8.2+, Composer, MySQL 8+, Laravel Reverb (pour le realtime)
- Laragon ou équivalent en local

### 1. Dépendances

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan passport:keys
```

### 2. `.env` — variables essentielles

```env
# Base master
DB_CONNECTION=master
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_api
DB_USERNAME=root
DB_PASSWORD=

# Base tenant (connexion dynamique)
DB_TENANT_HOST=127.0.0.1
DB_TENANT_PORT=3306
DB_TENANT_GRANT_HOSTS=localhost,127.0.0.1
DB_TENANT_DB_PREFIX=erp_tenant_
DB_TENANT_USER_PREFIX=user_tenant_

# Mail
MAIL_MAILER=log

# Reverb (realtime)
REVERB_APP_ID=your_app_id
REVERB_APP_KEY=srcusu1gbtlrsxumd8rb
REVERB_APP_SECRET=your_secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

### 3. Migrations et seeders

```bash
# Migrations toutes bases (master + Laravel)
php artisan migrate

# Peupler la base master (pays, etc.)
php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master

# Client Passport
php artisan passport:client --personal
```

### 4. Créer un super-admin

```bash
php artisan admin:create --name="Super Admin" --email=admin@erp.local --password=Admin@2026!
```

### 5. Lancer l'API

```bash
php artisan serve           # API sur http://localhost:8000
php artisan queue:work      # Worker provisioning tenants
php artisan reverb:start    # Serveur WebSocket temps réel
```

---

## Déploiement production

> Détail complet : `ASNEC_ERP_SaaS_MultiTenant_Structure.md`

### Séquence de déploiement

```bash
# 1. Dépendances
composer install --no-dev --optimize-autoloader

# 2. Cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3. Migrations master
php artisan migrate --database=master --force

# 4. Seeders master (idempotent)
php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master --force

# 5. Migrations tenants existants
php artisan tenant:migrate-all

# 6. Setup entreprise sur tous les tenants
php artisan setup:entreprise --all --force

# 7. Redémarrer le worker
pkill -f "queue:work"
php artisan queue:work --queue=default,email-urgent,email-high,email,email-low --tries=3
```

### Privilèges MySQL requis (à faire une seule fois en root)

```sql
GRANT ALL PRIVILEGES ON `prod_asnec_bdd`.* TO 'userprod_asnec'@'localhost';
GRANT ALL PRIVILEGES ON `erp_tenant_%`.* TO 'userprod_asnec'@'localhost';
GRANT CREATE ON *.* TO 'userprod_asnec'@'localhost';
GRANT CREATE USER ON *.* TO 'userprod_asnec'@'localhost';
GRANT GRANT OPTION ON *.* TO 'userprod_asnec'@'localhost';
```

> `DB_TENANT_GRANT_HOSTS=localhost` uniquement — ne pas mettre `127.0.0.1`.

---

## Multi-tenant

### Provisioning d'un tenant

Le formulaire `/register` du backoffice envoie maintenant `country_id` (FK → `countries`).
Le job `ProvisionTenantJob` s'exécute en arrière-plan :

```
1. Création DB MySQL
2. User MySQL (par hôte grant)
3. Migrations applicatives tenant
4. Seeders tenant
5. Passport client + rôles + admin
6. Email de notification
```

```bash
php artisan queue:work --queue=default --verbose --tries=1
```

### Guards migrations & seeders

Toutes les migrations applicatives ont un guard anti-master :

```php
if (DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
```

Pour patcher de nouvelles migrations :

```bash
php artisan migrations:patch-tenant-guard
php artisan migrations:patch-tenant-guard --dry-run
```

### Commandes tenant

| Description                            | Commande                                                                 |
|----------------------------------------|--------------------------------------------------------------------------|
| Seeder complet sur un tenant           | `php artisan tenant:seed --tenant=mon-slug`                              |
| Seeder sur tous les tenants actifs     | `php artisan tenant:seed --all`                                          |
| Setup entreprise                       | `php artisan setup:entreprise --tenant=mon-slug`                         |
| Setup sur tous les tenants             | `php artisan setup:entreprise --all --force`                             |
| Données de démo                        | `php artisan demo:entreprise --tenant=mon-slug`                          |

### Peupler la base master

```bash
# Pays (~195 pays : Afrique + Europe + Amériques + Asie + Océanie)
php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master

# Ou directement le seeder pays
php artisan db:seed --class="Asnec\Tenants\Database\Seeders\CountrySeeder" --database=master
```

---

## Panneau super-admin

Interface de gestion centralisée à `C:\laragon\www\ERP\admin-tenant` (Nuxt 4).

### Routes admin (toutes protégées par `admin.auth`)

```
POST   /api/admin/auth/login
GET    /api/admin/auth/me

GET    /api/admin/tenants
GET    /api/admin/tenants/{slug}
PATCH  /api/admin/tenants/{slug}/status

GET|POST|PATCH|DELETE  /api/admin/plans

GET|POST   /api/admin/tenants/{slug}/subscriptions
GET|POST   /api/admin/tenants/{slug}/licences
PATCH      /api/admin/tenants/{slug}/licences/{id}/status
GET|PUT    /api/admin/tenants/{slug}/modules

POST   /api/admin/broadcasting/auth
```

### Routes publiques (sans auth)

```
GET    /api/v1/public/countries         ← liste des pays pour le formulaire d'inscription
POST   /api/v1/public/tenants/register
GET    /api/v1/public/tenants/status/{slug}
GET    /api/v1/public/tenants/info/{slug}
```

---

## Files de travail (queues)

```bash
# Développement
php artisan queue:listen --queue=default,email-urgent,email-high,email,email-low

# Production
php artisan queue:work --queue=default,email-urgent,email-high,email,email-low --tries=3

# SMS
php artisan queue:work --queue=sms-urgent,sms-high,sms,sms-low

# Relancer les jobs échoués
php artisan queue:retry all
```

---

## Realtime (Reverb)

WebSocket utilisé par le panneau admin pour les notifications en temps réel (création/modification de tenant).

```bash
php artisan reverb:start --port=8080
```

**Canal :** `private-admin`
**Événement :** `.model.mutated` (payload : `{ model: 'tenant' }`)
**Auth :** HMAC-SHA256 manuel via `POST /api/admin/broadcasting/auth` (bypass middleware tenant)

Variables d'environnement à exposer dans le frontend admin :

```env
NUXT_PUBLIC_REVERB_KEY=srcusu1gbtlrsxumd8rb
NUXT_PUBLIC_REVERB_HOST=localhost
NUXT_PUBLIC_REVERB_PORT=8080
NUXT_PUBLIC_REVERB_SCHEME=http
```

---

## Liens utiles

- Structure multi-tenant détaillée : `ASNEC_ERP_SaaS_MultiTenant_Structure.md`
