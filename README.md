# ASNEC ERP - API

> Application de gestion hospitalière - socle API Laravel

---

## Table des matières

- [Installation](#installation)
- [Configuration initiale](#configuration-initiale)
- [Multi-tenant](#multi-tenant)
- [Documentation technique](#documentation-technique)
- [Commandes de génération](#commandes-de-génération)
- [Files de travail (queues)](#files-de-travail-queues)

---

## Installation

### Étape 1 : Mise en place du socle API

- Mise en place du **BaseController** pour gérer les réponses API
- Configuration des **exceptions** dans `bootstrap/` et `app.php`
- Configuration du **log** dans `config/logging.php` (rechercher `asnec-health`)

### Étape 2 : Configuration initiale

```bash
php artisan key:generate
php artisan passport:keys
php artisan migrate:fresh --seed
php artisan referentiel:seed
php artisan passport:client --personal
```

---

## Multi-tenant

### Architecture des bases de données

| Base               | Rôle                                                                |
| ------------------ | ------------------------------------------------------------------- |
| `erp_api` (master) | Table `tenants` + infrastructure Laravel (cache, jobs, migrations)  |
| `erp_tenant_<slug>`| Toutes les tables applicatives du client                            |

La connexion active est basculée dynamiquement via `TenantManager` (header `X-Tenant` → middleware → `setTenant()`).

### Variables d'environnement clés

```env
# Hôtes MySQL autorisés pour les users tenant (local: localhost,127.0.0.1 / prod: adapter)
DB_TENANT_GRANT_HOSTS=localhost,127.0.0.1

# Préfixes des bases et users MySQL tenant
DB_TENANT_DB_PREFIX=erp_tenant_
DB_TENANT_USER_PREFIX=user_tenant_

# Mailer (log en dev, smtp en prod via Brevo)
MAIL_MAILER=log
```

### Provisioning d'un tenant

Le job `ProvisionTenantJob` s'exécute en arrière-plan via la queue `default` :

```
1. Création DB MySQL  →  2. User MySQL (par hôte grant)  →  3. Migrations tenant
→  4. Seeders tenant  →  5. Passport client  →  6. Rôles + admin  →  7. Email notification
```

```bash
# Lancer le worker (développement)
php artisan queue:work --queue=default --verbose --tries=1
```

### Guards migrations & seeders

Toutes les migrations applicatives contiennent un guard qui les empêche de s'exécuter sur master :

```php
if (DB::connection()->getDatabaseName() === config('database.connections.master.database')) { return; }
```

Pour patcher de nouvelles migrations (ajout de module, etc.) :

```bash
php artisan migrations:patch-tenant-guard
php artisan migrations:patch-tenant-guard --dry-run   # aperçu sans modifier
```

Les `DatabaseXxxSeeder` de chaque module ont le même guard.

### Commandes tenant

| Description                              | Commande                                                                                      |
| ---------------------------------------- | --------------------------------------------------------------------------------------------- |
| Seeder complet sur un tenant             | `php artisan tenant:seed --tenant=mon-slug`                                                   |
| Seeder sur plusieurs tenants             | `php artisan tenant:seed --tenant=slug1,slug2`                                                |
| Seeder sur tous les tenants actifs       | `php artisan tenant:seed --all`                                                               |
| Seeder spécifique sur un tenant          | `php artisan tenant:seed --tenant=mon-slug --seeder="Asnec\Referentiels\database\seeders\DatabaseReferentielSeeder"` |
| Seeder spécifique sur tous les tenants   | `php artisan tenant:seed --all --seeder="Asnec\Comptabilite\Database\Seeders\DatabaseComptabiliteSeeder"` |

### Initialisation (migrate:fresh)

`php artisan migrate:fresh --seed` ne peuple que la base **master** (tables tenant-management).
Les bases tenant sont peuplées automatiquement lors du provisioning, ou manuellement via `tenant:seed`.

---

## Documentation technique

> Toutes les procédures se trouvent dans le fichier **Doc_Technique_Modules_Users.md**.

---

## Commandes de génération

### Module utilisateur

Créer une commande permettant de créer un module :

```bash
php create-module-structure.php nomdumodule
```

### Base de données et référentiels

| Description           | Commande                                                                 |
| --------------------- | ------------------------------------------------------------------------ |
| Migrations + seed     | `php artisan migrate:fresh --seed`                                       |
| Référentiel           | `php artisan referentiel:seed`                                           |
| Client Passport       | `php artisan passport:client --personal`                                 |

### SMS (queue)

```bash
php artisan queue:work --queue=sms-urgent,sms-high,sms,sms-low --verbose
```

### Données de démonstration

| Entité           | Commande                                                                 |
| ---------------- | ------------------------------------------------------------------------ |
| Entreprise       | `php artisan setup:entreprise`                                           |
| Démo complète    | `php artisan demo-client:entreprise --leads=50 --opportunites=113 --factures=200` |
| Leads uniquement | `php artisan demo-client:entreprise --leads=50`                           |
| Autres volumes   | `php artisan demo-client:entreprise --opportunites=60 --factures=40`      |

### Catégories et prestations

```bash
php artisan categories-prestations:generate --categories=10 --categories-biens=10 --prestations=10
```

### Articles et services

| Description             | Commande                                                                 |
| ----------------------- | ------------------------------------------------------------------------ |
| Par défaut (50+30)      | `php artisan articles-services:generate`                                 |
| Personnalisé            | `php artisan articles-services:generate --articles=100 --services=100`   |
| Articles uniquement     | `php artisan articles-services:generate --articles=50 --services=0`      |
| Services uniquement     | `php artisan articles-services:generate --articles=0 --services=30`      |
| Sans tarifications      | `php artisan articles-services:generate --no-tarifications`              |
| Forcer la génération    | `php artisan articles-services:generate --force`                         |

### Données médicales

```bash
# Catégories (plainte, symptôme, pathologie) + plaintes et symptômes
php artisan medical:generate --categories-symptomes=200 --categories-plaintes=200 --categories-pathologies=200 --batch=100
```

### Départements

```bash
php artisan departments:generate --departments=200
```

### Hypothèses médicales

| Description                   | Commande                                                                 |
| ----------------------------- | ------------------------------------------------------------------------ |
| Par défaut (1 par pathologie) | `php artisan hypotheses:generate`                                        |
| Plusieurs propositions        | `php artisan hypotheses:generate --propositions-per-pathology=3`          |
| Nombre de symptômes           | `php artisan hypotheses:generate --symptomes-min=5 --symptomes-max=12`   |
| Personnalisée                 | `php artisan hypotheses:generate --propositions-per-pathology=2 --symptomes-min=4 --symptomes-max=10 --batch=100` |
| Forcer                        | `php artisan hypotheses:generate --force`                               |

---

## Files de travail (queues)

### Email

**Production :**

```bash
php artisan queue:work --queue=email-urgent,email-high,email,email-low
```

**Développement** (rechargement automatique) :

```bash
php artisan queue:listen --queue=email-urgent,email-high,email,email-low
```

### Relancer les jobs échoués

```bash
php artisan queue:retry all
```

---

## Liens utiles

- Documentation technique utilisateurs : `Doc_Technique_Modules_Users.md`
php artisan reverb:start


php artisan db:seed --class="Asnec\Projet\Database\Seeders\RoadmapDemoSeeder"
