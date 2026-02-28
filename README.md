# ASNEC ERP - API

> Application de gestion hospitalière - socle API Laravel

---

## Table des matières

- [Installation](#installation)
- [Configuration initiale](#configuration-initiale)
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

### Patients et réceptions

```bash
php artisan patients:generate --count=300 --batch=100
php artisan receptions:generate --count=300 --batch=100
```

### Rendez-vous

```bash
php artisan rendezvous:generate --count=700 --batch=100
```

### Départements

```bash
php artisan departments:generate --departments=200
```

### Consultations et assistantes

```bash
php artisan assistant-consultations:generate --count=100 --batch=20
php artisan consultations:generate --count=100 --batch=20 --force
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
