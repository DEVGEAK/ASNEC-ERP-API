# ErpConfigurations — Table de paramétrage du scheduler

**Module :** `modules/settings_erp`
**Table :** `settings_emails_configurations`
**Implémenté le :** 2026-02-26

---

## Rôle

`settings_emails_configurations` est la table centrale de paramétrage des tâches planifiées de l'ERP.
Chaque ligne représente un comportement configurable, identifié par un `tag` unique.
Les jobs et schedulers lisent cette table au runtime pour adapter leur comportement sans toucher au code.

---

## Structure de la table

| Colonne | Type | Description |
|---|---|---|
| `id` | bigint, auto-increment | Clé primaire |
| `nom` | varchar(150) | Libellé lisible par un humain |
| `module` | varchar(100) | Module ERP concerné (ex: `crm`, `raa`) |
| `tag` | varchar(100), **unique** | Clé de lookup utilisée dans le code |
| `valeur` | tinyint unsigned (0–23) | Heure d'envoi du rappel (ex: `10` = 10h00) |
| `jour_rappel` | tinyint unsigned | Nombre de jours avant l'événement (ex: `1` = J-1, `2` = J-2) |
| `created_at` / `updated_at` | timestamp | Audit automatique Laravel |

---

## Données initiales (seeder)

| nom | module | tag | valeur | jour_rappel |
|---|---|---|---|---|
| temps de rappel avant event | crm | `RAPPEL_EMAIL_EVENTS` | 10 | 1 |

**Interprétation :**
- Le job CRM envoie ses rappels à **10h00**
- Il notifie les utilisateurs concernés **1 jour avant** chaque activité/relance planifiée

---

## Model

**Fichier :** `modules/settings_erp/src/App/Models/EmailConfiguration.php`
**Namespace :** `Asnec\SettingsErp\App\Models\EmailConfiguration`

```php
use Asnec\SettingsErp\App\Models\EmailConfiguration;

// Récupérer une config par son tag
$config = EmailConfiguration::getByTag('RAPPEL_EMAIL_EVENTS');

$heure      = $config?->valeur;       // int (0-23)
$jourAvant  = $config?->jour_rappel;  // int
```

La méthode `getByTag()` retourne `null` si le tag est introuvable — toujours prévoir un fallback.

---

## Comment lire la config dans un ServiceProvider (scheduling dynamique)

```php
use Asnec\SettingsErp\App\Models\EmailConfiguration;
use Illuminate\Support\Facades\Schedule;

// Dans boot()
$heure = '07:00'; // fallback si table absente
try {
    $config = EmailConfiguration::getByTag('MON_TAG');
    if ($config) {
        $heure = str_pad($config->valeur, 2, '0', STR_PAD_LEFT) . ':00';
    }
} catch (\Throwable) {
    // table inaccessible en phase de migration initiale
}

Schedule::command('mon-module:ma-commande')
    ->dailyAt($heure)
    ->timezone('Africa/Brazzaville')
    ->withoutOverlapping();
```

> **Important :** Le `try/catch` autour de la lecture DB est obligatoire dans les ServiceProviders.
> Lors de la première migration (`php artisan migrate`), les tables du module peuvent ne pas encore exister.

---

## Comment lire la config dans un Service (logique métier)

```php
public function getJourRappel(): int
{
    try {
        $config = EmailConfiguration::getByTag('MON_TAG');
        return $config?->jour_rappel ?? 1; // fallback à 1 jour
    } catch (\Throwable) {
        return 1;
    }
}
```

---

## Ajouter une nouvelle entrée de configuration

### 1. Ajouter dans le seeder

Ouvrir `modules/settings_erp/src/database/seeders/EmailConfigurationSeeder.php` et ajouter dans le tableau `$configs` :

```php
[
    'nom'         => 'Description lisible',
    'module'      => 'nom_du_module',
    'tag'         => 'MON_NOUVEAU_TAG',
    'valeur'      => 8,   // envoyer à 08h00
    'jour_rappel' => 2,   // 2 jours avant l'événement
],
```

### 2. Relancer le seeder

```bash
php artisan db:seed --class="Asnec\SettingsErp\Database\Seeders\EmailConfigurationSeeder"
```

Le seeder utilise `updateOrCreate` — il est **idempotent** : sans danger à relancer plusieurs fois.

### 3. Utiliser le tag dans le code

```php
$config = EmailConfiguration::getByTag('MON_NOUVEAU_TAG');
```

---

## Tags existants

| Tag | Module | valeur par défaut | jour_rappel par défaut | Utilisé par |
|---|---|---|---|---|
| `RAPPEL_EMAIL_EVENTS` | crm | 10 (10h00) | 1 (J-1) | `RappelCrmService`, `CrmServiceProvider` |

---

## Fichiers concernés

```
modules/settings_erp/
├── src/
│   ├── SettingsErpServiceProvider.php
│   ├── App/Models/
│   │   └── EmailConfiguration.php
│   └── database/
│       ├── migrations/
│       │   └── 2026_02_26_000001_create_settings_emails_configurations_table.php
│       └── seeders/
│           └── EmailConfigurationSeeder.php
```
