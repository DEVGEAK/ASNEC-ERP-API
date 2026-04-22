# Guide de Déploiement — ASNEC ERP

**Dernière mise à jour :** 2026-04-08

---

## Séquence premier déploiement (vue d'ensemble)

> Suivre dans cet ordre exact. Chaque étape dépend de la précédente.

```
 1. Prérequis serveur       → PHP 8.2+, MySQL 8.0+, Node.js, screen
 2. MySQL                   → CREATE DATABASE erp_api + GRANT (5 droits)
 3. DNS wildcard            → *.{DNS_ZONE} → A → IP serveur
 4. .env                    → copier .env.production, remplir toutes les valeurs
 5. Clés VAPID              → node -e "..." (section 8.1) — une seule fois
 6. Clés Reverb             → openssl rand -hex 8 / 16
 7. composer install        → dépendances PHP
 8. php artisan key:generate
 9. php artisan migrate --database=master --force
10. php artisan db:seed --class=EmailConfigurationSeeder
11. php artisan passport:install
12. screen erp-worker       → queue:work (section 6)
13. screen reverb           → reverb:start (section 8.2)
14. crontab                 → scheduler + watchdog Reverb (sections 7 & 8.3)
15. ufw allow 8080/tcp
16. Test inscription        → /register → email reçu → connexion OK
```

---

## Table des matières

1. [Architecture SaaS](#1-architecture-saas)
2. [Prérequis serveur](#2-prérequis-serveur)
3. [Configuration `.env`](#3-configuration-env)
4. [Installation (première fois)](#4-installation-première-fois)
5. [Migrations](#5-migrations)
6. [Queue Worker](#6-queue-worker)
7. [Scheduler (crontab)](#7-scheduler-crontab)
8. [WebSocket — Reverb](#8-websocket--reverb)
9. [DNS Automation — sous-domaines tenant](#9-dns-automation--sous-domaines-tenant)
10. [Vérifications post-déploiement](#10-vérifications-post-déploiement)
11. [Checklist complète](#11-checklist-complète)
12. [Mise à jour (déploiements suivants)](#12-mise-à-jour-déploiements-suivants)

---

## 1. Architecture SaaS

```
DB MASTER (erp_api)              ← connexion 'master'
  ├── tenants                    ← liste des clients
  ├── jobs / failed_jobs         ← queue ancrée sur master
  └── cache / sessions

DB Tenant A (erp_tenant_clienta) ← créée automatiquement à l'inscription
  └── toutes les tables ERP du client A

DB Tenant B (erp_tenant_clientb)
  └── toutes les tables ERP du client B
```

**Identification du tenant :**
- Production : sous-domaine `clienta.{DNS_ZONE}`
- Développement local : header HTTP `X-Tenant: clienta`

**Inscription publique :**
`POST /api/v1/tenants/register` → `ProvisionTenantJob` (queue) → flux complet :

| Étape | Action |
|-------|--------|
| 1 | Création DB MySQL `erp_tenant_{slug}` |
| 2 | Création CNAME DNS `{slug}.{DNS_ZONE}` |
| 3 | Migrations (toutes les tables ERP) |
| 4 | Passport personal access client (`oauth_clients`) |
| 5 | Seeder modules (16 modules) + permissions (24 permissions de base) |
| 6 | 4 rôles créés : System, Admin-Entreprise, Comptable, Commercial |
| 7 | Toutes les permissions attachées au rôle **System** |
| 8 | Utilisateur admin créé (`username` = email, `status` = active) |
| 9 | Rôle **System** assigné à l'admin |
| 10 | Tenant marqué `provisioning_status=ready`, `status=active` |
| 11 | Email de bienvenue envoyé (non bloquant) |

L'admin peut se connecter immédiatement depuis le backoffice (`FRONTEND_URL`) avec son email et mot de passe.

---

## 2. Prérequis serveur

- PHP 8.2+ avec extensions : `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`, `gd`, `pcntl`, `sockets`, **`gmp`**
- MySQL 8.0+
- Node.js (pour générer les clés VAPID)
- `screen` (pour les processus permanents)

### Vérifier GMP

```bash
php -r "echo extension_loaded('gmp') ? 'GMP OK' : 'GMP MANQUANT';"
```

Si absent : ouvrir `php.ini` (`php --ini`), décommenter `extension=gmp`, redémarrer PHP-FPM.

### Créer la master DB et l'utilisateur MySQL

```sql
CREATE DATABASE erp_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Droits MySQL — Obligatoire pour le provisioning tenant

L'utilisateur MySQL déclaré dans `.env` (`DB_USERNAME`) doit avoir le droit de **créer des bases de données** et d'**y opérer** librement. Sans ces droits, `ProvisionTenantJob` échoue avec `Access denied for CREATE DATABASE`.

Se connecter en root MySQL puis exécuter :

```sql
-- Créer des bases de données (CREATE DATABASE dans ProvisionTenantJob)
GRANT CREATE ON *.* TO 'usererp'@'localhost';

-- Créer des utilisateurs MySQL dédiés par tenant
GRANT CREATE USER ON *.* TO 'usererp'@'localhost';

-- Tous les droits sur la master DB (queue, cache, sessions, tenants)
GRANT ALL PRIVILEGES ON `erp_api`.* TO 'usererp'@'localhost';

-- Tous les droits sur les bases tenant (migrations, lectures, écritures)
GRANT ALL PRIVILEGES ON `erp_tenant_%`.* TO 'usererp'@'localhost';

-- Déléguer des droits aux utilisateurs tenant nouvellement créés
GRANT GRANT OPTION ON `erp_tenant_%`.* TO 'usererp'@'localhost';
-- Pas de FLUSH PRIVILEGES — inutile avec GRANT (requiert RELOAD, dangereux)
```

Vérifier que les droits sont en place :

```sql
SHOW GRANTS FOR 'usererp'@'localhost';
-- Doit afficher les 5 lignes :
--   GRANT CREATE, CREATE USER ON *.*
--   GRANT ALL ON erp_api.*
--   GRANT ALL ON erp_tenant_%.*
--   GRANT GRANT OPTION ON erp_tenant_%.*
```

> **Remplacer `usererp`** par la valeur de `DB_USERNAME` dans ton `.env`.
>
> Sur cPanel (o2Switch) sans accès root : **cPanel → MySQL Databases → Modifier les privilèges** de l'utilisateur → cocher `CREATE`, `CREATE USER` et `ALL PRIVILEGES`.
>
> **Pourquoi `GRANT OPTION` ?** Lors du provisioning, le compte maître exécute `GRANT ALL ON erp_tenant_xxx.* TO user_tenant_xxx`. Sans `GRANT OPTION`, MySQL refuse avec `Access denied — you need GRANT OPTION`.

### DNS — Wildcard (obligatoire pour les sous-domaines tenant)

Dans ton panneau DNS, créer un enregistrement wildcard :

```
*.{DNS_ZONE}  →  A  →  IP du serveur
```

> Remplacer `{DNS_ZONE}` par la valeur de `DNS_ZONE` dans ton `.env` (ex: `votre-domaine.com`).

---

## 3. Configuration `.env`

Copier `.env.production` → `.env` et remplir les valeurs ci-dessous.

### Application

```env
APP_NAME="ASNEC ERP"             # NE PAS laisser "Laravel" — apparaît dans les emails
APP_ENV=production
APP_KEY=                         # généré par deploy.sh --install
APP_DEBUG=false
APP_URL=https://api.votre-domaine.com
FRONTEND_URL=https://app.votre-domaine.com   # URL du backoffice — utilisée dans TenantReadyMail
```

### Base de données — Master DB

```env
DB_CONNECTION=master
DB_HOST=127.0.0.1
DB_PORT=3306
DB_MASTER_DATABASE=erp_api       # OBLIGATOIRE — nom de la master DB (tenants, jobs, cache)
DB_DATABASE=erp_api              # DB par défaut (peut différer si migration depuis une DB existante)
DB_USERNAME=root
DB_PASSWORD=

DB_QUEUE_CONNECTION=master       # OBLIGATOIRE — ancre la queue sur master DB
```

> **Important :** Si tu migres depuis une installation existante avec une DB différente (ex: `prod_asnec_bdd`),
> garde `DB_DATABASE=prod_asnec_bdd` et ajoute `DB_MASTER_DATABASE=erp_api`.
> La connexion `master` utilisera `DB_MASTER_DATABASE` en priorité.
> Sans ça, le queue worker cherche la table `jobs` dans la mauvaise DB et crashe.

### Email (Brevo)

```env
MAIL_MAILER=smtp
BREVO_ENABLED=true
BREVO_API_KEY=ta_cle_api_brevo
BREVO_FROM_ADDRESS=no-reply@votre-domaine.com
BREVO_FROM_NAME="ASNEC ERP"
BREVO_REPLY_TO=contact@votre-domaine.com
```

### SMS (Wirepick)

```env
SMS_DEFAULT_PROVIDER=wirepick
WIREPICK_CLIENT=xxx
WIREPICK_PASSWORD=xxx
WIREPICK_SENDER_ID=ASNEC-IT
SMS_QUEUE_CONNECTION=database
```

### WebSocket (Reverb)

```env
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=http               # passer à https si certificat SSL sur Reverb
REVERB_APP_ID=                   # openssl rand -hex 8
REVERB_APP_KEY=                  # openssl rand -hex 16
REVERB_APP_SECRET=               # openssl rand -hex 16
```

### Notifications push (VAPID)

> ⚠️ Générer **une seule fois** par serveur (voir section 8). Ne jamais changer ces clés ensuite.

```env
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=
VITE_VAPID_PUBLIC_KEY=           # même valeur que VAPID_PUBLIC_KEY
```

### DNS Automation

```env
DNS_PROVIDER=cpanel              # cpanel | cloudflare | none
DNS_ZONE=votre-domaine.com       # Domaine principal — sous-domaines : {slug}.{DNS_ZONE}

# Si DNS_PROVIDER=cpanel (o2Switch, LWS, Infomaniak...)
DNS_CPANEL_HOST=votre-host.cpanel.net   # ex: pro1.o2switch.net
DNS_CPANEL_USERNAME=votre-username      # Identifiant cPanel
DNS_CPANEL_API_TOKEN=xxx

# Si DNS_PROVIDER=cloudflare
DNS_CLOUDFLARE_API_TOKEN=
DNS_CLOUDFLARE_ZONE_ID=
```

---

## 4. Installation (première fois)

```bash
# 1. Dépendances PHP
composer install --no-dev --optimize-autoloader

# 2. Clé d'application
php artisan key:generate

# 3. Lien storage
php artisan storage:link

# 4. Caches de production
php artisan config:cache && php artisan route:cache && php artisan event:cache

# 5. Passport (OAuth)
php artisan passport:install
```

> Le script `bash deploy.sh --install` fait tout ça automatiquement.

---

## 5. Migrations

### Première installation — master DB uniquement

```bash
php artisan migrate --database=master --force
```

Crée : `tenants`, `jobs`, `failed_jobs`, `job_batches`, `cache`, `sessions`, tables Passport...

> Ne jamais lancer `php artisan migrate` sans `--database=master` au premier déploiement.

### Seeder initial

```bash
php artisan db:seed --class="Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder"
```

### Mise à jour (déploiements suivants)

```bash
php artisan migrate --database=master --force   # master DB
php artisan tenant:migrate-all --force          # toutes les DB tenant
php artisan setup:entreprise --all --force      # données de base sur tous les tenants
```

---

## 6. Queue Worker

Le worker consomme tous les jobs : provisioning tenant, SMS, email, notifications.
**Il doit toujours tourner.**

### Lancer dans screen

```bash
screen -S erp-worker
cd /chemin/vers/ASNEC-ERP-API
php artisan queue:work database \
  --queue=sms-urgent,sms-high,sms,sms-low,email-urgent,email-high,email,email-low,default \
  --tries=3 \
  --timeout=60 \
  --sleep=3
```

Détacher sans fermer : **`Ctrl+A` puis `D`**

### Commandes utiles

```bash
screen -ls                    # sessions actives
screen -r erp-worker          # reprendre la session
php artisan queue:failed      # jobs échoués
php artisan queue:retry all   # relancer les jobs échoués
```

### Après chaque déploiement

```bash
php artisan queue:restart     # arrêt propre (attend la fin du job en cours)
# Puis relancer dans screen
```

> **Important :** `DB_QUEUE_CONNECTION=master` est obligatoire dans `.env`.
> Sans ça, le worker cherche la table `jobs` dans la DB tenant après `bootTenant()` et crashe.

---

## 7. Scheduler (crontab)

```bash
crontab -e
```

Ajouter :

```cron
* * * * * cd /chemin/vers/ASNEC-ERP-API && php artisan schedule:run >> /dev/null 2>&1
```

### Tâches actives

| Commande | Heure | Rôle |
|---|---|---|
| `crm:envoyer-rappels` | 10:00 *(configurable)* | Rappels activités CRM |
| `rdv:send-day-reminders` | 07:00 | SMS rappel RDV du jour |
| `rdv:send-reminders` | 12:00 | SMS rappel RDV à venir |
| `communication:process-scheduled` | toutes les minutes | Communications planifiées par tenant |

```bash
php artisan schedule:list    # vérifier les tâches
```

---

## 8. WebSocket — Reverb

### 8.1 Générer les clés VAPID (une seule fois, ne jamais régénérer)

```bash
node -e "
const c = require('crypto');
const { publicKey: pub, privateKey: priv } = c.generateKeyPairSync('ec', { namedCurve: 'prime256v1' });
const p = pub.export({ type: 'spki', format: 'der' }).slice(26).toString('base64url');
const s = priv.export({ type: 'pkcs8', format: 'der' }).slice(36, 68).toString('base64url');
console.log('VAPID_PUBLIC_KEY=' + p);
console.log('VAPID_PRIVATE_KEY=' + s);
console.log('VITE_VAPID_PUBLIC_KEY=' + p);
"
```

Copier les 3 lignes dans les `.env` backend et frontend.

> ⚠️ Changer les clés VAPID invalide toutes les subscriptions push des utilisateurs.
> Lors d'une mise à jour : récupérer les valeurs existantes dans `.env`, ne pas toucher.

### 8.2 Lancer Reverb dans screen

```bash
screen -S reverb
php artisan reverb:start --host=0.0.0.0 --port=8080
# Ctrl+A puis D pour détacher
```

### 8.3 Watchdog crontab (redémarrage automatique)

```cron
@reboot screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'
* * * * * pgrep -f "reverb:start" > /dev/null || screen -dmS reverb bash -c 'cd /chemin/vers/ASNEC-ERP-API && php artisan reverb:start --host=0.0.0.0 --port=8080'
```

### 8.4 Ouvrir le port firewall

```bash
ufw allow 8080/tcp && ufw reload
```

### 8.5 Reverse proxy Nginx (recommandé)

```nginx
location /app/ {
    proxy_pass         http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header   Upgrade    $http_upgrade;
    proxy_set_header   Connection "Upgrade";
    proxy_set_header   Host       $host;
    proxy_read_timeout 60s;
}
```

Si reverse proxy actif, dans le `.env` frontend :
```env
VITE_REVERB_HOST=ton-domaine.com
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
```

---

## 9. DNS Automation — sous-domaines tenant

À chaque inscription, `ProvisionTenantJob` crée automatiquement un CNAME :
`{slug}.{DNS_ZONE} → {DNS_ZONE}`

> Le domaine est configuré via `DNS_ZONE` dans `.env` — aucune valeur en dur dans le code.

### Développement local — désactiver le DNS

En local, il n'y a pas de DNS à créer. Le tenant est identifié via le header HTTP `X-Tenant`
(pas par sous-domaine). Il faut impérativement désactiver l'automation DNS dans `.env` :

```env
DNS_PROVIDER=none
```

Sans ça, `ProvisionTenantJob` tente d'appeler l'API cPanel ou Cloudflare et échoue.

> Le frontend envoie automatiquement `X-Tenant: {slug}` si un slug est saisi sur la page `/auth`
> ou si le cookie `tenant` est présent.

### Changer de fournisseur

Modifier uniquement `DNS_PROVIDER` dans `.env` — aucun code à toucher.

| DNS_PROVIDER | Fournisseurs compatibles |
|---|---|
| `cpanel` | o2Switch, LWS, Infomaniak, PlanetHoster, tout hébergeur cPanel |
| `cloudflare` | Universel — si les DNS sont délégués à Cloudflare |
| `none` | Pas d'automation, création manuelle |

### Passer de cPanel à Cloudflare

1. Déléguer les DNS vers Cloudflare (panneau o2Switch)
2. Créer un A record racine dans Cloudflare : `{DNS_ZONE} → IP serveur`
3. `.env` : `DNS_PROVIDER=cloudflare` + `DNS_CLOUDFLARE_API_TOKEN` + `DNS_CLOUDFLARE_ZONE_ID`
4. `php artisan config:clear && php artisan queue:restart`

### Diagnostiquer un problème DNS

```bash
grep -E "\[DNS\]|\[Provisioning\]|\[DNS:cPanel\]" storage/logs/laravel-$(date +%Y-%m-%d).log
```

---

## 10. Vérifications post-déploiement

### Queue worker

```bash
screen -ls | grep erp-worker
php artisan queue:monitor default,sms,email
php artisan queue:failed
```

### WebSocket

```bash
screen -ls | grep reverb
ss -tlnp | grep 8080
php artisan tinker --execute="echo config('webpush.vapid.public_key');"
```

### Scheduler

```bash
php artisan schedule:list
php artisan crm:envoyer-rappels --dry-run
```

### Inscription tenant (test de bout en bout)

```bash
# 1. S'assurer que le worker tourne
# 2. S'inscrire sur /register
# 3. Vérifier les logs DNS
grep -E "\[DNS\]|\[Provisioning\]" storage/logs/laravel-$(date +%Y-%m-%d).log

# 4. Vérifier le statut (remplacer APP_URL et slug)
curl https://api.votre-domaine.com/api/v1/tenants/status/mon-entreprise
# → provisioning_status: ready

# 5. Vérifier que le CNAME est visible dans o2Switch / Zone Editor
# 6. Se connecter via le lien reçu par email
```

---

## 11. Checklist complète

### Premier déploiement

**Serveur**
- [ ] PHP 8.2+ avec toutes les extensions (dont `gmp`)
- [ ] MySQL 8.0+ — master DB créée : `CREATE DATABASE erp_api`
- [ ] Droits MySQL accordés à `DB_USERNAME` : `GRANT CREATE` + `GRANT CREATE USER` + `GRANT ALL ON erp_api.*` + `GRANT ALL ON erp_tenant_%.*` + `GRANT GRANT OPTION ON erp_tenant_%.*` (voir section 2)
- [ ] Node.js disponible (`node --version`)
- [ ] Wildcard DNS `*.{DNS_ZONE} → IP serveur` configuré (remplacer `{DNS_ZONE}` par la valeur du `.env`)

**Configuration**
- [ ] `.env` rempli entièrement (copié depuis `.env.production`)
- [ ] `APP_NAME="ASNEC ERP"` (pas "Laravel")
- [ ] `DB_CONNECTION=master`, `DB_MASTER_DATABASE=erp_api`, `DB_QUEUE_CONNECTION=master`
- [ ] `FRONTEND_URL` correct (URL du backoffice)
- [ ] Clés Reverb générées : `openssl rand -hex 8` (ID), `openssl rand -hex 16` (key/secret)
- [ ] Clés VAPID générées via Node.js (section 8.1) — backend + frontend
- [ ] `DNS_PROVIDER=none` en local / `DNS_PROVIDER=cpanel|cloudflare` en production
- [ ] `DNS_ZONE`, `DNS_CPANEL_*` remplis (si production avec DNS_PROVIDER != none)

**Installation**
- [ ] `bash deploy.sh --install` (ou étapes manuelles section 4)
- [ ] `php artisan migrate --database=master --force`
- [ ] `php artisan db:seed --class="Database\Seeders\MasterSeeder" --database=master --force`
- [ ] `php artisan db:seed --class=EmailConfigurationSeeder`

**Processus**
- [ ] Queue worker lancé dans screen (`screen -S erp-worker`)
- [ ] Reverb lancé dans screen (`screen -S reverb`)
- [ ] Crontab scheduler ajouté (`* * * * * ... schedule:run`)
- [ ] Crontab watchdog Reverb ajouté (`@reboot` + watchdog)
- [ ] Port 8080 ouvert (`ufw allow 8080/tcp`)

**Vérifications**
- [ ] `php artisan schedule:list` — tâches présentes
- [ ] Test inscription → email reçu avec branding "ASNEC ERP"
- [ ] CNAME visible dans o2Switch / Cloudflare
- [ ] Connexion avec identifiants reçus par email fonctionne

---

## 12. Mise à jour (déploiements suivants)

> ⚠️ Ne jamais régénérer les clés VAPID ni Reverb.

```bash
# 1. Maintenance
php artisan down --retry=60

# 2. Code
composer install --no-dev --optimize-autoloader

# 3. Config
php artisan config:clear
php artisan config:cache && php artisan route:cache

# 4. Migrations et setup
php artisan migrate --database=master --force
php artisan tenant:migrate-all --force
php artisan setup:entreprise --all --force

# 5. Redémarrer les processus
php artisan queue:restart           # worker s'arrête proprement, relancer dans screen
screen -S reverb -X quit            # tuer Reverb
screen -dmS reverb bash -c 'cd /chemin && php artisan reverb:start --host=0.0.0.0 --port=8080'

# 6. Remettre en ligne
php artisan up
```

### Checklist de mise à jour

- [ ] `php artisan config:clear` si `.env` modifié
- [ ] Clés VAPID inchangées (vérifier : `php artisan tinker --execute="echo config('webpush.vapid.public_key');"`)
- [ ] Worker redémarré (`queue:restart` + relance dans screen)
- [ ] Reverb redémarré
- [ ] `php artisan schedule:list` — aucune tâche disparue
