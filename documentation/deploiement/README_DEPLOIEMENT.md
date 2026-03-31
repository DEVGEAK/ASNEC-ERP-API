# Guide de Déploiement — ASNEC ERP API

**Dernière mise à jour :** 2026-03-31

---

## Architecture SaaS — Vue d'ensemble

L'ERP est **multi-tenant** (database-per-tenant). Chaque client a sa propre base de données MySQL isolée.

```
DB MASTER (erp_api)          ← connexion 'master' dans config/database.php
  └── tenants                ← liste des clients
  └── jobs / failed_jobs     ← queue anchored sur master
  └── cache / sessions

DB Tenant A (erp_tenant_clienta)   ← créée automatiquement à l'inscription
  └── toutes les tables ERP du client A

DB Tenant B (erp_tenant_clientb)
  └── toutes les tables ERP du client B
```

**Identification du tenant :**
- Production : sous-domaine `clienta.erp.com`
- Développement local : header HTTP `X-Tenant: clienta`

**Inscription publique :**
`POST /api/v1/public/tenants/register` → déclenche `ProvisionTenantJob` en queue → crée DB + migre + crée admin + envoie email.

---

## Vue d'ensemble

L'API repose sur deux processus permanents à maintenir vivants sur le serveur :

| Processus | Rôle | Outil |
|---|---|---|
| **Queue worker** | Traite les jobs : envoi SMS, envoi email, notifications in-app | `screen` |
| **Scheduler** | Déclenche les tâches planifiées (rappels CRM, rappels RDV) | `crontab` |

Ces deux processus sont **indépendants** et doivent tourner en parallèle.

---

## 1. Script de déploiement automatisé (`deploy.sh`)

Le fichier `deploy.sh` à la racine du projet gère le cycle de vie complet :

```bash
# Première installation (une seule fois)
bash deploy.sh --install

# Mise à jour de l'application
bash deploy.sh --update

# Provisionner un nouveau tenant manuellement
bash deploy.sh --tenant=clienta --tenant-name="Client A SARL"
```

Le script `--install` effectue dans l'ordre :
1. `composer install --no-dev`
2. `php artisan key:generate` (si clé absente)
3. `php artisan storage:link`
4. `php artisan migrate --database=master` (master DB uniquement)
5. `php artisan passport:install`
6. Caches de production (`config:cache`, `route:cache`, `event:cache`)
7. Configuration Supervisor (workers + Reverb)
8. Crontab (`/etc/cron.d/erp-scheduler`)

> Copier `.env.production` en `.env` et remplir toutes les valeurs **avant** de lancer `--install`.

---

## 2. Variables d'environnement (.env)

Vérifier que les variables suivantes sont correctement définies en production.

### Queue
```env
QUEUE_CONNECTION=database
```

### Email (Brevo)
```env
MAIL_MAILER=smtp
BREVO_ENABLED=true
BREVO_API_KEY=ta_cle_api_brevo
BREVO_FROM_ADDRESS=no-reply@asnecit.com
BREVO_FROM_NAME=ASNEC
BREVO_REPLY_TO=contact@asnecit.com
```

### SMS (Wirepick)
```env
SMS_DEFAULT_PROVIDER=wirepick
WIREPICK_CLIENT=Prosper
WIREPICK_API_KEY=ta_cle_api_wirepick
WIREPICK_SENDER_ID=ASNEC-IT
SMS_QUEUE_CONNECTION=database
```

### Multi-Tenant — Master DB
```env
DB_CONNECTION=master
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_api          # master DB — contient uniquement tenants + jobs
DB_USERNAME=erp_master_user
DB_PASSWORD=

# Ancre la queue sur la master DB (OBLIGATOIRE — sinon crash après chaque job)
DB_QUEUE_CONNECTION=master
```

### Frontend (liens dans les emails)
```env
FRONTEND_URL=https://app.erp.com      # URL du backoffice Nuxt (lien dans TenantReadyMail)
APP_URL=https://api.erp.com
```

### WebSocket temps réel (Reverb)
```env
REVERB_APP_ID=<valeur générée à l'installation>
REVERB_APP_KEY=<valeur générée à l'installation>
REVERB_APP_SECRET=<valeur générée à l'installation>
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=http
```

> ⚠️ `REVERB_APP_KEY` doit correspondre exactement à `VITE_REVERB_APP_KEY` dans le `.env` frontend.

### Notifications push navigateur (VAPID)

> ⚠️ **Ces clés doivent être générées une seule fois par serveur et ne jamais être changées ensuite.**
> Changer les clés VAPID invalide toutes les subscriptions push des utilisateurs — ils devront réautoriser les notifications.

```env
VAPID_PUBLIC_KEY=<générer une fois via Node.js — voir DEPLOIEMENT_WEBSOCKET.md section 0>
VAPID_PRIVATE_KEY=<générer une fois via Node.js — voir DEPLOIEMENT_WEBSOCKET.md section 0>
```

**Extension PHP requise :** `extension=gmp` dans `php.ini` (nécessaire pour la crypto WebPush).
Si GMP est absent, les notifications push échouent silencieusement (elles ne bloquent pas l'envoi des messages).

---

## 2. Extension GMP (une seule fois à l'installation)

L'extension GMP est requise pour que les notifications push navigateur fonctionnent.

```bash
# Vérifier si GMP est activé
php -r "echo extension_loaded('gmp') ? 'GMP OK' : 'GMP MANQUANT';"
```

Si GMP est absent :
1. Ouvrir `php.ini` (`php --ini` pour trouver le fichier)
2. Décommenter ou ajouter : `extension=gmp`
3. Redémarrer PHP-FPM / Apache

---

## 3. Migrations

### Première installation — Master DB uniquement

```bash
# Crée : tenants, jobs, failed_jobs, job_batches, cache, sessions, passport...
php artisan migrate --database=master --force
```

> **Ne jamais** lancer `php artisan migrate` sans `--database=master` lors du premier déploiement.
> Sans cet argument, Laravel tente de migrer toutes les tables dans la connexion par défaut (`master`)
> mais des tables comme `users` ne doivent PAS exister dans la master DB.

### Mise à jour

```bash
# 1. Migrer la master DB
php artisan migrate --database=master --force

# 2. Migrer tous les tenants actifs
php artisan tenant:migrate-all --force
```

### Provisioning manuel d'un tenant (via Artisan)

```bash
# Crée le tenant + sa DB + migrations + admin
php artisan tenant:setup clienta --name="Client A SARL" --email=admin@clienta.com

# Ou en deux étapes séparées
php artisan tenant:create "Client A SARL" clienta --email=admin@clienta.com
php artisan tenant:migrate clienta
```

### Tables créées ou modifiées à ce jour

| Table | Changement |
|---|---|
| `app_notifications` | Créée — stockage notifications in-app |
| `activite_crm` | `rappel_j_envoye`, `rappel_j_moins_1_envoye` ajoutés |
| `suivi_relances_tiers` | `rappel_j_envoye`, `rappel_j_moins_1_envoye` ajoutés |
| `contact_tiers` | `email` ajouté |
| `settings_emails_configurations` | Créée — paramétrage du scheduler |
| `communication_logs` | Créée — historique SMS/email |
| `jobs` | Créée — queue database |
| `failed_jobs` | Créée — jobs échoués |

### Seeder (une seule fois)

```bash
php artisan db:seed --class="Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder"
```

Insère la configuration du scheduler CRM (heure d'envoi, délai de rappel).

---

## 4. Inscription publique des tenants (flux automatique)

Quand un nouveau client s'inscrit via le backoffice (`/register`) :

```
1. POST /api/v1/public/tenants/register
   → Crée enregistrement Tenant (status=suspended, provisioning_status=pending)
   → Dispatch ProvisionTenantJob en queue

2. ProvisionTenantJob (exécuté par le worker)
   → CREATE DATABASE erp_tenant_{slug}
   → php artisan migrate --database=tenant
   → Crée Personne + Agent + User admin dans la DB tenant
   → Marque tenant status=active, provisioning_status=ready
   → Envoie TenantReadyMail (lien de connexion + identifiants)

3. Le client poll GET /api/v1/public/tenants/status/{slug}
   → Page /provisioning du backoffice affiche la progression
   → Quand ready=true : bouton "Accéder à mon espace" → /auth?tenant={slug}
```

> **Prérequis :** Le queue worker doit tourner pour que `ProvisionTenantJob` s'exécute.
> Sans worker, l'espace reste en `pending` indéfiniment.

---

## 5. Queue Worker (Supervisor — recommandé en production)

Le worker consomme tous les jobs de l'application. Il doit **toujours tourner**.
Le script `deploy.sh --install` configure Supervisor automatiquement (`/etc/supervisor/conf.d/erp-worker.conf`).

### Queues utilisées

| Queue | Contenu |
|---|---|
| `default` | **ProvisionTenantJob** (inscription tenants), notifications in-app, jobs divers |
| `sms-urgent` | SMS urgents |
| `sms-high` | SMS haute priorité (ex: rappels RDV du jour) |
| `sms` | SMS normaux |
| `sms-low` | SMS faible priorité |
| `scheduled` | Communications planifiées |
| `campaigns` | Campagnes marketing |

### Lancer le worker

```bash
screen -S erp-worker
```

Dans la session screen :

```bash
cd /chemin/vers/ASNEC-ERP-API

php artisan queue:work database \
  --queue=sms-urgent,sms-high,sms,sms-low,email-urgent,email-high,email,email-low,default \
  --tries=3 \
  --timeout=60 \
  --sleep=3
```

Détacher la session sans la fermer : **`Ctrl + A` puis `D`**

### Commandes screen utiles

```bash
# Voir les sessions actives
screen -ls

# Reprendre la session du worker
screen -r erp-worker

# Vérifier que le worker tourne (depuis l'extérieur de screen)
screen -ls | grep erp-worker
```

### Redémarrer le worker après un déploiement

Le worker doit être redémarré après chaque déploiement pour prendre en compte le nouveau code :

```bash
# Réattacher la session
screen -r erp-worker

# Arrêter proprement (attend la fin du job en cours)
# Ctrl + C

# Relancer
php artisan queue:work database \
  --queue=sms-urgent,sms-high,sms,sms-low,email-urgent,email-high,email,email-low,default \
  --tries=3 \
  --timeout=60 \
  --sleep=3
```

> **Alternative propre :** `php artisan queue:restart` envoie un signal d'arrêt au worker après le job en cours, sans le tuer brutalement. Le worker doit ensuite être relancé manuellement.

---

## 5. Tâches planifiées (crontab)

Le crontab déclenche `php artisan schedule:run` toutes les minutes.
Laravel se charge ensuite de n'exécuter que les commandes dont l'heure est arrivée.

### Configurer le crontab

```bash
crontab -e
```

Ajouter la ligne (adapter le chemin) :

```
* * * * * cd /chemin/vers/ASNEC-ERP-API && php artisan schedule:run >> /dev/null 2>&1
```

Vérifier que la ligne est en place :

```bash
crontab -l
```

### Tâches planifiées actives

| Commande | Heure | Timezone | Rôle |
|---|---|---|---|
| `crm:envoyer-rappels` | **10:00** *(configurable)* | Africa/Brazzaville | Rappels activités CRM + relances planifiées |
| `rdv:send-day-reminders` | **07:00** | Africa/Brazzaville | SMS rappel RDV du jour même |
| `rdv:send-reminders` | **12:00** | Africa/Brazzaville | SMS rappel RDV à venir (date_rappel) |

> L'heure de `crm:envoyer-rappels` est lue dynamiquement depuis la table `settings_emails_configurations`
> (tag `RAPPEL_EMAIL_EVENTS`, champ `valeur`). Actuellement : **10h00**.
> La modifier en base suffit — pas besoin de toucher au crontab ni au code.

### Vérifier les tâches planifiées

```bash
php artisan schedule:list
```

---

## 6. Vérifications post-déploiement

### Queue worker

```bash
# Worker actif ?
screen -ls | grep erp-worker

# Jobs en attente
php artisan queue:monitor default,sms,email

# Jobs échoués
php artisan queue:failed

# Relancer tous les jobs échoués
php artisan queue:retry all
```

### Scheduler

```bash
# Tâches enregistrées et heures prévues
php artisan schedule:list

# Lancer manuellement le scheduler (simule le crontab)
php artisan schedule:run
```

### Tâches CRM (dry-run)

```bash
php artisan crm:envoyer-rappels --dry-run
```

### Tâches RDV (dry-run)

```bash
php artisan rdv:send-reminders --test
php artisan rdv:send-day-reminders --test
```

### Notification de test (Tinker)

```bash
php artisan tinker
```

```php
App\Services\NotificationService::envoyer(
    userIds: [1],
    module:  'crm',
    type:    'test',
    titre:   'Test déploiement',
    message: 'Queue worker et scheduler opérationnels.',
    options: ['icon_color' => 'green', 'envoyer_email' => false, 'envoyer_sms' => false],
);
```

Vérifier que la notification apparaît dans la cloche du backoffice.

---

## 7. Checklist complète

### Premier déploiement

**Prérequis serveur**
- [ ] PHP 8.2+ avec extensions : `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`, `gd`, `pcntl`, `sockets`
- [ ] Extension GMP activée dans `php.ini` (`php -r "echo extension_loaded('gmp');"`)
- [ ] MySQL 8.0+ — créer la master DB : `CREATE DATABASE erp_api CHARACTER SET utf8mb4;`
- [ ] Supervisor installé (`apt install supervisor`)
- [ ] Wildcard DNS configuré : `*.erp.com → IP du serveur`

**Configuration**
- [ ] Copier `.env.production` → `.env` et remplir **toutes** les valeurs
- [ ] `DB_CONNECTION=master`, `DB_DATABASE=erp_api`, `DB_QUEUE_CONNECTION=master`
- [ ] `FRONTEND_URL=https://app.erp.com` (URL du backoffice — utilisée dans les emails d'inscription)
- [ ] `APP_URL=https://api.erp.com`
- [ ] Clés Reverb générées : `openssl rand -hex 8` (ID) et `openssl rand -hex 16` (key/secret)
- [ ] Clés VAPID générées via Node.js (voir `DEPLOIEMENT_WEBSOCKET.md` section 0)
- [ ] Brevo : `BREVO_API_KEY`, `MAIL_USERNAME`, `MAIL_PASSWORD`

**Installation**
- [ ] `bash deploy.sh --install` (fait tout : composer, key:generate, migrate master, passport, supervisor, cron)
- [ ] Vérifier Supervisor : `supervisorctl status` → `erp-worker` et `erp-reverb` en `RUNNING`
- [ ] Vérifier crontab : `cat /etc/cron.d/erp-scheduler`
- [ ] Port 8080 ouvert dans le firewall (`ufw allow 8080`)

**Vérifications fonctionnelles**
- [ ] `php artisan schedule:list` — affiche les tâches planifiées
- [ ] Test inscription : `POST /api/v1/public/tenants/register` → email reçu
- [ ] `GET /api/v1/public/tenants/status/{slug}` → `provisioning_status: ready`
- [ ] Connexion avec les identifiants reçus par email
- [ ] Dry-run CRM : `php artisan crm:envoyer-rappels --dry-run`

### Déploiement de mise à jour

> ⚠️ **Ne jamais regénérer les clés VAPID ni Reverb lors d'une mise à jour.**
> Les retrouver dans le `.env` actuel avant toute manipulation.

```bash
bash deploy.sh --update
```

Ou manuellement :
- [ ] `php artisan down --retry=60`
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php artisan migrate --database=master --force`
- [ ] `php artisan tenant:migrate-all --force`
- [ ] `php artisan optimize:clear && php artisan config:cache && php artisan route:cache`
- [ ] `supervisorctl restart erp-worker:* && supervisorctl restart erp-reverb`
- [ ] `php artisan up`
- [ ] Redémarrer Reverb : `screen -r reverb` → Ctrl+C → `php artisan reverb:start --host=0.0.0.0 --port=8080`
- [ ] `php artisan schedule:list` — vérifier qu'aucune tâche n'a disparu
- [ ] Vérifier les clés VAPID en config : `php artisan tinker --execute="echo config('webpush.vapid.public_key');"`

---

## Documentation technique

| Fichier | Contenu |
|---|---|
| `deploy.sh` | Script de déploiement automatisé (install / update / tenant) |
| `.env.production` | Template `.env` pour la production — à copier et remplir |
| `modules/tenants/AGENTS.md` | Architecture multi-tenant, TenantManager, TenantAwareJob, règles |
| `deploiement/DEPLOIEMENT_WEBSOCKET.md` | Reverb en prod, VAPID, push notifications, reverse proxy Nginx |
| `base_erp/SystemeNotifications.md` | Architecture notifications, API REST, SSE |
| `base_erp/TachesPlannifieesCRM.md` | Scheduler CRM, flux complet, monitoring SQL |
| `base_erp/ErpConfigurations.md` | Table `settings_emails_configurations`, ajout de tags |
| `base_erp/GuideRappelsModule.md` | Ajouter des rappels dans un nouveau module |
