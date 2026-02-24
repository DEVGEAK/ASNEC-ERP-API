# README — Déploiement en production

---

## Système de notifications in-app (24/02/2026)

### Contexte

Ajout du système de notifications temps réel (in-app + email + SMS) avec rappels automatiques CRM (activités et relances). Un queue worker et un scheduler tournent déjà en production pour les SMS et emails existants — **la plupart de l'infrastructure est donc déjà en place**.

---

### Ce qu'il faut faire

#### 1. Migrations

```bash
php artisan migrate
```

Crée les tables et colonnes suivantes :
- `app_notifications` — stockage des notifications in-app
- `activite_crm.rappel_j_envoye` + `rappel_j_moins_1_envoye` — flags anti-doublon
- `suivi_relances_tiers.rappel_j_envoye` + `rappel_j_moins_1_envoye` — flags anti-doublon

#### 2. Vérifier le crontab (scheduler)

```bash
crontab -l
```

La ligne suivante doit être présente (elle l'est probablement déjà) :

```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Si elle existe → **rien à faire**, la commande `crm:envoyer-rappels` sera automatiquement exécutée chaque jour à 07:00 (Africa/Brazzaville).

Si elle n'existe pas encore :

```bash
crontab -e
# Ajouter la ligne ci-dessus en adaptant le chemin
```

#### 3. Variable d'environnement (optionnel)

Les emails de notification contiennent un lien vers le backoffice. Vérifier que `.env` contient :

```env
FRONTEND_URL=https://ton-backoffice.com
```

---

### Ce qu'il ne faut PAS faire

| Action | Raison |
|---|---|
| Démarrer un nouveau queue worker | Le worker existant prend automatiquement les nouveaux jobs |
| Configurer email/SMS | Déjà en place pour les jobs existants |
| Créer une nouvelle queue | `EnvoyerNotificationJob` utilise la queue `default`, déjà consommée |

---

### Vérification après déploiement

```bash
# 1. Simuler les rappels CRM sans rien envoyer
php artisan crm:envoyer-rappels --dry-run

# 2. Envoi réel (à faire sur un utilisateur de test)
php artisan crm:envoyer-rappels

# 3. Injecter une notification de test via Tinker
php artisan tinker
```

```php
use App\Services\NotificationService;

NotificationService::envoyer(
    userIds: [1],
    module:  'crm',
    type:    'test',
    titre:   'Test déploiement',
    message: 'Le système de notifications fonctionne correctement.',
    options: [
        'icon'          => 'i-heroicons-check-circle',
        'icon_color'    => 'green',
        'envoyer_email' => false,
        'envoyer_sms'   => false,
    ],
);
```

Vérifier dans le backoffice que la notification apparaît dans la cloche.

---

### Documentation complète

- `documentation_base_erp/SystemeNotifications.md` — architecture backend, API REST, SSE, usage multi-module
