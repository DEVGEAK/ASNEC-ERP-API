# Système Multi-Tenant — Documentation Technique Complète

**Dernière mise à jour :** 2026-04-08

---

## Table des matières

1. [Pourquoi un système multi-tenant ?](#1-pourquoi-un-système-multi-tenant-)
2. [Stratégie choisie : database-per-tenant](#2-stratégie-choisie--database-per-tenant)
3. [Les deux types de bases de données](#3-les-deux-types-de-bases-de-données)
4. [Structure de la table `tenants`](#4-structure-de-la-table-tenants)
5. [Identification du tenant par requête](#5-identification-du-tenant-par-requête)
6. [TenantManager — cœur du système](#6-tenantmanager--cœur-du-système)
7. [Flux de provisioning complet](#7-flux-de-provisioning-complet)
8. [Jobs tenant-aware](#8-jobs-tenant-aware)
9. [DNS Automation](#9-dns-automation)
10. [Configuration `.env` requise](#10-configuration-env-requise)
11. [Commandes Artisan](#11-commandes-artisan)
12. [Routes API](#12-routes-api)
13. [Intégration frontend](#13-intégration-frontend)
14. [Erreurs fréquentes et solutions](#14-erreurs-fréquentes-et-solutions)
15. [Points d'amélioration](#15-points-damélioration)

---

## 1. Pourquoi un système multi-tenant ?

ASNEC ERP est un SaaS (Software as a Service) : plusieurs entreprises utilisent la même application, chacune de manière **totalement isolée**. Le système multi-tenant permet de :

- **Isoler les données** : les données d'un client ne sont jamais accessibles à un autre
- **Provisionner automatiquement** : à l'inscription, tout est créé sans intervention manuelle (DB, DNS, utilisateur admin, rôles, permissions)
- **Gérer le cycle de vie** : activation, suspension, expiration par tenant
- **Passer à l'échelle** : ajouter N clients sans modifier le code

---

## 2. Stratégie choisie : database-per-tenant

Il existe trois approches classiques pour le multi-tenant :

| Approche | Isolation | Complexité | Choix ASNEC |
|---|---|---|---|
| Colonne `tenant_id` dans toutes les tables | Faible (erreur = fuite de données) | Simple | ✗ |
| Schéma par tenant (PostgreSQL) | Moyenne | Moyenne | ✗ |
| **Base de données par tenant** | **Forte** | Plus élevée | **✓** |

**Avantages de database-per-tenant :**
- Isolation totale — impossible de croiser les données par erreur
- Backup / restauration par client indépendants
- Migrations par client possibles (rollback sans impact global)
- Credentials DB séparés par client (prêt pour une future offre "DB hébergée chez le client")

---

## 3. Les deux types de bases de données

### 3.1 Master DB (`erp_api`)

Connexion Laravel : `master` (configurée dans `config/database.php` via `DB_MASTER_DATABASE`)

Contient la **gouvernance globale** du SaaS :

| Table | Rôle |
|---|---|
| `tenants` | Registre de tous les clients — slug, credentials DB, status |
| `tenant_domains` | Domaines personnalisés déclarés par client |
| `tenant_settings` | Paramètres dynamiques par client |
| `tenant_subscriptions` | Historique des abonnements |
| `tenant_modules` | Modules activés par client |
| `tenant_users` | Liens de gouvernance (admin système ↔ tenant) |
| `tenant_audit_logs` | Journal d'audit global |
| `plans` | Plans tarifaires disponibles |
| `licenses` | Licences attribuées par plan |
| `jobs` | Queue Laravel (workers ancrés sur master) |
| `failed_jobs` | Jobs échoués |
| `job_batches` | Lots de jobs |
| `cache` | Cache Laravel |
| `sessions` | Sessions utilisateurs |

> La master DB ne contient **aucune donnée métier** (pas de factures, pas de contacts, etc.)

### 3.2 DB Tenant (`erp_tenant_{slug}`)

Connexion Laravel : `tenant` (construite dynamiquement par `TenantManager::setTenant()`)

Contient **toutes les données ERP** du client :

- `users`, `agents`, `personnes`
- `oauth_clients`, `oauth_access_tokens` (Passport)
- `roles`, `permissions`, `modules`
- `factures`, `lignes_factures`, `ecritures_comptables`
- `tiers`, `contacts`, `activites_crm`
- ... toutes les tables des modules ERP

Chaque DB tenant est **nommée** `erp_tenant_{slug}` et utilise les **mêmes credentials** que la master (même serveur MySQL, même utilisateur) par défaut — sauf si configuré différemment dans la table `tenants`.

---

## 4. Structure de la table `tenants`

```sql
CREATE TABLE tenants (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(255),               -- Nom commercial de l'entreprise
    slug                VARCHAR(150) UNIQUE,         -- Identifiant unique (ex: asnecit)
    email               VARCHAR(255) NULLABLE,       -- Email de contact
    db_host             VARCHAR(255) DEFAULT '127.0.0.1',
    db_port             SMALLINT UNSIGNED DEFAULT 3306,
    db_name             VARCHAR(255),               -- Nom de la DB tenant (ex: erp_tenant_asnecit)
    db_username         VARCHAR(255),               -- Utilisateur MySQL
    db_password         VARCHAR(255) NULLABLE,
    status              ENUM('active','suspended','expired') DEFAULT 'active',
    provisioning_status VARCHAR(50),                -- pending|provisioning|ready|failed
    provisioning_error  TEXT NULLABLE,              -- Message d'erreur si provisioning échoué
    subdomain           VARCHAR(255) NULLABLE,      -- ex: {slug}.{DNS_ZONE} — construit par ProvisionTenantJob
    dns_status          VARCHAR(50) NULLABLE,       -- created|failed|null
    trial_ends_at       TIMESTAMP NULLABLE,
    is_active           BOOLEAN DEFAULT TRUE,
    max_visible_modules INT NULLABLE,               -- Limite modules (NULL = illimité)
    suspended_at        TIMESTAMP NULLABLE,
    deactivated_at      TIMESTAMP NULLABLE,
    phone               VARCHAR(50) NULLABLE,
    website             VARCHAR(255) NULLABLE,
    country             VARCHAR(100) NULLABLE,
    created_at          TIMESTAMP,
    updated_at          TIMESTAMP
);
```

**Cycle de vie du champ `provisioning_status` :**
```
(inscription) → pending → provisioning → ready
                                       → failed (en cas d'erreur)
```

**Cycle de vie du champ `status` :**
```
active → suspended → expired
```

> Un tenant est accessible si et seulement si `status = 'active'`.
> `is_active` est un deuxième verrou au niveau applicatif (méthode `isOperational()`).

---

## 5. Identification du tenant par requête

Chaque requête HTTP doit identifier à quel tenant elle appartient. C'est le rôle du middleware `ResolveTenant`.

### Middleware `ResolveTenant`

**Fichier :** `modules/tenants/src/App/Http/Middleware/ResolveTenant.php`

**Algorithme de résolution (par priorité) :**

```
Requête entrante
       │
       ▼
1. Header X-Tenant présent ?
   ├── OUI → utiliser X-Tenant comme slug
   └── NON → continuer
       │
       ▼
2. Host a exactement 3 segments ? (ex: clienta.votre-domaine.com)
   ├── OUI → utiliser le 1er segment comme slug
   └── NON → slug = null (requête depuis api.prod.votre-domaine.com = 4 segments → ignoré)
       │
       ▼
3. slug = null → 400 "Tenant non identifié"
4. Tenant non trouvé en DB → 403 "Tenant introuvable"
5. status ≠ 'active' → 403 "Ce compte est suspendu ou expiré"
6. TenantManager::setTenant() → bascule connexion DB vers tenant
7. next() → la requête continue avec la bonne DB
```

**Pourquoi `count === 3` et pas `>= 3` :**
L'API peut être hébergée sur un sous-sous-domaine de 4 segments (ex: `api.prod.votre-domaine.com`). Sans ce guard, le middleware extrairait `api` comme slug tenant et chercherait un tenant inexistant. Avec `=== 3`, seuls les vrais sous-domaines tenant (`slug.{DNS_ZONE}`) sont reconnus.

### Routes sans `resolve.tenant`

Certaines routes sont **publiques** et ne nécessitent pas de tenant résolu :
- `POST /api/v1/tenants/register` — inscription
- `GET /api/v1/tenants/status/{slug}` — polling du statut

---

## 6. TenantManager — cœur du système

**Fichier :** `modules/tenants/src/App/Services/TenantManager.php`

Singleton enregistré dans `TenantsServiceProvider`. Gère la connexion DB active.

### Méthodes

| Méthode | Rôle |
|---|---|
| `setTenant(Tenant $tenant)` | Configure la connexion `tenant` avec les credentials du client et bascule la connexion par défaut |
| `getTenant(): ?Tenant` | Retourne le tenant courant (null si aucun) |
| `hasTenant(): bool` | Indique si un tenant est résolu |
| `switchToMaster()` | Remet la connexion par défaut sur `master` |
| `switchToTenant()` | Rebascule sur `tenant` si un tenant est connu |

### Ce que fait `setTenant()` concrètement

```php
// 1. Construit la config de connexion dynamiquement
Config::set('database.connections.tenant', [
    'database' => $tenant->db_name,
    'username' => $tenant->db_username,
    'password' => $tenant->db_password,
    // host, port, charset...
]);

// 2. Purge le cache de connexion (évite les connexions résiduelles entre requêtes)
DB::purge('tenant');

// 3. Toutes les requêtes Eloquent suivantes vont vers la DB du tenant
Config::set('database.default', 'tenant');
DB::setDefaultConnection('tenant');
```

### Modèle `Tenant` — ancre permanente sur master

```php
class Tenant extends Model
{
    protected $connection = 'master'; // JAMAIS basculé vers tenant
}
```

C'est la **seule exception** à la règle. Tous les autres modèles utilisent la connexion par défaut (qui bascule selon le tenant résolu).

---

## 7. Flux de provisioning complet

Déclenché par `POST /api/v1/tenants/register` → dispatche `ProvisionTenantJob` en queue.

**Fichier :** `modules/tenants/src/App/Jobs/ProvisionTenantJob.php`

```
Étape 1 — provisioning_status = 'provisioning'

Étape 2 — Créer la DB MySQL
  CREATE DATABASE IF NOT EXISTS `erp_tenant_{slug}`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
  ⚠ Requiert : GRANT CREATE ON *.* TO 'usermysql'@'localhost'

Étape 2b — Créer le CNAME DNS (non bloquant)
  {slug}.{DNS_ZONE} → {DNS_ZONE}   (DNS_ZONE défini dans .env)
  ⚠ DNS_PROVIDER=none → étape ignorée silencieusement

Étape 3 — Basculer connexion sur DB tenant
  TenantManager::setTenant($tenant)

Étape 4 — Migrations
  php artisan migrate --database=tenant --force
  (toutes les tables ERP créées dans erp_tenant_{slug})

Étape 4b — Passport personal access client
  php artisan passport:client --personal
  ⚠ Sans ça → "Personal access client not found" à la connexion

Étape 4c — Seeders de base
  ModuleSeeder  → 16 modules disponibles
  PermissionSeeder → 24 permissions de base

Étape 5 — 4 rôles créés
  System (SYS-ADM)           → toutes les permissions
  Admin-Entreprise (ADM-ENT)
  Comptable (CPT-RES)
  Commercial (COM-RES)

Étape 6 — Utilisateur admin (Personne → Agent → User)
  username = email (pas de slug)
  status   = 'active'
  Rôle System attaché

Étape 7 — switchToMaster()

Étape 8 — provisioning_status = 'ready', status = 'active'

Étape 9 — Email de bienvenue (non bloquant)
```

**En cas d'erreur à n'importe quelle étape :**
- `switchToMaster()` garanti (dans le `catch`)
- `provisioning_status = 'failed'`
- `provisioning_error` = message de l'exception
- Email d'erreur envoyé à l'admin
- Le job n'est **pas rejoué** (`$tries = 1`)

---

## 8. Jobs tenant-aware

Tout job qui accède à la DB tenant **doit** utiliser le trait `TenantAwareJob`.

**Fichier :** `modules/tenants/src/App/Traits/TenantAwareJob.php`

### Pourquoi c'est nécessaire

La queue est ancrée sur la master DB (`DB_QUEUE_CONNECTION=master`). Quand un job est dépilé par le worker, il n'y a **aucun contexte HTTP** — le middleware `ResolveTenant` n'a pas tourné. Le trait recrée ce contexte à partir du slug sérialisé dans le payload.

### Usage

```php
class MonJob implements ShouldQueue
{
    use TenantAwareJob;

    public function __construct(/* tes params */)
    {
        // ... tes assignations
        $this->captureTenant(); // TOUJOURS en dernier
    }

    public function handle(): void
    {
        $this->bootTenant(); // TOUJOURS en premier

        // Ici Eloquent pointe vers la DB du bon tenant
        $users = User::all();
    }
}
```

### Ce qui se passe en coulisses

```
Dispatch du job (contexte HTTP)
  └── captureTenant() → $this->tenantSlug = 'asnecit'
      (sérialisé dans le payload JSON de la queue)

Dépilage par le worker (aucun contexte HTTP)
  └── bootTenant()
      └── Tenant::where('slug', 'asnecit')->firstOrFail()
      └── TenantManager::setTenant($tenant)
      └── Connexion DB bascule vers erp_tenant_asnecit
```

### Règle `Mail::send()` dans les jobs tenant-aware

`Mail::queue()` est **interdit** dans un job tenant-aware. Il dispatche un nouveau job mail, mais au moment de son exécution la connexion DB est revenue sur master → le mail ne peut pas accéder aux données tenant. Utiliser `Mail::send()` à la place (exécution synchrone dans le même contexte).

---

## 9. DNS Automation

Lors du provisioning, un CNAME est créé automatiquement : `{slug}.{DNS_ZONE} → {DNS_ZONE}`

> Le domaine est lu depuis `DNS_ZONE` dans `.env` — aucune valeur en dur dans le code.

### Providers disponibles

| `DNS_PROVIDER` | Fournisseurs compatibles |
|---|---|
| `cpanel` | o2Switch, LWS, Infomaniak, PlanetHoster, tout hébergeur cPanel |
| `cloudflare` | Universel — si les DNS sont délégués à Cloudflare |
| `none` | **Développement local** ou gestion manuelle |

**Fichier de config :** `modules/tenants/src/config/tenants.php`

### Architecture

```
DnsManager (singleton)
  └── lit DNS_PROVIDER dans .env
  └── délègue à :
      ├── CpanelDnsProvider    → UAPI cPanel port 2083
      ├── CloudflareDnsProvider → API Cloudflare
      └── NullDnsProvider       → ne fait rien (mode local/manuel)
```

### Comportement non bloquant

Un échec DNS ne stoppe **pas** le provisioning. Le tenant est créé même si le DNS échoue. Le champ `dns_status` indique `failed` et l'admin peut créer manuellement l'entrée DNS.

---

## 10. Configuration `.env` requise

### Variables obligatoires

```env
# ── Master DB ────────────────────────────────────────────────────────
DB_CONNECTION=master
DB_MASTER_DATABASE=erp_api          # Nom de la master DB (jobs, tenants, cache)
DB_DATABASE=erp_api                 # DB par défaut — peut différer si migration depuis DB existante
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USERNAME=usermysql
DB_PASSWORD=motdepasse
DB_QUEUE_CONNECTION=master          # Ancre la queue sur master (CRITIQUE)

# ── Conventions de nommage tenant ────────────────────────────────────
DB_TENANT_DB_PREFIX=erp_tenant_     # Préfixe des DB tenant   → erp_tenant_{slug}
DB_TENANT_USER_PREFIX=user_tenant_  # Préfixe des users MySQL → user_tenant_{slug}

# ── DNS Automation ───────────────────────────────────────────────────
DNS_PROVIDER=none                      # LOCAL : toujours none
DNS_ZONE=votre-domaine.com            # Domaine principal — sous-domaines : {slug}.{DNS_ZONE}

# Si DNS_PROVIDER=cpanel
DNS_CPANEL_HOST=votre-host.cpanel.net  # ex: pro1.o2switch.net
DNS_CPANEL_USERNAME=votre-username     # Identifiant cPanel
DNS_CPANEL_API_TOKEN=xxx

# Si DNS_PROVIDER=cloudflare
DNS_CLOUDFLARE_API_TOKEN=
DNS_CLOUDFLARE_ZONE_ID=
```

### Migration depuis une DB existante

Si tu avais une DB `prod_asnec_bdd` avant l'activation du module tenants :

```env
DB_MASTER_DATABASE=erp_api          # Nouvelle master DB
DB_DATABASE=prod_asnec_bdd          # Ancienne DB (garde le fonctionnement existant)
```

La connexion `master` utilise `DB_MASTER_DATABASE` en priorité sur `DB_DATABASE`.

### Droits MySQL obligatoires

L'utilisateur MySQL déclaré dans `.env` doit pouvoir créer des DB et des utilisateurs :

```sql
GRANT CREATE ON *.* TO 'usermysql'@'localhost';
GRANT CREATE USER ON *.* TO 'usermysql'@'localhost';
GRANT ALL PRIVILEGES ON `erp_api`.* TO 'usermysql'@'localhost';
GRANT ALL PRIVILEGES ON `erp_tenant_%`.* TO 'usermysql'@'localhost';
GRANT GRANT OPTION ON `erp_tenant_%`.* TO 'usermysql'@'localhost';
-- Pas de FLUSH PRIVILEGES — inutile avec GRANT (requiert RELOAD, dangereux)
```

- `GRANT CREATE` → permet `CREATE DATABASE` (étape 2 du provisioning)
- `GRANT CREATE USER` → permet `CREATE USER` (étape 2c — utilisateur dédié par tenant)
- `GRANT GRANT OPTION` → permet d'attribuer des droits sur `erp_tenant_%` au nouvel utilisateur

---

## 11. Commandes Artisan

| Commande | Rôle |
|---|---|
| `php artisan tenant:create {name} {slug}` | Création manuelle d'un tenant — génère automatiquement un utilisateur MySQL dédié |
| `php artisan tenant:credentials {slug}` | Affiche les credentials MySQL déchiffrés (nécessite `APP_KEY`) |
| `php artisan tenant:migrate {slug}` | Lance les migrations sur la DB d'un tenant spécifique |
| `php artisan tenant:migrate-all --force` | Lance les migrations sur **toutes** les DB tenant (déploiement) |
| `php artisan tenant:setup` | Setup complet d'un tenant existant (Passport, seeders, rôles) |

### Récupérer les credentials d'un tenant

```bash
php artisan tenant:credentials asnecit

# Sortie :
#   Tenant : ASNEC IT (ID: 1)
#   Statut : active / provisioning: ready
#
#   DB Host : 127.0.0.1:3306
#   DB Name : erp_tenant_asnecit
#   DB User : user_tenant_asnecit
#   DB Pass : xK9mP2...  (déchiffré via APP_KEY)
#
#   Connexion rapide :
#   mysql -h 127.0.0.1 -P 3306 -u user_tenant_asnecit -p'xK9mP2...' erp_tenant_asnecit
```

### Après chaque déploiement

```bash
php artisan migrate --database=master --force   # Master DB
php artisan tenant:migrate-all --force          # Toutes les DB tenant
php artisan setup:entreprise --all --force      # Données de base sur tous les tenants
php artisan queue:restart                        # Worker prend en compte le nouveau code
php artisan config:clear                         # Vide le cache de config
```

---

## 12. Routes API

### Routes publiques (sans `resolve.tenant`)

```
POST /api/v1/tenants/register      → inscription, déclenche ProvisionTenantJob
GET  /api/v1/tenants/status/{slug} → polling du statut de provisioning
```

### Routes privées (avec `resolve.tenant` + `auth:api`)

```
POST /api/v1/tenants/custom-domain        → déclarer un domaine personnalisé
```

### Toutes les autres routes ERP

Sous le middleware stack `['cors', 'resolve.tenant']` — le tenant doit être identifié pour toute requête métier.

---

## 13. Intégration frontend

### Identification du tenant (Nuxt 3)

Le frontend (ex: `app.votre-domaine.com`, valeur de `FRONTEND_URL`) ne dispose pas d'un sous-domaine tenant. Il envoie le slug via le header `X-Tenant`.

**Flux de connexion :**

```
1. Page /auth → champ "Identifiant tenant" affiché (si pas de cookie tenant)
2. Utilisateur saisit son slug (ex: asnecit)
3. authStore.login(credentials, slug) → construit X-Tenant: asnecit
4. POST /api/v1/authentification/web avec header X-Tenant: asnecit
5. ResolveTenant middleware → résout tenant "asnecit" → bascule DB
6. AuthController → cherche user dans erp_tenant_asnecit.users
7. Token Passport retourné → cookie tenant = "asnecit" sauvegardé
8. Plugin $api → lit cookie tenant → envoie X-Tenant automatiquement sur toutes les requêtes
```

**Pages publiques déclarées dans :**
- `permissions.global.ts`
- `auth.global.ts` (PUBLIC_PATHS : `/auth`, `/register`, `/provisioning`)

### Polling du provisioning

La page `/provisioning?slug=xxx` fait un polling sur `GET /api/v1/tenants/status/{slug}` toutes les 2 secondes pendant 90 secondes max. Quand `provisioning_status = ready`, elle affiche le sous-domaine et le lien de connexion.

---

## 14. Erreurs fréquentes et solutions

### "Tenant non identifié"
- **Cause :** Ni `X-Tenant` header, ni sous-domaine valide
- **Fix :** S'assurer que le frontend envoie `X-Tenant` au login, ou accéder via `slug.{DNS_ZONE}`

### "Tenant introuvable"
- **Cause :** Le slug résolu ne correspond à aucun enregistrement dans `tenants`
- **Fix :** Vérifier `SELECT * FROM tenants WHERE slug = 'xxx'` sur la master DB

### "Ce compte est suspendu ou expiré"
- **Cause :** `status ≠ 'active'` dans la table `tenants`
- **Fix :** `UPDATE tenants SET status = 'active' WHERE slug = 'xxx'`
- **Cause probable :** `ProvisionTenantJob` a échoué → vérifier `provisioning_error`

### "Personal access client not found"
- **Cause :** `passport:client --personal` n'a pas été exécuté dans la DB tenant
- **Fix :**
  ```php
  // Via tinker
  app(TenantManager::class)->setTenant(Tenant::where('slug','xxx')->first());
  Artisan::call('passport:client', ['--personal' => true, '--name' => 'Personal Access Client', '--no-interaction' => true]);
  ```

### "Table 'xxx.jobs' doesn't exist" (Connection: master)
- **Cause :** `DB_MASTER_DATABASE` non défini → la connexion `master` pointe vers `DB_DATABASE`
- **Fix :** Ajouter `DB_MASTER_DATABASE=erp_api` dans `.env` + `php artisan config:clear`

### "Access denied for CREATE DATABASE" ou "Access denied — you need GRANT OPTION"
- **Cause :** Droits MySQL insuffisants sur le compte maître (`DB_USERNAME`)
- **Fix complet (root MySQL) :**
```sql
GRANT CREATE ON *.* TO 'user'@'localhost';
GRANT CREATE USER ON *.* TO 'user'@'localhost';
GRANT ALL PRIVILEGES ON `erp_api`.* TO 'user'@'localhost';
GRANT ALL PRIVILEGES ON `erp_tenant_%`.* TO 'user'@'localhost';
GRANT GRANT OPTION ON `erp_tenant_%`.* TO 'user'@'localhost';
-- Pas de FLUSH PRIVILEGES — inutile avec GRANT (requiert RELOAD, dangereux)
```
- `GRANT CREATE` → `CREATE DATABASE` (étape 2)
- `GRANT CREATE USER` → `CREATE USER user_tenant_xxx` (étape 2c)
- `GRANT GRANT OPTION` → permet au compte maître de déléguer des droits aux utilisateurs tenant

### Permission denied sur `storage/logs/`
- **Cause :** Le processus PHP-FPM n'a pas les droits d'écriture
- **Fix :** `chmod -R 775 storage bootstrap/cache && chown -R www-data:www-data storage bootstrap/cache`

---

## 15. Points d'amélioration

### Sécurité

- **Credentials DB par tenant** : ✓ Implémenté — chaque tenant a son propre utilisateur MySQL (`user_tenant_{slug}`) avec droits limités à sa DB. Commande `tenant:credentials {slug}` pour accès direct.

- **Chiffrement `db_password`** : ✓ Implémenté — cast `encrypted` sur le modèle `Tenant`, chiffrement via `APP_KEY` transparent pour l'application.

- **Rate limiting sur `/register`** : L'endpoint d'inscription est public et non limité. Un acteur malveillant pourrait créer des milliers de tenants et saturer les ressources serveur.

### Résilience

- **Retry du provisioning** : Actuellement `$tries = 1` — si le provisioning échoue, il n'est jamais rejoué. Prévoir une commande `tenant:reprovision {slug}` pour rejouer les étapes manquantes (idempotente).

- **Provisioning transactionnel** : Les étapes ne sont pas atomiques. Si les migrations réussissent mais que la création de l'utilisateur échoue, la DB existe mais est vide. Implémenter un mécanisme de rollback (drop DB si provisioning failed).

- **Health check des tenants** : Aucun mécanisme de vérification périodique que les DB tenant sont accessibles et leurs tables intègres.

### Fonctionnalités

- **Domaines personnalisés** : La table `tenant_domains` et le modèle `TenantDomain` existent mais la logique de résolution via domaine personnalisé (ex: `erp.clienta.com`) n'est pas encore implémentée dans `ResolveTenant`.

- **Plans et abonnements** : Les tables `plans`, `tenant_subscriptions`, `licenses` existent mais aucune logique de facturation/expiration n'est branchée. Le champ `trial_ends_at` n'est pas vérifié dans `ResolveTenant`.

- **Suspension automatique** : Aucun scheduler pour passer les tenants expirés en `status = suspended`.

- **Interface d'administration** : Il n'existe pas de backoffice admin ASNEC pour gérer les tenants (voir tous les clients, forcer un reprovisioning, suspendre, voir les erreurs).

### Performance

- **Cache du tenant résolu** : À chaque requête, `ResolveTenant` fait une requête SQL sur la master DB pour retrouver le tenant. Avec Redis, on pourrait cacher le tenant par slug (TTL 60s) pour éviter ce hit DB sur chaque requête.

- **Pool de connexions par tenant** : Actuellement chaque requête recrée la connexion DB tenant depuis zéro. Un pool persistant améliorerait les performances sous charge.

### Observabilité

- **Métriques par tenant** : Aucune métrique de volume de requêtes, d'erreurs ou d'utilisation par tenant. Utile pour la facturation à l'usage ou la détection d'abus.

- **Logs structurés** : Les logs tenant mélangent tous les clients dans `laravel-YYYY-MM-DD.log`. Prévoir un canal de log par tenant (`logs/tenants/{slug}/laravel-YYYY-MM-DD.log`) pour faciliter le debugging.
