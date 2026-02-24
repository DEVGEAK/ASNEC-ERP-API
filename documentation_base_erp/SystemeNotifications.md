# Système de Notifications — ASNEC ERP

**Implémenté le :** 2026-02-24
**Modules concernés :** Générique (app/) + CRM (modules/crm/)

---

## Vue d'ensemble

Système de notifications **multi-canal** et **multi-module** permettant d'envoyer des alertes aux utilisateurs via :

- **In-app** — notification visible dans l'interface (cloche dans le header)
- **Email** — envoi via Laravel Mail (queued)
- **SMS** — envoi via `NotificationSMS` job existant

Le système est **générique** : les classes de base (`AppNotification`, `EnvoyerNotificationJob`, `NotificationService`) vivent dans `app/` et peuvent être utilisées par n'importe quel module. La logique métier spécifique à chaque module reste dans le module concerné.

---

## Architecture

```
app/                                        ← Générique, réutilisable
├── Models/AppNotification.php              ← Modèle Eloquent (table app_notifications)
├── Mail/NotificationMailable.php           ← Mailable Markdown pour emails
├── Jobs/EnvoyerNotificationJob.php         ← Job queued (in-app + email + SMS)
├── Services/NotificationService.php        ← Façade statique d'envoi
└── Http/Controllers/
    └── AppNotificationController.php       ← API REST + SSE endpoint

modules/crm/src/                            ← Spécifique CRM
├── App/
│   ├── Services/RappelCrmService.php       ← Logique rappels activités & relances
│   └── Console/Commands/
│       └── EnvoyerRappelsCrmCommand.php    ← Commande Artisan
└── database/migrations/
    ├── 2026_02_24_000002_add_rappel_flags_to_activite_crm_table.php
    └── 2026_02_24_000003_add_rappel_flags_to_suivi_relances_tiers_table.php

database/migrations/
└── 2026_02_24_000001_create_app_notifications_table.php

resources/views/emails/
└── notification.blade.php                  ← Template email Markdown
```

---

## Base de données

### Table `app_notifications`

| Colonne          | Type              | Description                                      |
|------------------|-------------------|--------------------------------------------------|
| `id`             | bigint PK         | —                                                |
| `user_id`        | bigint FK→users   | Destinataire                                     |
| `module`         | varchar(50)       | Module source : `'crm'`, `'rh'`, `'stock'`…     |
| `type`           | varchar(100)      | Type métier : `'rappel_activite_j'`, `'alerte_stock'`… |
| `titre`          | varchar           | Titre court affiché dans le panel                |
| `message`        | text nullable     | Corps du message                                 |
| `action_url`     | varchar nullable  | URL relative frontend (ex: `/crm/leads/12/show`) |
| `icon`           | varchar(100)      | Nom icône Heroicons (défaut: `i-heroicons-bell-solid`) |
| `icon_color`     | varchar(30)       | Couleur Tailwind : `blue`, `orange`, `red`…      |
| `reference_id`   | bigint nullable   | ID de l'entité source (polymorphique)            |
| `reference_type` | varchar nullable  | Classe Eloquent de l'entité source               |
| `reference_label`| varchar nullable  | Nom lisible de l'entité source                   |
| `lu`             | boolean           | Défaut `false`                                   |
| `lu_at`          | timestamp nullable| Date de lecture                                  |
| `created_at`     | timestamp         | —                                                |
| `updated_at`     | timestamp         | —                                                |

**Index :** `(user_id, lu)`, `(user_id, created_at)`, `(module, type)`

### Champs ajoutés à `activite_crm`

| Colonne                    | Type    | Description                         |
|----------------------------|---------|-------------------------------------|
| `rappel_j_moins_1_envoye`  | boolean | Rappel J-1 déjà envoyé (anti-doublon)|
| `rappel_j_envoye`          | boolean | Rappel du jour déjà envoyé          |

### Champs ajoutés à `suivi_relances_tiers`

Mêmes deux champs : `rappel_j_moins_1_envoye`, `rappel_j_envoye`.

---

## Utilisation depuis n'importe quel module

```php
use App\Services\NotificationService;

NotificationService::envoyer(
    userIds: [1, 2, 3],           // int ou array d'int
    module:  'crm',               // identifiant du module
    type:    'rappel_activite_j', // type métier libre
    titre:   'Réunion client aujourd\'hui',
    message: 'Votre activité "Réunion client" est prévue aujourd\'hui 25/02.',
    options: [
        // Navigation frontend
        'action_url'      => '/crm/leads/42/show',

        // Apparence dans le panel
        'icon'            => 'i-heroicons-calendar-days',
        'icon_color'      => 'red',

        // Référence polymorphique (pour lien retour)
        'reference_id'    => 42,
        'reference_type'  => \Asnec\Crm\App\Models\ActiviteCrm::class,
        'reference_label' => 'Réunion client',

        // Canaux supplémentaires
        'envoyer_email'   => true,
        'envoyer_sms'     => true,
        'sujet_email'     => 'Rappel : Réunion client aujourd\'hui',

        // Queue spécifique (optionnel, défaut : 'default')
        'queue'           => 'notifications',
    ],
);
```

> `NotificationService::envoyer()` dédoublonne les `userIds`, ignore les valeurs nulles et dispatch un `EnvoyerNotificationJob` en queue database.

---

## Job `EnvoyerNotificationJob`

**Namespace :** `App\Jobs`
**Queue :** `default` (configurable via option `queue`)
**Tentatives :** 3 avec backoff 60s

Pour chaque utilisateur de la liste, le job :

1. Insère une ligne dans `app_notifications` (in-app)
2. Si `envoyer_email = true` et que l'utilisateur a un email → `Mail::to()->queue(NotificationMailable)`
3. Si `envoyer_sms = true` et que `user->agent->personne->telephone` existe → `NotificationSMS::dispatch()`

Les erreurs par canal sont catchées individuellement et loguées — un échec email n'empêche pas l'envoi SMS.

---

## API REST — Notifications

Toutes les routes sont sous `/api/v1/notifications/` et nécessitent `auth:api`.

| Méthode  | Route                        | Description                          |
|----------|------------------------------|--------------------------------------|
| `GET`    | `/notifications`             | Liste paginée (filtres: `lu`, `module`, `type`, `per_page`) |
| `GET`    | `/notifications/count`       | `{ unread_count: N }`                |
| `GET`    | `/notifications/stream`      | **SSE** — flux temps réel            |
| `PUT`    | `/notifications/lu-tout`     | Marquer toutes comme lues            |
| `PUT`    | `/notifications/{id}/lu`     | Marquer une notification comme lue   |
| `DELETE` | `/notifications/{id}`        | Supprimer une notification           |

### Exemples de réponses

**GET `/notifications?lu=false&module=crm`**
```json
{
  "status": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "module": "crm",
        "type": "rappel_activite_j",
        "titre": "Rappel du jour : Réunion client",
        "message": "L'activité \"Réunion client\" est prévue aujourd'hui 25/02/2026.",
        "action_url": "/crm/leads/12/show",
        "icon": "i-heroicons-calendar-days",
        "icon_color": "red",
        "lu": false,
        "lu_at": null,
        "created_at": "2026-02-25T07:00:15.000000Z"
      }
    ],
    "total": 3,
    "per_page": 20
  }
}
```

**GET `/notifications/count`**
```json
{ "status": true, "data": { "unread_count": 3 } }
```

---

## SSE — Temps réel

L'endpoint `GET /api/v1/notifications/stream` retourne un flux `text/event-stream`.

**Important :** le browser ne permet pas d'envoyer des headers custom avec `EventSource`. Utiliser `fetch()` avec `ReadableStream` côté frontend :

```ts
const response = await fetch('/api/v1/notifications/stream', {
  headers: { 'Authorization': `Bearer ${token}` },
})
const reader = response.body?.getReader()
const decoder = new TextDecoder()

while (true) {
  const { done, value } = await reader.read()
  if (done) break
  const text = decoder.decode(value)
  // Parser les lignes "data: {...}"
  const lines = text.split('\n').filter(l => l.startsWith('data: '))
  for (const line of lines) {
    const payload = JSON.parse(line.slice(6))
    // payload.unread_count, payload.latest, payload.ts
  }
}
```

**Format du payload SSE (toutes les 20 secondes) :**
```json
{
  "unread_count": 2,
  "latest": [
    {
      "id": 5,
      "module": "crm",
      "type": "rappel_relance_j_moins_1",
      "titre": "Rappel J-1 : Suivi téléphonique",
      "message": "La relance \"Suivi téléphonique\" est prévue pour demain 26/02/2026.",
      "action_url": "/crm/leads/8/show",
      "icon": "i-heroicons-phone-arrow-up-right",
      "icon_color": "orange",
      "created_at": "2026-02-25T07:00:20.000000Z"
    }
  ],
  "ts": "2026-02-25T07:00:20.000000Z"
}
```

La connexion est fermée automatiquement après 5 minutes (15 itérations × 20s) pour éviter les fuites mémoire — le client doit se reconnecter.

---

## Module CRM — Rappels automatiques

### `RappelCrmService`

**Namespace :** `Asnec\Crm\App\Services`

Traite les rappels J et J-1 pour les activités CRM et les relances tiers.

```php
// Injection automatique via le ServiceContainer
$service = app(RappelCrmService::class);

// Traiter tous les rappels d'un coup (utilisé par la commande)
$resultats = $service->traiterTousLesRappels();
// → ['activites_j' => 2, 'activites_j_m1' => 1, 'relances_j' => 0, 'relances_j_m1' => 3]

// Ou cibler un type spécifique
$service->envoyerRappelsActivites('J');          // Activités du jour
$service->envoyerRappelsActivites('J_MOINS_1'); // Activités de demain
$service->envoyerRappelsRelances('J');
$service->envoyerRappelsRelances('J_MOINS_1');
```

**Logique de notification :**
- **Activité** → notifie `created_by` + tous les `participants` (JSON array de user IDs), dédoublonnés
- **Relance** → notifie uniquement `created_by`
- Le flag `rappel_*_envoye = true` est posé après envoi pour éviter le doublon

**URL de redirection générée (priorité) :**
```
lead_id    → /crm/leads/{id}/show
opportunite_id → /crm/opportunites/{id}/show
tiers_id   → /crm/tiers/{id}/show
(aucun)    → /crm
```

### Commande Artisan

```bash
# Envoi réel (lancé par le scheduler)
php artisan crm:envoyer-rappels

# Mode simulation (aucun envoi, pour tester)
php artisan crm:envoyer-rappels --dry-run
```

**Sortie exemple :**
```
╔══════════════════════════════════════════╗
║       Rappels CRM — 25/02/2026 07:00    ║
╚══════════════════════════════════════════╝
+------------+-----------------+-----------------+
| Type       | Délai           | Rappels envoyés |
+------------+-----------------+-----------------+
| Activités  | Aujourd'hui (J) | 2               |
| Activités  | Demain (J-1)    | 1               |
| Relances   | Aujourd'hui (J) | 0               |
| Relances   | Demain (J-1)    | 3               |
+------------+-----------------+-----------------+
  ✓ Total : 6 rappel(s) dispatché(s) en queue.
```

### Scheduler

Enregistré dans `CrmServiceProvider::boot()` — aucune modification de `routes/console.php` nécessaire :

```php
Schedule::command('crm:envoyer-rappels')
    ->dailyAt('07:00')
    ->timezone('Africa/Brazzaville')
    ->withoutOverlapping()
    ->description('Rappels CRM — Activités et relances planifiées (J et J-1)');
```

---

## Déploiement

```bash
# 1. Migrer la base de données
php artisan migrate

# 2. S'assurer que le worker de queue tourne (en production: supervisor)
php artisan queue:work --queue=default

# 3. S'assurer que le scheduler tourne (crontab)
# * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1

# 4. Tester manuellement
php artisan crm:envoyer-rappels --dry-run
php artisan crm:envoyer-rappels
```

---

## Étendre à un nouveau module

1. **Appeler `NotificationService::envoyer()`** avec le `module` de votre choix — c'est tout.
2. Si le module a une logique de rappel planifié :
   - Créer une migration pour ajouter `rappel_*_envoye` sur la table concernée
   - Créer un `RappelXxxService` dans le module
   - Créer un `EnvoyerRappelsXxxCommand` dans le module
   - Enregistrer la commande + le scheduler dans le `XxxServiceProvider::boot()`

**Exemple pour un module RH (congés) :**
```php
// Dans RhServiceProvider::boot()
Schedule::command('rh:envoyer-rappels-conges')
    ->dailyAt('07:00')
    ->timezone('Africa/Brazzaville')
    ->withoutOverlapping();
```

```php
// Dans RappelRhService
NotificationService::envoyer(
    userIds: [$conge->user_id, $conge->validateur_id],
    module:  'rh',
    type:    'rappel_conge_j',
    titre:   "Congé prévu aujourd'hui",
    message: "Votre congé commence aujourd'hui {$dateFormatee}.",
    options: [
        'action_url'    => "/rh/conges/{$conge->id}",
        'icon'          => 'i-heroicons-calendar',
        'icon_color'    => 'green',
        'envoyer_email' => true,
        'envoyer_sms'   => false,
    ],
);
```

---

## Types de notifications CRM définis

| `type`                      | Déclencheur                            | Canal          |
|-----------------------------|----------------------------------------|----------------|
| `rappel_activite_j`         | Activité prévue aujourd'hui à 07:00    | in-app + email + SMS |
| `rappel_activite_j_moins_1` | Activité prévue demain à 07:00         | in-app + email + SMS |
| `rappel_relance_j`          | Relance prévue aujourd'hui à 07:00     | in-app + email + SMS |
| `rappel_relance_j_moins_1`  | Relance prévue demain à 07:00          | in-app + email + SMS |

---

## `AppNotification` — Scopes disponibles

```php
AppNotification::pourUser($userId)   // WHERE user_id = ?
AppNotification::nonLues()           // WHERE lu = false
AppNotification::lues()              // WHERE lu = true
AppNotification::parModule('crm')    // WHERE module = 'crm'
AppNotification::parType('rappel_activite_j') // WHERE type = ?

// Exemple combiné
$notifications = AppNotification::pourUser(auth()->id())
    ->nonLues()
    ->parModule('crm')
    ->orderByDesc('created_at')
    ->paginate(20);
```
