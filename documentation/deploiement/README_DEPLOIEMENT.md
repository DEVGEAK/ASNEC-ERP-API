# Guide de Déploiement — ASNEC ERP API

**Dernière mise à jour :** 2026-03-03

---

## Vue d'ensemble

L'API repose sur deux processus permanents à maintenir vivants sur le serveur :

| Processus | Rôle | Outil |
|---|---|---|
| **Queue worker** | Traite les jobs : envoi SMS, envoi email, notifications in-app | `screen` |
| **Scheduler** | Déclenche les tâches planifiées (rappels CRM, rappels RDV) | `crontab` |

Ces deux processus sont **indépendants** et doivent tourner en parallèle.

---

## 1. Variables d'environnement (.env)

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

### Frontend (liens dans les emails)
```env
FRONTEND_URL=https://ton-backoffice.com
APP_URL=https://ton-api.com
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

À chaque déploiement :

```bash
php artisan migrate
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

## 4. Queue Worker (screen)

Le worker consomme tous les jobs SMS et email envoyés par l'application.
Il doit **toujours tourner** — utiliser `screen` pour le maintenir en arrière-plan.

### Queues utilisées

| Queue | Contenu |
|---|---|
| `sms-urgent` | SMS urgents |
| `sms-high` | SMS haute priorité (ex: rappels RDV du jour) |
| `sms` | SMS normaux |
| `sms-low` | SMS faible priorité |
| `email-urgent` | Emails urgents |
| `email-high` | Emails haute priorité |
| `email` | Emails normaux |
| `email-low` | Emails faible priorité |
| `default` | Notifications in-app, jobs divers |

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

- [ ] Variables `.env` configurées (Brevo, Wirepick, FRONTEND_URL)
- [ ] Extension GMP activée dans `php.ini` (`php -r "echo extension_loaded('gmp');"`)
- [ ] Clés VAPID générées via Node.js (voir `DEPLOIEMENT_WEBSOCKET.md` section 0) et ajoutées dans les `.env`
- [ ] `php artisan migrate` (inclut la table `push_subscriptions`)
- [ ] Seeder `EmailConfigurationSeeder` exécuté
- [ ] Crontab configuré (`crontab -l` montre la ligne `schedule:run`)
- [ ] Crontab Reverb : `@reboot` + watchdog ajoutés (voir `DEPLOIEMENT_WEBSOCKET.md` section 3)
- [ ] Worker lancé dans screen (`screen -S erp-worker`)
- [ ] Reverb lancé dans screen (`screen -S reverb`)
- [ ] Port 8080 ouvert dans le firewall
- [ ] `php artisan schedule:list` affiche les 3 tâches avec les bonnes heures
- [ ] Dry-run CRM sans erreur : `php artisan crm:envoyer-rappels --dry-run`
- [ ] Dry-run RDV sans erreur : `php artisan rdv:send-day-reminders --test`
- [ ] Notification de test visible dans le backoffice

### Déploiement de mise à jour

> ⚠️ **Ne jamais regénérer les clés VAPID ni les clés Reverb lors d'une mise à jour.**
> Ces valeurs doivent rester identiques à celles du premier déploiement.
> Les retrouver dans le `.env` actuel du serveur avant toute manipulation.

- [ ] `php artisan migrate`
- [ ] `php artisan config:clear` (obligatoire si `.env` modifié, évite les valeurs obsolètes en cache)
- [ ] `php artisan route:cache && php artisan config:cache` (optimisation)
- [ ] `php artisan queue:restart` puis relancer le worker dans screen (`screen -r erp-worker`)
- [ ] Redémarrer Reverb : `screen -r reverb` → Ctrl+C → `php artisan reverb:start --host=0.0.0.0 --port=8080`
- [ ] `php artisan schedule:list` — vérifier qu'aucune tâche n'a disparu
- [ ] Vérifier les clés VAPID en config : `php artisan tinker --execute="echo config('webpush.vapid.public_key');"`

---

## Documentation technique

| Fichier | Contenu |
|---|---|
| `deploiement/DEPLOIEMENT_WEBSOCKET.md` | Reverb en prod, VAPID, push notifications, reverse proxy Nginx |
| `base_erp/SystemeNotifications.md` | Architecture notifications, API REST, SSE |
| `base_erp/TachesPlannifieesCRM.md` | Scheduler CRM, flux complet, monitoring SQL |
| `base_erp/ErpConfigurations.md` | Table `settings_emails_configurations`, ajout de tags |
| `base_erp/GuideRappelsModule.md` | Ajouter des rappels dans un nouveau module |
