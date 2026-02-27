# Guide de Déploiement — ASNEC ERP API

**Dernière mise à jour :** 2026-02-27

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

---

## 2. Migrations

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

## 3. Queue Worker (screen)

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

## 4. Tâches planifiées (crontab)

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

## 5. Vérifications post-déploiement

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

## 6. Checklist complète

### Premier déploiement

- [ ] Variables `.env` configurées (Brevo, Wirepick, FRONTEND_URL)
- [ ] `php artisan migrate`
- [ ] Seeder `EmailConfigurationSeeder` exécuté
- [ ] Crontab configuré (`crontab -l` montre la ligne `schedule:run`)
- [ ] Worker lancé dans screen (`screen -S erp-worker`)
- [ ] `php artisan schedule:list` affiche les 3 tâches avec les bonnes heures
- [ ] Dry-run CRM sans erreur : `php artisan crm:envoyer-rappels --dry-run`
- [ ] Dry-run RDV sans erreur : `php artisan rdv:send-day-reminders --test`
- [ ] Notification de test visible dans le backoffice

### Déploiement de mise à jour

- [ ] `php artisan migrate`
- [ ] `php artisan queue:restart` puis relancer le worker dans screen
- [ ] `php artisan schedule:list` — vérifier qu'aucune tâche n'a disparu

---

## Documentation technique

| Fichier | Contenu |
|---|---|
| `documentation_base_erp/SystemeNotifications.md` | Architecture notifications, API REST, SSE |
| `documentation_base_erp/TachesPlannifieesCRM.md` | Scheduler CRM, flux complet, monitoring SQL |
| `documentation_base_erp/ErpConfigurations.md` | Table `settings_emails_configurations`, ajout de tags |
| `documentation_base_erp/GuideRappelsModule.md` | Ajouter des rappels dans un nouveau module |
